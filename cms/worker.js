/* GreenOne 관리자 백엔드 — Cloudflare Worker
 * ============================================================================
 * 역할: ① 관리자 로그인 확인  ② GitHub 토큰을 대신 보관하고, 허용된 요청만 그린원 저장소로 전달
 *       ③ 미리보기(cms-preview 브랜치)를 로그인한 관리자에게만 보여 주기
 *
 * 비밀 값은 이 파일에 넣지 않는다. Cloudflare → Worker → Settings → Variables and Secrets 에만 저장한다.
 *   GH_TOKEN        (Secret) GitHub fine-grained 토큰. 그린원 저장소 "하나만" 선택하고
 *                            Contents: Read and write / Actions: Read / Pages: Read 권한만 부여
 *   ADMIN_USERS     (Secret) 관리자 계정. {"아이디":"비밀번호 해시", ...} 형식의 JSON.
 *                            해시는 admin/hash.html 에서 만든다 (비밀번호 원문은 어디에도 저장하지 않음)
 *   SESSION_SECRET  (Secret) 로그인 세션 서명용 임의 문자열 (32자 이상)
 *   GH_OWNER / GH_REPO       저장소 (예: tjsgh3377-sys / greenone) — 이 Worker 는 이 저장소 밖으로 요청하지 않는다
 *   ALLOWED_ORIGINS          관리자 페이지 주소 (쉼표 구분, 예: https://tjsgh3377-sys.github.io)
 * 선택: GH_API (기본 https://api.github.com), SESSION_HOURS (기본 2)
 * ========================================================================== */

const enc = new TextEncoder();
const b64u = (buf) => btoa(String.fromCharCode(...new Uint8Array(buf))).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, "");
const hex = (buf) => [...new Uint8Array(buf)].map((b) => b.toString(16).padStart(2, "0")).join("");

async function hmac(secret, text) {
  const key = await crypto.subtle.importKey("raw", enc.encode(secret), { name: "HMAC", hash: "SHA-256" }, false, ["sign"]);
  return b64u(await crypto.subtle.sign("HMAC", key, enc.encode(text)));
}
function safeEqual(a, b) {
  if (typeof a !== "string" || typeof b !== "string" || a.length !== b.length) return false;
  let r = 0;
  for (let i = 0; i < a.length; i++) r |= a.charCodeAt(i) ^ b.charCodeAt(i);
  return r === 0;
}
async function passwordHash(id, pw) {
  return hex(await crypto.subtle.digest("SHA-256", enc.encode("greenone-admin:" + id + ":" + pw)));
}
async function makeToken(env, user) {
  const hours = Number(env.SESSION_HOURS || 2);
  const body = b64u(enc.encode(JSON.stringify({ u: user, exp: Date.now() + hours * 3600e3 })));
  return body + "." + (await hmac(env.SESSION_SECRET, body));
}
async function readToken(env, token) {
  if (!token || !env.SESSION_SECRET) return null;
  const [body, sig] = String(token).split(".");
  if (!body || !sig || !safeEqual(sig, await hmac(env.SESSION_SECRET, body))) return null;
  try {
    const p = JSON.parse(atob(body.replace(/-/g, "+").replace(/_/g, "/")));
    return p.exp > Date.now() ? p : null;
  } catch (e) { return null; }
}

function cors(env, request) {
  const origin = request.headers.get("Origin") || "";
  const allowed = String(env.ALLOWED_ORIGINS || "").split(",").map((s) => s.trim()).filter(Boolean);
  const h = { "Access-Control-Allow-Methods": "GET, POST, PATCH, OPTIONS", "Access-Control-Allow-Headers": "Content-Type, Authorization, Accept", "Access-Control-Max-Age": "86400", Vary: "Origin" };
  if (allowed.includes(origin)) h["Access-Control-Allow-Origin"] = origin;
  return h;
}
const json = (obj, status, extra) => new Response(JSON.stringify(obj), { status: status || 200, headers: Object.assign({ "Content-Type": "application/json; charset=utf-8", "Cache-Control": "no-store" }, extra) });

/* ── 저장을 허용하는 범위 ─────────────────────────────────────────────────────
   콘텐츠 데이터와 이미지·문서만 쓸 수 있다. 프로그램 코드, 관리자 페이지, 배포 설정은 쓸 수 없다. */
