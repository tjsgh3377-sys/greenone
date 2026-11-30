# -*- coding: utf-8 -*-
"""개발·테스트 전용: GitHub REST API 와 GitHub Actions 를 로컬 git 저장소로 흉내 낸다.

    python cms/dev/github_emulator.py <테스트용 저장소 복제본 경로> [포트=8790]

운영에서는 쓰지 않는다. cms/worker.js 와 관리자 페이지를 실제 GitHub·Cloudflare 없이
끝까지(저장 → 미리보기 빌드 → 반영 → 배포 빌드 → 복구) 검증하기 위한 도구다.
반드시 "복제본"을 지정할 것 — 이 스크립트는 지정한 저장소의 브랜치를 실제로 바꾼다.
"""
import base64, json, os, shutil, subprocess, sys, tempfile, threading, time
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, unquote, urlsplit

REPO = os.path.abspath(sys.argv[1])
PORT = int(sys.argv[2]) if len(sys.argv) > 2 else 8790
RUNS, LOCK = [], threading.Lock()
PAGES = {"status": "built", "commit": None}


def git(*args, data=None, env=None, check=True, cwd=None):
    e = dict(os.environ)
    e.update(env or {})
    r = subprocess.run(["git", "-C", cwd or REPO] + list(args), input=data, capture_output=True, env=e)
    if check and r.returncode:
        raise RuntimeError(r.stderr.decode("utf-8", "replace"))
    return r


def rev(ref):
    r = git("rev-parse", "--verify", "-q", ref, check=False)
    return r.stdout.decode().strip() if r.returncode == 0 else None


