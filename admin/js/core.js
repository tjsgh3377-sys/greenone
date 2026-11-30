/* GreenOne ADMIN — 공통 모듈: 서버 통신, 저장소(초안 브랜치) 읽기·쓰기, 화면 도우미, 입력 필드, 파일 업로드
   라이브러리 없이 동작한다. 비밀번호·토큰은 이 코드에 없다(로그인 세션은 탭을 닫으면 사라지는 sessionStorage 에만 둔다). */
(function () {
  "use strict";
  var CFG = window.CMS_CONFIG || {};
  var API = (new URLSearchParams(location.search).get("api") || localStorage.getItem("cms.api") || CFG.api || "").replace(/\/$/, "");
  var FILES = { company: "data/company.json", products: "data/products.json", installations: "data/installations.json", certificates: "data/certificates.json",
    ip: "data/intellectual-properties.json", downloads: "data/downloads.json", navigation: "data/navigation.json", seo: "data/seo.json", ko: "data/ko.json", en: "data/en.json" };
  var S = { token: sessionStorage.getItem("cms.token") || "", user: sessionStorage.getItem("cms.user") || "", draftSha: "", docs: {}, base: {}, uploads: {}, blobUrls: {}, listeners: [] };

  /* ── 화면 도우미 ── */
  function el(tag, attrs) {
    var n = document.createElement(tag), i, k;
    for (k in attrs || {}) {
      var v = attrs[k];
      if (v == null || v === false) continue;
      if (k === "class") n.className = v;
      else if (k === "text") n.textContent = v;
      else if (k === "html") n.innerHTML = v; // 고정 문자열에만 사용
      else if (k.slice(0, 2) === "on") n.addEventListener(k.slice(2), v);
      else if (k === "value") n.value = v;
      else if (k === "checked") n.checked = !!v;
      else n.setAttribute(k, v === true ? "" : v);
    }
    for (i = 2; i < arguments.length; i++) add(n, arguments[i]);
    return n;
  }
  function add(n, c) {
    if (c == null || c === false) return;
    if (Array.isArray(c)) c.forEach(function (x) { add(n, x); });
    else n.appendChild(typeof c === "string" || typeof c === "number" ? document.createTextNode(String(c)) : c);
  }
  function toast(msg, kind) {
    var t = el("div", { class: "toast " + (kind || ""), role: "status", text: msg });
    document.getElementById("toasts").appendChild(t);
    setTimeout(function () { t.remove(); }, kind === "err" ? 9000 : 4000);
  }
  function modal(title, body, buttons) {
    return new Promise(function (resolve) {
      var box = el("div", { class: "modal-box", role: "dialog", "aria-modal": "true" }, el("h2", { text: title }), el("div", { class: "modal-body" }, body));
      var bar = el("div", { class: "modal-bar" });
      (buttons || [{ label: "닫기", value: null }]).forEach(function (b) {
        bar.appendChild(el("button", { type: "button", class: "btn " + (b.kind || ""), text: b.label, onclick: function () { wrap.remove(); resolve(b.value); } }));
      });
      box.appendChild(bar);
      var wrap = el("div", { class: "modal" }, box);
      document.body.appendChild(wrap);
      var f = box.querySelector("input,textarea,select,button"); if (f) f.focus();
    });
  }
  function confirmBox(title, text, okLabel, danger) {
    return modal(title, el("p", { text: text, class: "pre" }), [{ label: "취소", value: false }, { label: okLabel || "확인", value: true, kind: danger ? "danger" : "primary" }]);
  }

  /* ── 서버 통신 ── */
  async function call(path, opts) {
    if (!API) throw new Error("관리자 서버 주소가 설정되지 않았습니다. 환경설정에서 서버 주소를 입력해 주세요.");
    opts = opts || {};
    var headers = Object.assign({}, opts.headers || {});
    if (S.token) headers.Authorization = "Bearer " + S.token;
    if (opts.body && typeof opts.body === "string") headers["Content-Type"] = "application/json";
    var res;
    try { res = await fetch(API + path, { method: opts.method || "GET", headers: headers, body: opts.body }); }
    catch (e) { throw new Error("관리자 서버에 연결할 수 없습니다. 인터넷 연결 또는 서버 주소를 확인해 주세요."); }
    if (res.status === 401 && path !== "/api/login") { logout(true); throw new Error("로그인이 만료되었습니다. 다시 로그인해 주세요."); }
    return res;
  }
  async function gh(method, sub, body, okStatuses) {
    var res = await call("/api/gh/" + sub, { method: method, body: body == null ? undefined : JSON.stringify(body) });
    if (res.status === 204) return null;
    var data = await res.json().catch(function () { return {}; });
    if (!res.ok && !(okStatuses || []).includes(res.status)) { var e = new Error(data.message || ("요청 실패 (" + res.status + ")")); e.status = res.status; throw e; }
    data.__status = res.status;
    return data;
  }
  var dec = function (b64) { return new TextDecoder().decode(Uint8Array.from(atob(String(b64).replace(/\s/g, "")), function (c) { return c.charCodeAt(0); })); };
  async function readJson(path, ref) {
    var d = await gh("GET", "contents/" + path + "?ref=" + encodeURIComponent(ref), null, [404]);
    if (d.__status === 404) return null;
    return JSON.parse(dec(d.content));
  }

  async function login(id, pw) {
    var res = await call("/api/login", { method: "POST", body: JSON.stringify({ id: id, pw: pw }) });
    var d = await res.json().catch(function () { return {}; });
    if (!res.ok) throw new Error(d.message || "로그인에 실패했습니다.");
    S.token = d.token; S.user = d.user; S.repo = d.repo;
    sessionStorage.setItem("cms.token", d.token); sessionStorage.setItem("cms.user", d.user);
    return d;
  }
  function logout(expired) {
    S.token = ""; sessionStorage.removeItem("cms.token"); sessionStorage.removeItem("cms.user");
    if (window.CMS_onLogout) window.CMS_onLogout(expired);
  }

  /* ── 초안 불러오기 / 임시저장 / 반영 ── */
  var pretty = function (o) { return JSON.stringify(o, null, 1) + "\n"; };
  async function refSha(branch) {
    var d = await gh("GET", "git/ref/heads/" + branch, null, [404]);
    return d.__status === 404 ? null : d.object.sha;
  }
  async function loadAll() {
    var me = await (await call("/api/me")).json(); S.user = me.user; S.repo = me.repo; S.exp = me.exp;
    var main = await refSha("main"), draft = await refSha("cms-draft");
    if (!draft) { await gh("POST", "git/refs", { ref: "refs/heads/cms-draft", sha: main }); draft = main; }
    else {
      var cmp = await gh("GET", "compare/cms-draft...main");
      if (cmp.ahead_by > 0) { // 개발자가 홈페이지를 직접 고친 경우: 그 내용을 초안으로 가져온다
        var m = await gh("POST", "merges", { base: "cms-draft", head: "main" }, [409]);
        if (m && m.__status === 409) toast("운영 중인 홈페이지와 초안 내용이 충돌합니다. 개발 담당자에게 문의해 주세요.", "err");
        draft = await refSha("cms-draft");
      }
    }
    S.draftSha = draft; S.mainSha = main; S.docs = {}; S.base = {}; S.uploads = {};
    await Promise.all(Object.keys(FILES).map(async function (k) {
      var j = await readJson(FILES[k], draft);
      if (j == null) j = k === "seo" ? { pages: {} } : { items: [] };
      S.docs[k] = j; S.base[k] = pretty(j);
    }));
    emit();
  }
  function dirtyKeys() { return Object.keys(FILES).filter(function (k) { return pretty(S.docs[k]) !== S.base[k]; }); }
  function isDirty() { return dirtyKeys().length > 0 || Object.keys(S.uploads).length > 0; }
  function changed() { emit(); }
  function emit() { S.listeners.forEach(function (f) { try { f(); } catch (e) { console.error(e); } }); }

  async function saveDraft(message) {
    var keys = dirtyKeys(), ups = Object.keys(S.uploads);
    if (!keys.length && !ups.length) return false;
    var head = await refSha("cms-draft");
    if (head !== S.draftSha) {
      var e = new Error("다른 관리자가 먼저 저장했습니다. 내 수정 내용을 따로 메모해 둔 뒤 '새로 불러오기'를 눌러 최신 내용에서 다시 수정해 주세요."); e.conflict = true; throw e;
    }
    var commit = await gh("GET", "git/commits/" + head);
    var tree = keys.map(function (k) { return { path: FILES[k], mode: "100644", type: "blob", content: pretty(S.docs[k]) }; });
    for (var i = 0; i < ups.length; i++) {
      var b = await gh("POST", "git/blobs", { content: S.uploads[ups[i]].b64, encoding: "base64" });
      tree.push({ path: ups[i], mode: "100644", type: "blob", sha: b.sha });
    }
    var t = await gh("POST", "git/trees", { base_tree: commit.tree.sha, tree: tree });
    var c = await gh("POST", "git/commits", { message: message || "콘텐츠 수정", tree: t.sha, parents: [head] });
    try { await gh("PATCH", "git/refs/heads/cms-draft", { sha: c.sha }); }
    catch (err) { if (err.status === 422) { err.message = "다른 관리자가 방금 저장했습니다. '새로 불러오기' 후 다시 시도해 주세요."; err.conflict = true; } throw err; }
    S.draftSha = c.sha;
    keys.forEach(function (k) { S.base[k] = pretty(S.docs[k]); });
    ups.forEach(function (p) { S.blobUrls[p] = S.uploads[p].url; });
    S.uploads = {};
    emit();
    return c.sha;
  }
  async function previewState() {
    var p = await refSha("cms-preview");
    if (p) { var c = await gh("GET", "git/commits/" + p); if (c.message.indexOf(S.draftSha.slice(0, 7)) > -1 || c.sha === S.draftSha) return { ready: true }; }
    var runs = await gh("GET", "actions/runs?branch=cms-draft&per_page=5");
    var r = (runs.workflow_runs || []).filter(function (x) { return x.head_sha === S.draftSha; })[0];
    return { ready: false, run: r || null };
  }
  async function pendingFiles() {
    var cmp = await gh("GET", "compare/main...cms-draft");
    return (cmp.files || []).filter(function (f) { return /^(data|assets)\//.test(f.filename); });
  }
  async function publish() {
    var m = await gh("POST", "merges", { base: "main", head: "cms-draft" }, [409]);
    if (m && m.__status === 409) throw new Error("운영 중인 홈페이지와 충돌이 있어 반영하지 못했습니다. 개발 담당자에게 문의해 주세요.");
    return m ? m.sha : null; // null = 반영할 변경 없음
  }
  async function deployState(sha) {
    var runs = await gh("GET", "actions/runs?branch=main&per_page=10");
    var run = (runs.workflow_runs || []).filter(function (x) { return x.head_sha === sha; })[0] || null;
    var pages = await gh("GET", "pages/builds/latest", null, [404]);
    var mainNow = await refSha("main");
    return { run: run, pages: pages.__status === 404 ? null : pages, mainSha: mainNow };
  }

  /* ── 이미지·파일 ── */
  function siteUrl(path) { return (CFG.site || "../") + path; }
  function imgUrl(path) {
    if (!path) return "";
    if (S.uploads[path]) return S.uploads[path].url;
    if (S.blobUrls[path]) return S.blobUrls[path];
    return siteUrl(path);
  }
  function thumb(path, cls) {
    var i = el("img", { class: cls || "thumb", alt: "", loading: "lazy", src: imgUrl(path) });
    i.addEventListener("error", function once() { i.removeEventListener("error", once); if (API && S.token && path) i.src = API + "/preview/" + S.token + "/" + path; });
    return i;
  }
  var MAGIC = { webp: function (b) { return b[0] === 0x52 && b[1] === 0x49 && b[8] === 0x57 && b[9] === 0x45; }, png: function (b) { return b[0] === 0x89 && b[1] === 0x50; },
    jpg: function (b) { return b[0] === 0xff && b[1] === 0xd8; }, pdf: function (b) { return b[0] === 0x25 && b[1] === 0x50 && b[2] === 0x44 && b[3] === 0x46; } };
  async function sniff(file) {
    var b = new Uint8Array(await file.slice(0, 12).arrayBuffer());
    return Object.keys(MAGIC).filter(function (k) { return MAGIC[k](b); })[0] || null;
  }
  function toB64(blob) {
    return new Promise(function (res, rej) { var r = new FileReader(); r.onload = function () { res(String(r.result).split(",")[1]); }; r.onerror = rej; r.readAsDataURL(blob); });
  }
  var uid = function () { return Date.now().toString(36) + Math.random().toString(36).slice(2, 5); };
  var slug = function (s) { return String(s || "").toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "").slice(0, 40); };

  /* 이미지 파일을 검사하고, 웹용으로 크기를 줄여(WebP) 업로드 대기열에 넣는다. 원본 비율과 내용은 바꾸지 않는다. */
  async function stageImage(file, opt) {
    var kind = await sniff(file);
    if (!kind || kind === "pdf") throw new Error("JPG, PNG, WebP 이미지 파일만 올릴 수 있습니다. (" + file.name + ")");
    if (file.size > 20 * 1048576) throw new Error("이미지 용량이 너무 큽니다(최대 20MB).");
    var bmp;
    try { bmp = await createImageBitmap(file); } catch (e) { throw new Error("이미지를 열 수 없습니다. 파일이 손상되었을 수 있습니다."); }
    if (bmp.width < 80 || bmp.height < 80) throw new Error("이미지가 너무 작습니다(" + bmp.width + "×" + bmp.height + "px).");
    var out = [];
    for (var i = 0; i < opt.sizes.length; i++) {
      var sz = opt.sizes[i], r = Math.min(1, sz.max / Math.max(bmp.width, bmp.height));
      var w = Math.round(bmp.width * r), h = Math.round(bmp.height * r);
      var cv = document.createElement("canvas"); cv.width = w; cv.height = h;
      var cx = cv.getContext("2d"); cx.imageSmoothingQuality = "high"; cx.drawImage(bmp, 0, 0, w, h);
      var blob = await new Promise(function (res) { cv.toBlob(res, "image/webp", sz.q || 0.86); });
      if (!blob) throw new Error("이미지 변환에 실패했습니다.");
      var path = opt.dir + "/" + (sz.sub || "") + opt.name + ".webp";
      S.uploads[path] = { b64: await toB64(blob), size: blob.size, url: URL.createObjectURL(blob) };
      out.push({ src: path, w: w, h: h, bytes: blob.size });
    }
    changed();
    return out;
  }
  async function stagePdf(file, path) {
    if ((await sniff(file)) !== "pdf") throw new Error("PDF 파일만 올릴 수 있습니다.");
    if (file.size > 45 * 1048576) throw new Error("PDF 용량이 너무 큽니다(최대 45MB).");
    S.uploads[path] = { b64: await toB64(file), size: file.size, url: URL.createObjectURL(file) };
    changed();
    return { file: path, bytes: file.size };
  }
  function pickFile(accept) {
    return new Promise(function (res) {
      var i = el("input", { type: "file", accept: accept, style: "display:none" });
      i.addEventListener("change", function () { res(i.files[0] || null); i.remove(); });
      document.body.appendChild(i); i.click();
    });
  }

  /* ── 입력 필드 ── */
  function bind(input, obj, key, conv) {
    input.addEventListener("input", function () { obj[key] = conv ? conv(input.value) : input.value; changed(); });
    return input;
  }
  var F = {
    wrap: function (label, control, hint) { return el("label", { class: "f" }, el("span", { class: "f-l", text: label }), control, hint ? el("span", { class: "f-h", text: hint }) : null); },
    text: function (obj, key, label, o) { o = o || {}; return F.wrap(label, bind(el("input", { type: o.type || "text", value: obj[key] == null ? "" : obj[key], placeholder: o.ph || "", lang: o.lang }), obj, key, o.conv), o.hint); },
    area: function (obj, key, label, o) {
      o = o || {};
      var t = bind(el("textarea", { rows: o.rows || 3, placeholder: o.ph || "", lang: o.lang }), obj, key); t.value = obj[key] == null ? "" : obj[key];
      return F.wrap(label, t, o.hint || "Enter 로 줄을 바꾸면 홈페이지에도 그대로 줄이 바뀝니다.");
    },
    /* 배열 ↔ 여러 줄 입력. sep 가 "\n\n" 이면 빈 줄로 문단을 나눈다. */
    list: function (obj, key, label, o) {
      o = o || {}; var sep = o.paras ? "\n\n" : "\n";
      var t = el("textarea", { rows: o.rows || 4, lang: o.lang }); t.value = (obj[key] || []).join(sep);
      t.addEventListener("input", function () { obj[key] = t.value.split(o.paras ? /\n\s*\n/ : /\n/).map(function (x) { return x.trim(); }).filter(Boolean); changed(); });
      return F.wrap(label, t, o.hint || (o.paras ? "문단 사이는 빈 줄 하나로 구분합니다." : "한 줄에 하나씩 입력합니다."));
    },
    check: function (obj, key, label, o) {
      o = o || {}; var c = el("input", { type: "checkbox", checked: o.def === true ? obj[key] !== false : !!obj[key] });
      c.addEventListener("change", function () { obj[key] = c.checked; changed(); if (o.after) o.after(); });
      return el("label", { class: "f f-c" }, c, el("span", { text: label }));
    },
    select: function (obj, key, label, options, o) {
      o = o || {};
      var s = el("select", null, options.map(function (x) { return el("option", { value: x[0], text: x[1] }); })); s.value = obj[key] == null ? "" : obj[key];
      s.addEventListener("change", function () { obj[key] = s.value; changed(); if (o.after) o.after(); });
      return F.wrap(label, s, o.hint);
    },
    pair: function (label, ko, kk, en, ek, o) {
      o = o || {}; var f = o.multi ? F.area : F.text;
      return el("div", { class: "pair" }, f(ko, kk, label + " (국문)", Object.assign({ lang: "ko" }, o)), f(en, ek, label + " (영문)", Object.assign({ lang: "en" }, o)));
    },
  };

  window.CMS = { S: S, API: API, FILES: FILES, el: el, add: add, toast: toast, modal: modal, confirmBox: confirmBox, call: call, gh: gh, readJson: readJson, login: login, logout: logout,
    loadAll: loadAll, isDirty: isDirty, dirtyKeys: dirtyKeys, changed: changed, saveDraft: saveDraft, previewState: previewState, pendingFiles: pendingFiles, publish: publish,
    deployState: deployState, refSha: refSha, imgUrl: imgUrl, thumb: thumb, siteUrl: siteUrl, stageImage: stageImage, stagePdf: stagePdf, pickFile: pickFile, F: F, uid: uid, slug: slug, pretty: pretty,
    setApi: function (u) { localStorage.setItem("cms.api", u); location.reload(); } };
})();