const WRITE_RULES = [
  /^data\/[a-z0-9-]+\.json$/,
  /^assets\/img\/(banners|company|products|installations|certificates|intellectual-properties)\/[A-Za-z0-9/_-]+\.(webp|png|jpe?g)$/,
  /^assets\/docs\/[A-Za-z0-9_-]+\.pdf$/,
];
const BRANCH = { live: "main", draft: "cms-draft", preview: "cms-preview" };
const okPath = (p) => typeof p === "string" && !p.includes("..") && WRITE_RULES.some((r) => r.test(p));

/* 허용하는 GitHub API 목록. 여기에 없는 요청은 모두 거절한다. */
function allow(method, path) {
  const m = (re) => re.test(path);
  if (method === "GET") {
    return m(/^git\/ref\/heads\/(main|cms-draft|cms-preview)$/) || m(/^git\/(commits|trees)\/[0-9a-f]{40}$/) || m(/^contents\/.+$/) ||
      m(/^commits$/) || m(/^commits\/[0-9a-f]{40}$/) || m(/^compare\/[A-Za-z0-9._-]+\.\.\.[A-Za-z0-9._-]+$/) ||
      m(/^actions\/runs$/) || m(/^pages$/) || m(/^pages\/builds\/latest$/);
  }
  if (method === "POST") return m(/^git\/(blobs|trees|commits|refs)$/) || m(/^merges$/);
  if (method === "PATCH") return m(/^git\/refs\/heads\/cms-draft$/);
  return false;
}

async function proxy(request, env, session, sub, url) {
  const method = request.method;
  if (!allow(method, sub)) return json({ message: "허용되지 않은 요청입니다." }, 403);
  let body;
  if (method !== "GET") {
    if (sub === "git/blobs") {
      body = request.body; // 큰 파일(이미지·PDF)은 읽지 않고 그대로 전달한다
    } else {
      let data;
      try { data = await request.json(); } catch (e) { return json({ message: "요청 형식이 올바르지 않습니다." }, 400); }
      if (sub === "git/trees") {
        for (const t of data.tree || []) {
          if (!okPath(t.path) || (t.mode && t.mode !== "100644") || (t.type && t.type !== "blob")) return json({ message: "저장할 수 없는 경로입니다: " + t.path }, 403);
        }
        if (!data.base_tree) return json({ message: "base_tree 가 필요합니다." }, 400);
      } else if (sub === "git/commits") {
        data.message = "[CMS] " + String(data.message || "콘텐츠 수정").replace(/^\[CMS\]\s*/, "").slice(0, 300) + "\n\n관리자: " + session.u;
        data.author = { name: session.u, email: "cms@greenone.invalid", date: new Date().toISOString() };
        delete data.committer; delete data.signature;
      } else if (sub === "git/refs") {
        if (data.ref !== "refs/heads/" + BRANCH.draft) return json({ message: "만들 수 없는 브랜치입니다." }, 403);
      } else if (sub === "git/refs/heads/" + BRANCH.draft) {
        data = { sha: data.sha, force: false }; // 다른 관리자의 저장을 덮어쓰지 못하게 강제 갱신 금지
      } else if (sub === "merges") {
        const pair = data.base + "<" + data.head;
        if (pair !== "main<cms-draft" && pair !== "cms-draft<main") return json({ message: "허용되지 않은 반영 요청입니다." }, 403);
        data.commit_message = "[CMS] " + (data.base === "main" ? "홈페이지 반영" : "최신 홈페이지 내용 가져오기") + "\n\n관리자: " + session.u;
      }
      body = JSON.stringify(data);
    }
  }
  const api = (env.GH_API || "https://api.github.com") + "/repos/" + env.GH_OWNER + "/" + env.GH_REPO + "/" + sub + url.search;
  const headers = { Authorization: "Bearer " + env.GH_TOKEN, "User-Agent": "greenone-cms", Accept: request.headers.get("Accept") || "application/vnd.github+json", "X-GitHub-Api-Version": "2022-11-28" };
  if (method !== "GET") headers["Content-Type"] = "application/json";
  const init = { method, headers, body };
  if (body && typeof body !== "string") init.duplex = "half";
  const res = await fetch(api, init);
  const out = new Headers({ "Cache-Control": "no-store" });
  out.set("Content-Type", res.headers.get("Content-Type") || "application/json");
  return new Response(res.body, { status: res.status, headers: out });
}

