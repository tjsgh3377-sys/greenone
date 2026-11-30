// 개발·테스트 전용: cms/worker.js 를 Cloudflare 없이 Node 에서 그대로 실행한다.
//   node cms/dev/run_worker.mjs [포트=8791]
// 필요한 값은 환경변수로 준다 (GH_API, GH_OWNER, GH_REPO, GH_TOKEN, ADMIN_USERS, SESSION_SECRET, ALLOWED_ORIGINS).
import http from "node:http";
import { Readable } from "node:stream";
import worker from "../worker.js";

const port = Number(process.argv[2] || 8791);
// 테스트용 설정 파일(cms/dev/.env.dev.json, 저장소에 올리지 않음)이 있으면 읽는다.
import fs from "node:fs";
const envFile = new URL("./.env.dev.json", import.meta.url);
if (fs.existsSync(envFile)) Object.assign(process.env, JSON.parse(fs.readFileSync(envFile, "utf8")));
http.createServer(async (req, res) => {
  try {
    const hasBody = !["GET", "HEAD", "OPTIONS"].includes(req.method);
    const request = new Request("http://127.0.0.1:" + port + req.url, { method: req.method, headers: req.headers, body: hasBody ? Readable.toWeb(req) : undefined, duplex: hasBody ? "half" : undefined });
    const r = await worker.fetch(request, process.env);
    const headers = {};
    r.headers.forEach((v, k) => { headers[k] = v; });
    res.writeHead(r.status, headers);
    if (r.body) Readable.fromWeb(r.body).pipe(res); else res.end();
  } catch (e) {
    res.writeHead(500, { "Content-Type": "text/plain; charset=utf-8" });
    res.end(String(e && e.stack ? e.stack : e));
  }
}).listen(port, "127.0.0.1", () => console.log("worker (dev) on http://127.0.0.1:" + port));