def run_actions(branch, sha):
    """cms.yml 워크플로가 하는 일을 그대로 수행: main → 사이트 빌드 후 커밋 / cms-draft → 미리보기 빌드"""
    run = {"id": int(time.time() * 1000), "name": "CMS build", "head_branch": branch, "head_sha": sha, "status": "queued", "conclusion": None,
           "created_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()), "html_url": "about:blank#emulated-run"}
    RUNS.insert(0, run)

    def work():
        with LOCK:
            run["status"] = "in_progress"
            if branch == "main":
                PAGES["status"] = "building"
            wt = tempfile.mkdtemp(prefix="cmswt-")
            try:
                shutil.rmtree(wt)
                git("worktree", "add", "--detach", "-f", wt, sha)
                cmd = [sys.executable, "tools/build.py"] + (["--preview"] if branch == "cms-draft" else [])
                r = subprocess.run(cmd, cwd=wt, capture_output=True)
                if r.returncode == 0 and branch == "main":
                    r = subprocess.run([sys.executable, "tools/validate.py"], cwd=wt, capture_output=True)
                if r.returncode:
                    run["log"] = (r.stdout + r.stderr).decode("utf-8", "replace")[-1500:]
                    raise RuntimeError("build failed")
                ident = {"GIT_AUTHOR_NAME": "github-actions[bot]", "GIT_AUTHOR_EMAIL": "bot@users.noreply.github.com",
                         "GIT_COMMITTER_NAME": "github-actions[bot]", "GIT_COMMITTER_EMAIL": "bot@users.noreply.github.com"}
                git("add", "-A", cwd=wt)
                if git("diff", "--cached", "--quiet", cwd=wt, check=False).returncode:
                    git("commit", "-q", "-m", "[build] 사이트 생성 %s [skip ci]" % sha[:7], cwd=wt, env=ident)
                new = git("rev-parse", "HEAD", cwd=wt).stdout.decode().strip()
                if branch == "main":
                    if rev("refs/heads/main") == sha:
                        git("update-ref", "refs/heads/main", new)
                    PAGES.update(status="built", commit=rev("refs/heads/main"))
                else:
                    git("update-ref", "refs/heads/cms-preview", new)
                run["conclusion"] = "success"
            except Exception as ex:  # noqa
                run["conclusion"] = "failure"; run.setdefault("log", str(ex))
                if branch == "main":
                    PAGES["status"] = "errored"
            finally:
                git("worktree", "remove", "--force", wt, check=False)
                shutil.rmtree(wt, ignore_errors=True)
                run["status"] = "completed"
    threading.Thread(target=work, daemon=True).start()


class H(BaseHTTPRequestHandler):
    def log_message(self, *a):
        pass

    def send(self, code, obj=None, raw=None, ctype="application/json"):
        body = raw if raw is not None else (json.dumps(obj).encode() if obj is not None else b"")
        self.send_response(code)
        self.send_header("Content-Type", ctype)
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def handle_any(self, method):
        u = urlsplit(self.path)
        q = {k: v[0] for k, v in parse_qs(u.query).items()}
        parts = u.path.strip("/").split("/")
        if len(parts) < 4 or parts[0] != "repos":
            return self.send(404, {"message": "Not Found"})
        sub = "/".join(parts[3:])
        n = int(self.headers.get("Content-Length") or 0)
        raw = self.rfile.read(n) if n else b""
        if not n and self.headers.get("Transfer-Encoding", "").lower() == "chunked":
            raw = b""
            while True:
                size = int(self.rfile.readline().strip() or b"0", 16)
                if not size:
                    self.rfile.readline(); break
                raw += self.rfile.read(size); self.rfile.readline()
        data = json.loads(raw.decode("utf-8")) if raw else {}
        try:
            return self.route(method, sub, q, data)
        except Exception as ex:  # noqa
            return self.send(500, {"message": str(ex)})

    def route(self, method, sub, q, d):
        if method == "GET" and sub.startswith("git/ref/heads/"):
            sha = rev("refs/heads/" + sub[14:])
            return self.send(200, {"ref": "refs/heads/" + sub[14:], "object": {"sha": sha, "type": "commit"}}) if sha else self.send(404, {"message": "Not Found"})
        if method == "POST" and sub == "git/refs":
            if rev(d["ref"]):
                return self.send(422, {"message": "Reference already exists"})
            git("update-ref", d["ref"], d["sha"])
            if d["ref"] == "refs/heads/cms-draft":
                run_actions("cms-draft", d["sha"])
            return self.send(201, {"ref": d["ref"], "object": {"sha": d["sha"]}})
        if method == "PATCH" and sub.startswith("git/refs/heads/"):
            br = sub[15:]; old = rev("refs/heads/" + br)
            if old and not d.get("force") and git("merge-base", "--is-ancestor", old, d["sha"], check=False).returncode:
                return self.send(422, {"message": "Update is not a fast forward"})
            git("update-ref", "refs/heads/" + br, d["sha"])
            run_actions(br, d["sha"])
            return self.send(200, {"ref": "refs/heads/" + br, "object": {"sha": d["sha"]}})
        if method == "POST" and sub == "git/blobs":
            content = base64.b64decode(d["content"]) if d.get("encoding") == "base64" else d["content"].encode("utf-8")
            return self.send(201, {"sha": git("hash-object", "-w", "--stdin", data=content).stdout.decode().strip()})
        if method == "POST" and sub == "git/trees":
            idx = tempfile.mktemp(prefix="cmsidx-")
            env = {"GIT_INDEX_FILE": idx}
            try:
                git("read-tree", d["base_tree"], env=env)
                for t in d["tree"]:
                    if t.get("sha") is None and "content" not in t:
                        git("update-index", "--force-remove", t["path"], env=env)
                        continue
                    sha = t.get("sha") or git("hash-object", "-w", "--stdin", data=t["content"].encode("utf-8")).stdout.decode().strip()
                    git("update-index", "--add", "--cacheinfo", "%s,%s,%s" % (t.get("mode", "100644"), sha, t["path"]), env=env)
                return self.send(201, {"sha": git("write-tree", env=env).stdout.decode().strip()})
            finally:
                if os.path.exists(idx):
                    os.remove(idx)
        if method == "POST" and sub == "git/commits":
            a = d.get("author") or {"name": "cms", "email": "cms@example.invalid"}
            env = {"GIT_AUTHOR_NAME": a["name"], "GIT_AUTHOR_EMAIL": a["email"], "GIT_COMMITTER_NAME": a["name"], "GIT_COMMITTER_EMAIL": a["email"]}
            args = ["commit-tree", d["tree"]]
            for p in d.get("parents", []):
                args += ["-p", p]
            return self.send(201, {"sha": git(*args, data=d["message"].encode("utf-8"), env=env).stdout.decode().strip()})
        if method == "GET" and sub.startswith("git/commits/"):
            sha = sub[12:]
            txt = git("cat-file", "-p", sha).stdout.decode("utf-8", "replace")
            head, _, msg = txt.partition("\n\n")
            tree = [l[5:] for l in head.split("\n") if l.startswith("tree ")][0]
            return self.send(200, {"sha": sha, "tree": {"sha": tree}, "parents": [{"sha": l[7:]} for l in head.split("\n") if l.startswith("parent ")], "message": msg.strip()})
        if method == "GET" and sub.startswith("contents/"):
            path = unquote(sub[9:]); ref = q.get("ref", "main")
            r = git("cat-file", "blob", "%s:%s" % (ref, path), check=False)
            if r.returncode:
                return self.send(404, {"message": "Not Found"})
            if "raw" in (self.headers.get("Accept") or ""):
                return self.send(200, raw=r.stdout, ctype="application/octet-stream")
            return self.send(200, {"path": path, "encoding": "base64", "size": len(r.stdout), "content": base64.b64encode(r.stdout).decode(),
                                   "sha": git("rev-parse", "%s:%s" % (ref, path)).stdout.decode().strip()})
        if method == "GET" and sub == "commits":
            args = ["log", "-n", q.get("per_page", "30"), "--format=%H%x1f%an%x1f%aI%x1f%B%x1e", q.get("sha", "main")]
            if q.get("path"):
                args += ["--", q["path"]]
            out = []
            for rec in git(*args).stdout.decode("utf-8", "replace").split("\x1e"):
                f = rec.strip("\n").split("\x1f")
                if len(f) == 4:
                    out.append({"sha": f[0], "commit": {"message": f[3].strip(), "author": {"name": f[1], "date": f[2]}}})
            return self.send(200, out)
        if method == "GET" and sub.startswith("commits/"):
            sha = sub[8:]
            ns = git("diff", "--name-status", sha + "^1", sha, check=False).stdout.decode("utf-8", "replace")
            files = [{"status": {"A": "added", "D": "removed"}.get(l.split("\t")[0][:1], "modified"), "filename": l.split("\t")[-1]} for l in ns.splitlines() if l]
            msg = git("log", "-1", "--format=%an%x1f%aI%x1f%B", sha).stdout.decode("utf-8", "replace").split("\x1f")
            return self.send(200, {"sha": sha, "files": files, "commit": {"message": msg[2].strip(), "author": {"name": msg[0], "date": msg[1]}}})
        if method == "GET" and sub.startswith("compare/"):
            a, b = sub[8:].split("...")
            base = git("merge-base", a, b).stdout.decode().strip()
            ns = git("diff", "--name-status", base, b).stdout.decode("utf-8", "replace")
            files = [{"status": {"A": "added", "D": "removed"}.get(l.split("\t")[0][:1], "modified"), "filename": l.split("\t")[-1]} for l in ns.splitlines() if l]
            cnt = lambda x: int(git("rev-list", "--count", x).stdout.decode().strip())
            return self.send(200, {"ahead_by": cnt("%s..%s" % (a, b)), "behind_by": cnt("%s..%s" % (b, a)), "files": files})
        if method == "POST" and sub == "merges":
            base, head = d["base"], d["head"]
            bs, hs = rev("refs/heads/" + base), rev("refs/heads/" + head)
            if not bs or not hs:
                return self.send(404, {"message": "Branch not found"})
            if git("merge-base", "--is-ancestor", hs, bs, check=False).returncode == 0:
                return self.send(204)
            r = git("merge-tree", "--write-tree", bs, hs, check=False)
            if r.returncode:
                return self.send(409, {"message": "Merge conflict"})
            tree = r.stdout.decode().split("\n")[0].strip()
            env = {"GIT_AUTHOR_NAME": "cms", "GIT_AUTHOR_EMAIL": "cms@example.invalid", "GIT_COMMITTER_NAME": "cms", "GIT_COMMITTER_EMAIL": "cms@example.invalid"}
            sha = git("commit-tree", tree, "-p", bs, "-p", hs, data=d.get("commit_message", "merge").encode("utf-8"), env=env).stdout.decode().strip()
            git("update-ref", "refs/heads/" + base, sha)
            run_actions(base, sha)
            return self.send(201, {"sha": sha})
        if method == "GET" and sub == "actions/runs":
            runs = [r for r in RUNS if not q.get("branch") or r["head_branch"] == q["branch"]]
            return self.send(200, {"total_count": len(runs), "workflow_runs": runs[: int(q.get("per_page", 10))]})
        if method == "GET" and sub == "pages/builds/latest":
            return self.send(200, {"status": PAGES["status"], "commit": PAGES["commit"] or rev("refs/heads/main"), "updated_at": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime())})
        if method == "GET" and sub == "pages":
            return self.send(200, {"status": PAGES["status"], "html_url": "http://localhost/"})
        return self.send(404, {"message": "Not Found (emulator): %s %s" % (method, sub)})

    def do_GET(self): self.handle_any("GET")
    def do_POST(self): self.handle_any("POST")
    def do_PATCH(self): self.handle_any("PATCH")


if __name__ == "__main__":
    assert os.path.isdir(os.path.join(REPO, ".git")) or os.path.isfile(os.path.join(REPO, "HEAD")), "git 저장소가 아닙니다: " + REPO
    print("GitHub emulator on http://127.0.0.1:%d  repo=%s" % (PORT, REPO), flush=True)
    ThreadingHTTPServer(("127.0.0.1", PORT), H).serve_forever()