const TYPES = { html: "text/html; charset=utf-8", css: "text/css; charset=utf-8", js: "text/javascript; charset=utf-8", json: "application/json", webp: "image/webp", png: "image/png", jpg: "image/jpeg", jpeg: "image/jpeg", ico: "image/x-icon", pdf: "application/pdf", svg: "image/svg+xml", xml: "application/xml", txt: "text/plain; charset=utf-8" };

async function preview(env, rest) {
  // /preview/<세션토큰>/<경로> — 로그인한 관리자만 볼 수 있는 미리보기. 공개 주소가 아니다.
  const i = rest.indexOf("/");
  const token = i < 0 ? rest : rest.slice(0, i);
  let path = i < 0 ? "" : rest.slice(i + 1);
  if (!(await readToken(env, token))) return new Response("로그인이 만료되었습니다. 관리자 페이지에서 다시 로그인해 주세요.", { status: 401, headers: { "Content-Type": "text/plain; charset=utf-8" } });
  if (!path || path.endsWith("/")) path += "index.html";
  if (path.includes("..")) return new Response("Not found", { status: 404 });
  const api = (env.GH_API || "https://api.github.com") + "/repos/" + env.GH_OWNER + "/" + env.GH_REPO + "/contents/" + path.split("/").map(encodeURIComponent).join("/") + "?ref=" + BRANCH.preview;
  const res = await fetch(api, { headers: { Authorization: "Bearer " + env.GH_TOKEN, "User-Agent": "greenone-cms", Accept: "application/vnd.github.raw+json" } });
  if (!res.ok) return new Response("미리보기 파일을 찾을 수 없습니다: " + path, { status: 404, headers: { "Content-Type": "text/plain; charset=utf-8" } });
  const ext = path.split(".").pop().toLowerCase();
  return new Response(res.body, { headers: { "Content-Type": TYPES[ext] || "application/octet-stream", "Cache-Control": "no-store", "X-Robots-Tag": "noindex", "Referrer-Policy": "no-referrer" } });
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    const c = cors(env, request);
    if (request.method === "OPTIONS") return new Response(null, { status: 204, headers: c });
    const wrap = (res) => { const h = new Headers(res.headers); for (const k in c) h.set(k, c[k]); return new Response(res.body, { status: res.status, headers: h }); };
    try {
      for (const k of ["GH_TOKEN", "ADMIN_USERS", "SESSION_SECRET", "GH_OWNER", "GH_REPO"]) {
        if (!env[k]) return wrap(json({ message: "서버 설정이 끝나지 않았습니다 (" + k + " 없음)." }, 500));
      }
      if (url.pathname.startsWith("/preview/")) return preview(env, url.pathname.slice(9));

      if (url.pathname === "/api/login" && request.method === "POST") {
        const { id, pw } = await request.json().catch(() => ({}));
        let users = {};
        try { users = JSON.parse(env.ADMIN_USERS); } catch (e) { return wrap(json({ message: "ADMIN_USERS 설정 형식이 올바르지 않습니다." }, 500)); }
        await new Promise((r) => setTimeout(r, 400)); // 무차별 대입 시도를 늦춘다
        const ok = typeof id === "string" && typeof pw === "string" && Object.prototype.hasOwnProperty.call(users, id) && safeEqual(String(users[id]).toLowerCase(), await passwordHash(id, pw));
        if (!ok) return wrap(json({ message: "아이디 또는 비밀번호가 올바르지 않습니다." }, 401));
        return wrap(json({ token: await makeToken(env, id), user: id, hours: Number(env.SESSION_HOURS || 2), repo: env.GH_OWNER + "/" + env.GH_REPO }));
      }

      const auth = request.headers.get("Authorization") || "";
      const session = await readToken(env, auth.replace(/^Bearer\s+/i, ""));
      if (!session) return wrap(json({ message: "로그인이 필요합니다." }, 401));
      if (url.pathname === "/api/me") return wrap(json({ user: session.u, exp: session.exp, repo: env.GH_OWNER + "/" + env.GH_REPO }));
      if (url.pathname === "/api/refresh" && request.method === "POST") return wrap(json({ token: await makeToken(env, session.u), user: session.u }));
      if (url.pathname.startsWith("/api/gh/")) return wrap(await proxy(request, env, session, url.pathname.slice(8), url));
      return wrap(json({ message: "Not found" }, 404));
    } catch (e) {
      return wrap(json({ message: "서버 오류: " + (e && e.message ? e.message : e) }, 500));
    }
  },
};
