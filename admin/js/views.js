/* GreenOne ADMIN — 화면(메뉴별 관리 기능) */
(function () {
  "use strict";
  var C = window.CMS, el = C.el, F = C.F, S = C.S;
  var D = function () { return S.docs; };
  var main = function () { return document.getElementById("view"); };
  var current = "dashboard", ctx = {};

  /* ───── 공통 부품 ───── */
  function btn(label, fn, kind, attrs) { return el("button", Object.assign({ type: "button", class: "btn " + (kind || ""), text: label, onclick: fn }, attrs || {})); }
  function card(title) { var c = el("section", { class: "card" }, title ? el("h3", { text: title }) : null); C.add(c, [].slice.call(arguments, 1)); return c; }
  function badge(text, kind) { return el("span", { class: "badge " + (kind || ""), text: text }); }
  function head(title, desc) { return el("header", { class: "vh" }, el("h2", { text: title }), desc ? el("p", { text: desc }) : null, el("div", { class: "vh-act" }, [].slice.call(arguments, 2))); }
  function go(view, c) { current = view; ctx = c || {}; render(); main().scrollTop = 0; }
  function rerender() { var y = main().scrollTop; render(); main().scrollTop = y; }
  function move(arr, i, d) { var j = i + d; if (j < 0 || j >= arr.length) return; var t = arr[i]; arr[i] = arr[j]; arr[j] = t; C.changed(); rerender(); }
  function orderBtns(arr, i) { return [btn("↑", function () { move(arr, i, -1); }, "sm", { title: "위로", disabled: i === 0 }), btn("↓", function () { move(arr, i, 1); }, "sm", { title: "아래로", disabled: i === arr.length - 1 })]; }
  var live = function (x) { return !x.deleted; };
  var isOn = function (x) { return x.published !== false && !x.deleted; };
  function statusBadge(x) { return x.deleted ? badge("삭제됨", "off") : x.published === false ? badge("비공개", "off") : badge("공개", "on"); }
  function softDelete(item, name, after) {
    C.confirmBox("삭제하시겠습니까?", "'" + name + "' 을(를) 삭제합니다.\n\n홈페이지에서 사라지며, 휴지통에서 다시 복구할 수 있습니다.", "삭제", true).then(function (ok) {
      if (!ok) return; item.deleted = true; item.published = false; C.changed(); (after || rerender)();
    });
  }
  function uniqueId(base, taken) { var id = C.slug(base) || "item"; var n = id, i = 2; while (taken.indexOf(n) > -1) n = id + "-" + i++; return n; }

  /* 이미지 한 장 관리: 현재 이미지 / 교체 후 비교 / 확대 보기 */
  function imageBox(o) {
    var box = el("div", { class: "imgbox" });
    function draw(prev) {
      box.textContent = "";
      var cur = o.get() || {};
      box.appendChild(el("span", { class: "f-l", text: o.label }));
      var row = el("div", { class: "imgbox-row" });
      if (prev && prev.src) row.appendChild(el("figure", null, C.thumb(prev.src, "pv"), el("figcaption", { text: "기존 이미지" })));
      if (cur.src) {
        var im = C.thumb(cur.src, "pv");
        im.addEventListener("click", function () { C.modal(o.label, el("img", { src: im.src, class: "zoom", alt: "" })); });
        row.appendChild(el("figure", null, im, el("figcaption", { text: (prev ? "새 이미지 · " : "") + (cur.w ? cur.w + "×" + cur.h + "px" : "") + (cur.w ? " · 비율 " + (cur.w / cur.h).toFixed(2) : "") })));
      } else row.appendChild(el("p", { class: "muted", text: "등록된 이미지가 없습니다." }));
      box.appendChild(row);
      var drop = el("div", { class: "drop", text: "여기에 이미지를 끌어다 놓거나" });
      drop.appendChild(btn(cur.src ? "이미지 교체" : "이미지 올리기", async function () { var f = await C.pickFile("image/jpeg,image/png,image/webp"); if (f) up(f); }, "sm"));
      drop.addEventListener("dragover", function (e) { e.preventDefault(); drop.classList.add("over"); });
      drop.addEventListener("dragleave", function () { drop.classList.remove("over"); });
      drop.addEventListener("drop", function (e) { e.preventDefault(); drop.classList.remove("over"); if (e.dataTransfer.files[0]) up(e.dataTransfer.files[0]); });
      box.appendChild(drop);
      if (cur.src && o.clear) box.appendChild(btn("이미지 삭제", function () { o.set(null); C.changed(); draw(); }, "sm ghost"));
      async function up(file) {
        try {
          var old = o.get() ? Object.assign({}, o.get()) : null;
          var res = await C.stageImage(file, { dir: o.dir(), name: o.name() + "-" + C.uid(), sizes: o.sizes });
          o.set(res); C.changed(); draw(old);
          C.toast("이미지를 올렸습니다. 임시저장을 눌러야 보관됩니다.");
        } catch (e) { C.toast(e.message, "err"); }
      }
    }
    draw();
    return box;
  }
  var IMG = { product: [{ max: 1200, q: 0.9 }], doc: [{ max: 2400, q: 0.93 }], photo: [{ max: 1600, q: 0.82 }, { max: 760, q: 0.76, sub: "thumb/" }], hero: [{ max: 2000, q: 0.82 }, { max: 900, q: 0.78, sub: "s/" }], wide: [{ max: 1800, q: 0.82 }] };

  /* ───── 1. 대시보드 ───── */
  var VIEWS = {};
  VIEWS.dashboard = function () {
    var P = D().products, groups = P.groups.filter(live), models = [];
    groups.forEach(function (g) { g.models.filter(live).forEach(function (m) { models.push({ g: g, m: m }); }); });
    var pub = models.filter(function (x) { return isOn(x.g) && isOn(x.m); }).length;
    var stat = function (n, label) { return el("div", { class: "stat" }, el("b", { text: n }), el("span", { text: label })); };
    var stats = el("div", { class: "stats" },
      stat(P.categories.filter(live).length, "제품 카테고리"), stat(models.length, "전체 제품 모델"), stat(pub, "공개 모델"), stat(models.length - pub, "비공개 모델"));
    P.categories.filter(live).forEach(function (c) { stats.appendChild(stat(models.filter(function (x) { return x.g.category === c.id; }).length, c.nameKo + " 모델")); });
    C.add(stats, [stat(D().installations.items.filter(live).length, "설치사례"), stat(D().certificates.items.filter(live).length, "기업 인증서"), stat((D().ip.items || []).filter(live).length, "지적재산권")]);
    var info = card("저장 및 배포 현황", el("p", { class: "muted", id: "dash-state", text: "확인 중…" }));
    var quick = card("바로가기", el("div", { class: "quick" },
      btn("홈페이지 카피 수정", function () { go("copy"); }), btn("신규 제품 등록", function () { go("products", { create: true }); }), btn("제품 이미지·사양 수정", function () { go("products"); }),
      btn("인증서 교체", function () { go("certificates"); }), btn("지적재산권 추가", function () { go("ip"); }), btn("설치사례 등록", function () { go("installations"); }),
      btn("홈페이지 미리보기", openPreview), btn("홈페이지 반영", openPublish, "primary")));
    var recent = card("최근 변경 내역", el("p", { class: "muted", text: "불러오는 중…" }));
    main().append(head("대시보드", "현재 홈페이지에 등록된 내용을 한눈에 확인합니다. 모든 수량은 실제 데이터에서 계산합니다."), stats, info, quick, recent);
    (async function () {
      try {
        var files = await C.pendingFiles(), list = await C.gh("GET", "commits?sha=main&per_page=30"), dl = await C.gh("GET", "commits?sha=cms-draft&per_page=1");
        if (!document.getElementById("dash-state")) return; // 그 사이 다른 메뉴로 이동한 경우
        var lastCms = list.filter(function (c) { return /^\[CMS\] 홈페이지 반영/.test(c.commit.message); })[0];
        document.getElementById("dash-state").textContent = "최근 수정(임시저장): " + fmt(dl[0].commit.author.date) + " · 최근 홈페이지 반영: " + (lastCms ? fmt(lastCms.commit.author.date) : "관리자 페이지에서 반영한 기록 없음") +
          " · 아직 홈페이지에 반영하지 않은 변경 파일: " + files.length + "개" + (C.isDirty() ? " (+ 임시저장하지 않은 수정 있음)" : "");
        recent.lastChild.remove();
        recent.appendChild(el("ul", { class: "log" }, list.filter(function (c) { return !/^\[build\]/.test(c.commit.message); }).slice(0, 8).map(function (c) {
          return el("li", null, el("time", { text: fmt(c.commit.author.date) }), el("span", { text: c.commit.message.split("\n")[0] }), el("small", { text: c.commit.author.name }));
        })));
      } catch (e) { var ds = document.getElementById("dash-state"); if (ds) ds.textContent = e.message; }
    })();
  };
  function fmt(d) { var x = new Date(d); return isNaN(x) ? "" : x.getFullYear() + "." + String(x.getMonth() + 1).padStart(2, "0") + "." + String(x.getDate()).padStart(2, "0") + " " + String(x.getHours()).padStart(2, "0") + ":" + String(x.getMinutes()).padStart(2, "0"); }

  /* ───── 3. 전체 페이지 카피 ───── */
  var PAGES = [["home", "메인페이지"], ["overview", "회사소개 › 기업소개"], ["greeting", "회사소개 › 대표이사 인사말"], ["philosophy", "회사소개 › 경영이념"], ["certificates", "인증현황"], ["location", "오시는 길"],
    ["productList", "제품 목록 화면 공통"], ["detail", "제품 상세 화면 공통"], ["applications", "설치사례"], ["resources", "자료실"], ["contact", "문의하기"], ["footer", "푸터(하단)"],
    ["nav", "공통 버튼·메뉴 문구"], ["common", "공통 문구"], ["spec", "기본 사양 항목명"], ["notFound", "없는 페이지 안내(404)"]];
  var SECT = { hero: "메인 비주얼(최상단)", products: "제품소개 섹션", roadStud: "도로표지병 소개", lighting: "LED 경관조명 소개", tech: "기술력 섹션", collection: "주요 제품 섹션", gallery: "설치사례 섹션",
    about: "회사 소개 섹션", certs: "인증현황 섹션", contact: "문의 유도 영역(하단 녹색 띠)", items: "항목", ipTypes: "지적재산권 유형 이름" };
  var KEY = { title: "제목", description: "검색 결과 설명(Meta Description)", eyebrow: "영문 라벨(제목 위 작은 글씨)", h1: "페이지 큰 제목", lead: "소개 문장", desc: "설명", body: "본문", statement: "강조 문장",
    cta: "버튼명", cta1: "버튼 1 이름", cta2: "버튼 2 이름", sub: "보조 카피", tag: "보조 문구(굵은 글씨)", imageAlt: "이미지 설명(대체 텍스트)", alt: "이미지 설명(대체 텍스트)", name: "이름", en: "영문 표기", types: "유형 목록",
    scope: "적용 제품", scopeLabel: "'적용 제품' 라벨", label: "표시 이름", headline: "헤드라인", paragraphs: "인사말 본문", signCompany: "서명: 회사명", signTitle: "서명: 직함", signName: "서명: 이름", note: "안내 문구",
    copyright: "저작권 문구", tagline: "푸터 슬로건", menu: "메뉴 제목", repModel: "'대표 모델' 라벨", group: "연결할 제품", id: "연결할 설치사례 사진", href: "연결 주소(비우면 제품 상세로 이동)", ko: "국문", en_: "영문" };
  var SHARED = { group: 1, id: 1, href: 1 }, PARA = { body: 1, paragraphs: 1 }, SEO_KEYS = { title: 1, description: 1 };
  function keyLabel(k, depth) { if (depth === 0 && k === "title") return "브라우저 제목(Title)"; return KEY[k] || SECT[k] || k; }
  function walk(host, ko, en, depth, pageKey) {
    Object.keys(ko).forEach(function (k) {
      var v = ko[k];
      if (k === "lang") return;
      if (en[k] === undefined) en[k] = JSON.parse(JSON.stringify(v));
      var label = keyLabel(k, depth);
      if (typeof v === "string") {
        if (SHARED[k]) return host.appendChild(sharedField(label, k, ko, en));
        var multi = v.length > 38 || v.indexOf("\n") > -1 || /^(title|desc|lead|statement|headline|note|sub|body)$/.test(k) && depth > 0;
        host.appendChild(F.pair(label, ko, k, en, k, { multi: multi, rows: v.length > 120 ? 5 : 2, hint: multi ? undefined : "" }));
      } else if (Array.isArray(v) && (v.length === 0 || typeof v[0] === "string")) {
        host.appendChild(el("div", { class: "pair" }, F.list(ko, k, label + " (국문)", { paras: PARA[k], rows: PARA[k] ? 9 : 3, lang: "ko" }), F.list(en, k, label + " (영문)", { paras: PARA[k], rows: PARA[k] ? 9 : 3, lang: "en" })));
      } else if (Array.isArray(v)) {
        var box = el("fieldset", { class: "grp" }, el("legend", { text: label + " 목록" }));
        v.forEach(function (item, i) {
          var it = el("div", { class: "grp-item" }, el("div", { class: "grp-bar" }, el("b", { text: (i + 1) + "번" }), orderBtnsBoth(ko[k], en[k], i),
            btn("삭제", function () { ko[k].splice(i, 1); en[k].splice(i, 1); C.changed(); rerender(); }, "sm ghost")));
          walk(it, item, en[k][i] || (en[k][i] = JSON.parse(JSON.stringify(item))), depth + 1, pageKey);
          box.appendChild(it);
        });
        box.appendChild(btn("+ 항목 추가", function () {
          var blank = {}; Object.keys(v[0] || { title: "", desc: "" }).forEach(function (kk) { blank[kk] = ""; });
          ko[k].push(blank); en[k].push(JSON.parse(JSON.stringify(blank))); C.changed(); rerender();
        }, "sm"));
        host.appendChild(box);
      } else if (v && typeof v === "object") {
        var fs = el("fieldset", { class: "grp" }, el("legend", { text: label }));
        walk(fs, v, en[k], depth + 1, pageKey);
        host.appendChild(fs);
      }
    });
  }
  function orderBtnsBoth(a, b, i) {
    var mv = function (d) { var j = i + d; if (j < 0 || j >= a.length) return; [a, b].forEach(function (x) { var t = x[i]; x[i] = x[j]; x[j] = t; }); C.changed(); rerender(); };
    return [btn("↑", function () { mv(-1); }, "sm"), btn("↓", function () { mv(1); }, "sm")];
  }
  function sharedField(label, k, ko, en) { // 국문·영문 공통 값(연결 대상)
    var opts = [["", "(선택 안 함)"]];
    if (k === "group") D().products.groups.filter(live).forEach(function (g) { opts.push([g.id, g.nameKo]); });
    else if (k === "id") D().installations.items.filter(live).forEach(function (i) { opts.push([i.id, i.id + " · " + sceneName(i.scene)]); });
    if (k === "href") { var t = F.text(ko, k, label); t.querySelector("input").addEventListener("input", function () { en[k] = ko[k]; }); return t; }
    return F.select(ko, k, label + " (국문·영문 공통)", opts, { after: function () { en[k] = ko[k]; } });
  }
  function sceneName(id) { var s = D().installations.scenes.filter(function (x) { return x.id === id; })[0]; return s ? s.nameKo : id; }
  VIEWS.copy = function () {
    var page = ctx.page || "home";
    var tabs = el("div", { class: "tabs" }, PAGES.filter(function (p) { return D().ko[p[0]] !== undefined; }).map(function (p) { return btn(p[1], function () { go("copy", { page: p[0] }); }, "tab" + (p[0] === page ? " on" : "")); }));
    var body = card(null);
    walk(body, D().ko[page], D().en[page], 0, page);
    main().append(head("전체 페이지 카피 관리", "수정할 페이지를 고른 뒤 국문과 영문을 각각 고칩니다. 한쪽을 고쳐도 다른 언어는 바뀌지 않습니다.", btn("이 페이지 미리보기", openPreview)), tabs, body);
  };
  VIEWS.about = function () {
    var imgs = D().company.site.homeImages;
    main().append(head("회사소개 관리", "기업소개·인사말·경영이념 문구와 회사소개에 쓰이는 사진을 관리합니다."),
      el("div", { class: "tabs" }, [["overview", "기업소개"], ["greeting", "대표이사 인사말"], ["philosophy", "경영이념"]].map(function (p) { return btn(p[1] + " 문구 수정", function () { go("copy", { page: p[0] }); }, "tab"); })),
      card("회사소개 사진", imageBox({ label: "기업소개 페이지 큰 사진", get: function () { return imgs.overview; }, set: function (r) { imgs.overview = r && r[0]; }, dir: function () { return "assets/img/company"; }, name: function () { return "overview"; }, sizes: IMG.wide }),
        imageBox({ label: "메인페이지 회사 소개 섹션 사진", get: function () { return imgs.about; }, set: function (r) { imgs.about = r && r[0]; }, dir: function () { return "assets/img/company"; }, name: function () { return "about"; }, sizes: IMG.photo.slice(0, 1) })));
  };

  /* ───── 2. 메인페이지 ───── */
  VIEWS.home = function () {
    var site = D().company.site, hi = site.heroImage, secs = site.homeSections, imgs = site.homeImages;
    var names = { products: "제품소개(도로표지병·LED 경관조명)", tech: "기술력 소개", collection: "주요 제품", gallery: "대표 설치사례", about: "회사 소개", certs: "인증현황", contact: "문의·카탈로그 영역" };
    main().append(head("메인페이지 관리", "메인 비주얼 이미지와 섹션별 사진, 섹션 공개 여부를 관리합니다. 문구는 '전체 페이지 카피 관리 › 메인페이지'에서 고칩니다.", btn("메인페이지 문구 수정", function () { go("copy", { page: "home" }); })),
      card("메인 비주얼(최상단 배너) 이미지",
        imageBox({ label: "PC·모바일 공통 배경 사진 (모바일용 작은 크기는 자동으로 함께 만들어집니다)", get: function () { return hi; },
          set: function (r) { if (r) { site.heroImage = hi = { src: r[0].src, src900: r[1].src, w: r[0].w, h: r[0].h }; } }, dir: function () { return "assets/img/banners"; }, name: function () { return "hero"; }, sizes: IMG.hero }),
        el("p", { class: "muted", text: "현재 디자인은 사진 한 장을 배경 전체에 까는 방식입니다(슬라이드 아님). 제목·설명·버튼명은 문구 수정에서 바꿉니다." })),
      card("섹션별 사진",
        imageBox({ label: "제품소개 섹션 — 도로표지병 대표 사진", get: function () { return imgs.roadStud; }, set: function (r) { imgs.roadStud = r && r[0]; }, dir: function () { return "assets/img/banners"; }, name: function () { return "home-road-stud"; }, sizes: IMG.wide }),
        imageBox({ label: "제품소개 섹션 — LED 경관조명 대표 사진", get: function () { return imgs.lighting; }, set: function (r) { imgs.lighting = r && r[0]; }, dir: function () { return "assets/img/banners"; }, name: function () { return "home-lighting"; }, sizes: IMG.wide }),
        el("p", { class: "muted", text: "주요 제품 섹션의 제품 사진은 각 제품의 대표 이미지를, 설치사례 섹션은 설치사례 사진을 그대로 씁니다. 어떤 제품·사진을 보여 줄지는 문구 수정 화면의 '주요 제품 섹션', '설치사례 섹션'에서 고릅니다." })),
      card("섹션 공개 / 숨김", el("p", { class: "muted", text: "숨겨도 내용은 지워지지 않으며, 다시 켜면 그대로 나타납니다." }),
        Object.keys(names).map(function (k) { return F.check(secs, k, names[k], { def: true }); })));
  };

  /* ───── 5. 제품관리 ───── */
  var POWER = [["battery", "배터리형"], ["hybrid", "하이브리드형"], ["solar", "태양광형"], ["electric", "전기형"], ["unconfirmed", "확인 필요"]];
  var SPEC_KEYS = [["", "직접 입력"], ["lightingDevice", "조명장치"], ["powerSupply", "전원장치"], ["materials", "주요 재질"], ["size", "크기"], ["lightingMethod", "점등방식"], ["powerConsumption", "소비전력"]];
  function catName(id) { var c = D().products.categories.filter(function (x) { return x.id === id; })[0]; return c ? c.nameKo : id; }
  function subName(g) { var s = D().products.subcategories.filter(function (x) { return x.id === g.subcategory && x.category === g.category; })[0]; return s ? s.nameKo : ""; }
  function allModels() { var out = []; D().products.groups.forEach(function (g) { g.models.forEach(function (m) { out.push({ g: g, m: m }); }); }); return out; }
  function duplicates() {
    var seen = {}, dup = [];
    allModels().filter(function (x) { return live(x.g) && live(x.m); }).forEach(function (x) {
      [["모델명", x.m.model], ["나라장터 식별번호", x.m.procurementId]].forEach(function (p) { if (!p[1]) return; var k = p[0] + ":" + p[1]; if (seen[k]) dup.push(p[0] + " " + p[1]); seen[k] = 1; });
    });
    return dup;
  }
  VIEWS.products = function () {
    if (ctx.group) return groupEditor(ctx.group);
    var P = D().products, f = ctx.f || (ctx.f = { q: "", cat: "", sub: "", power: "", st: "", trash: false, page: 0 });
    if (ctx.create) { ctx.create = false; return newGroup(); }
    var bar = el("div", { class: "filters" });
    var q = el("input", { type: "search", placeholder: "제품명 · 모델명 · 나라장터 식별번호 검색", value: f.q }); q.addEventListener("input", function () { f.q = q.value; f.page = 0; draw(); });
    var sel = function (key, opts) { var s = el("select", null, opts.map(function (o) { return el("option", { value: o[0], text: o[1] }); })); s.value = f[key]; s.addEventListener("change", function () { f[key] = s.value; f.page = 0; draw(); }); return s; };
    C.add(bar, [q, sel("cat", [["", "전체 카테고리"]].concat(P.categories.filter(live).map(function (c) { return [c.id, c.nameKo]; }))),
      sel("sub", [["", "전체 제품군 유형"]].concat(P.subcategories.map(function (s) { return [s.category + "@" + s.id, catName(s.category) + " › " + s.nameKo]; }))),
      sel("power", [["", "전체 전원방식"]].concat(POWER)), sel("st", [["", "전체 상태"], ["on", "공개"], ["off", "비공개"]]),
      btn(f.trash ? "← 제품 목록" : "휴지통", function () { f.trash = !f.trash; f.page = 0; draw(); }, "sm ghost")]);
    var table = el("div");
    var dup = duplicates();
    main().append(head("제품관리", "모델 하나하나가 독립된 제품입니다. 행을 누르면 해당 제품을 수정합니다.", btn("+ 신규 제품 등록", newGroup, "primary")),
      dup.length ? el("p", { class: "warn", text: "중복 확인: " + dup.slice(0, 6).join(", ") + (dup.length > 6 ? " 외 " + (dup.length - 6) + "건" : "") + " — 같은 값이 두 번 등록되어 있습니다." }) : null, bar, table);
    function draw() {
      var norm = function (s) { return String(s || "").toLowerCase().replace(/[\s\-_.]/g, ""); }, qq = norm(f.q);
      var rows = allModels().filter(function (x) {
        var del = x.g.deleted || x.m.deleted; if (f.trash !== !!del) return false;
        if (f.cat && x.g.category !== f.cat) return false;
        if (f.sub && x.g.category + "@" + x.g.subcategory !== f.sub) return false;
        if (f.power && x.m.powerType !== f.power) return false;
        var on = isOn(x.g) && isOn(x.m); if (f.st === "on" && !on) return false; if (f.st === "off" && on) return false;
        return !qq || norm([x.g.nameKo, x.g.nameEn, x.m.nameKo, x.m.model, x.m.procurementId].join(" ")).indexOf(qq) > -1;
      });
      var per = 40, pages = Math.max(1, Math.ceil(rows.length / per)); if (f.page >= pages) f.page = 0;
      table.textContent = "";
      var t = el("table", { class: "tbl" }, el("thead", null, el("tr", null, ["", "카테고리", "제품군", "제품명", "모델명", "식별번호", "전원방식", "상태", "순서", ""].map(function (h) { return el("th", { text: h }); }))));
      var tb = el("tbody");
      rows.slice(f.page * per, f.page * per + per).forEach(function (x) {
        var gi = D().products.groups.indexOf(x.g), mi = x.g.models.indexOf(x.m);
        var open = function () { go("products", { group: x.g.id, model: x.m.id, f: f }); };
        var tr = el("tr", { class: "click" }, el("td", null, C.thumb((x.m.images && x.m.images[0] || {}).src, "thumb")), el("td", { text: catName(x.g.category) }), el("td", { text: subName(x.g) }),
          el("td", { text: x.g.nameKo }), el("td", null, el("b", { text: x.m.model })), el("td", { text: x.m.procurementId || "–" }), el("td", { text: (POWER.filter(function (p) { return p[0] === x.m.powerType; })[0] || ["", ""])[1] }),
          el("td", null, isOn(x.g) ? statusBadge(x.m) : statusBadge(x.g)), el("td", { text: (gi + 1) + "-" + (mi + 1) }));
        [].slice.call(tr.children, 0, 9).forEach(function (td) { td.addEventListener("click", open); });
        tr.appendChild(el("td", { class: "act" }, f.trash
          ? [btn("복구", function () { if (x.m.deleted) { delete x.m.deleted; } else { delete x.g.deleted; } C.changed(); draw(); C.toast("복구했습니다. 비공개 상태이니 확인 후 공개로 바꿔 주세요."); }, "sm"),
             btn("완전 삭제", function () { C.confirmBox("완전히 삭제할까요?", x.m.model + " 의 데이터를 목록에서 완전히 지웁니다.\n(변경 이력에서는 여전히 복구할 수 있습니다.)", "완전 삭제", true).then(function (ok) { if (!ok) return; if (x.g.deleted) D().products.groups.splice(gi, 1); else x.g.models.splice(mi, 1); C.changed(); draw(); }); }, "sm ghost")]
          : [btn("수정", open, "sm"), btn("복제", function () { cloneModel(x.g, x.m); }, "sm"), btn("삭제", function () { softDelete(x.m, x.m.model, draw); }, "sm ghost")]));
        tb.appendChild(tr);
      });
      t.appendChild(tb); table.appendChild(t);
      if (!rows.length) table.appendChild(el("p", { class: "empty", text: f.trash ? "휴지통이 비어 있습니다." : "조건에 맞는 제품이 없습니다." }));
      table.appendChild(el("div", { class: "pager" }, el("span", { text: rows.length + "개 모델" }), pages > 1 ? Array.from({ length: pages }, function (_, i) { return btn(String(i + 1), function () { f.page = i; draw(); }, "sm" + (i === f.page ? " on" : "")); }) : null));
    }
    draw();
  };
  function newGroup() {
    var P = D().products, cat = P.categories.filter(live)[0];
    var g = { id: "", category: cat ? cat.id : "", subcategory: "", nameKo: "새 제품", nameEn: "New product", published: false, descriptionKo: [], descriptionEn: [], ledColorsCatalog: [], installationCaseIds: [],
      sourceCatalogPage: "", verificationStatus: "verified", issueRefs: [], createdAt: new Date().toISOString(), models: [] };
    g.id = uniqueId("p-" + C.uid(), P.groups.map(function (x) { return x.id; }));
    g.models.push(blankModel(g));
    P.groups.push(g); C.changed();
    C.toast("새 제품을 비공개 상태로 만들었습니다. 내용을 입력한 뒤 '공개'로 바꿔 주세요.");
    go("products", { group: g.id });
  }
  function blankModel(g) {
    var ids = allModels().map(function (x) { return x.m.id; });
    return { id: uniqueId("m-" + C.uid(), ids), model: "", nameKo: g.nameKo, nameEn: g.nameEn, powerType: "electric", ledColors: [], procurementId: "", price: null, priceBasis: null, images: [], specifications: [], published: false,
      verificationStatus: "verified", issueRefs: [], createdAt: new Date().toISOString() };
  }
  function cloneModel(g, m) {
    var c = JSON.parse(JSON.stringify(m));
    c.id = uniqueId(m.id + "-copy", allModels().map(function (x) { return x.m.id; })); c.model = m.model + " (복사)"; c.published = false; delete c.deleted; delete c.modelSource; c.createdAt = new Date().toISOString();
    g.models.splice(g.models.indexOf(m) + 1, 0, c); C.changed();
    C.toast("복제했습니다. 비공개 상태로 추가되었으니 모델명과 식별번호를 확인해 주세요.");
    go("products", { group: g.id, model: c.id });
  }
  function groupEditor(gid) {
    var P = D().products, g = P.groups.filter(function (x) { return x.id === gid; })[0];
    if (!g) return go("products");
    var subs = P.subcategories.filter(function (s) { return s.category === g.category; }).map(function (s) { return [s.id, s.nameKo]; });
    var gi = P.groups.indexOf(g);
    var info = card("제품 페이지 정보 (이 제품군에 속한 모델들이 한 페이지에 함께 표시됩니다)",
      el("div", { class: "pair" }, F.select(g, "category", "상위 카테고리", P.categories.filter(live).map(function (c) { return [c.id, c.nameKo]; }), { after: function () { g.subcategory = ""; rerender(); } }),
        F.select(g, "subcategory", "하위 제품군(필터 유형)", [["", "(없음)"]].concat(subs))),
      F.pair("제품명(페이지 제목)", g, "nameKo", g, "nameEn"),
      el("div", { class: "pair" }, F.list(g, "descriptionKo", "제품 특징·설명 (국문)", { rows: 5, lang: "ko" }), F.list(g, "descriptionEn", "제품 특징·설명 (영문)", { rows: 5, lang: "en" })),
      relatedPicker(g),
      el("div", { class: "pair" }, F.check(g, "published", "이 제품 페이지를 홈페이지에 공개", { def: true, after: rerender }),
        el("div", { class: "f" }, el("span", { class: "f-l", text: "목록에서의 순서" }), el("div", null, btn("↑ 앞으로", function () { moveGroup(g, -1); }, "sm"), btn("↓ 뒤로", function () { moveGroup(g, 1); }, "sm"), el("span", { class: "muted", text: " 현재 " + (gi + 1) + "번째" })))));
    var models = el("div");
    g.models.forEach(function (m, mi) {
      if (m.deleted) return;
      var open = ctx.model ? ctx.model === m.id : g.models.filter(live).length === 1;
      var d = el("details", { class: "model", open: open }, el("summary", null, C.thumb((m.images[0] || {}).src, "thumb"), el("b", { text: m.model || "(모델명 없음)" }), el("span", { text: m.procurementId || "" }), statusBadge(m),
        el("span", { class: "sp" }), orderBtns(g.models, mi), btn("복제", function (e) { e.preventDefault(); cloneModel(g, m); }, "sm"), btn("삭제", function (e) { e.preventDefault(); softDelete(m, m.model || "모델"); }, "sm ghost")));
      d.addEventListener("toggle", function () { if (d.open) ctx.model = m.id; });
      d.append(el("div", { class: "pair" }, F.text(m, "model", "모델명"), F.text(m, "procurementId", "나라장터 식별번호")),
        F.pair("모델별 제품명", m, "nameKo", m, "nameEn"),
        el("div", { class: "pair" }, F.select(m, "powerType", "전원방식(제품 유형)", POWER), colorPicker(m)),
        F.check(m, "published", "이 모델을 홈페이지에 공개", { def: true, after: rerender }),
        imagesEditor(g, m), specEditor(m));
      models.appendChild(d);
    });
    main().append(head(g.nameKo, "제품 페이지 주소: products/" + g.id + ".html" + (isOn(g) ? "" : " · 현재 비공개"), btn("← 제품 목록", function () { go("products", { f: ctx.f }); }),
      btn("이 제품 페이지 삭제", function () { softDelete(g, g.nameKo, function () { go("products"); }); }, "ghost")),
      info, el("h3", { class: "sub", text: "모델 " + g.models.filter(live).length + "개" }), models,
      btn("+ 이 제품 페이지에 모델 추가", function () { var m = blankModel(g); g.models.push(m); C.changed(); go("products", { group: g.id, model: m.id }); }));
  }
  function moveGroup(g, d) {
    var arr = D().products.groups, same = arr.filter(function (x) { return x.category === g.category && live(x); }), i = same.indexOf(g), other = same[i + d];
    if (!other) return; var a = arr.indexOf(g), b = arr.indexOf(other); arr[a] = other; arr[b] = g; C.changed(); rerender();
  }
  function colorPicker(m) {
    var names = D().products.ledColorNames, box = el("div", { class: "f" }, el("span", { class: "f-l", text: "LED 색상" }));
    var wrap = el("div", { class: "chips" });
    Object.keys(names).forEach(function (k) {
      var c = el("input", { type: "checkbox", checked: (m.ledColors || []).indexOf(k) > -1 });
      c.addEventListener("change", function () { m.ledColors = (m.ledColors || []).filter(function (x) { return x !== k; }); if (c.checked) m.ledColors.push(k); C.changed(); });
      wrap.appendChild(el("label", { class: "chip" }, c, names[k].ko));
    });
    box.appendChild(wrap); return box;
  }
  function relatedPicker(g) {
    var items = D().installations.items.filter(live), box = el("div", { class: "f" }, el("span", { class: "f-l", text: "관련 설치사례 (" + (g.installationCaseIds || []).length + "장 선택) — 사진을 눌러 선택/해제" }));
    var wrap = el("div", { class: "picker" });
    items.forEach(function (i) {
      var on = (g.installationCaseIds || []).indexOf(i.id) > -1;
      var b = el("button", { type: "button", class: "pick" + (on ? " on" : ""), title: sceneName(i.scene) }, C.thumb(i.thumb || i.image, ""));
      b.addEventListener("click", function () { g.installationCaseIds = (g.installationCaseIds || []).filter(function (x) { return x !== i.id; }); if (!b.classList.contains("on")) g.installationCaseIds.push(i.id); b.classList.toggle("on"); C.changed(); });
      wrap.appendChild(b);
    });
    var d = el("details", null, el("summary", { text: "설치사례 사진 고르기" }), wrap); box.appendChild(d); return box;
  }
  function imagesEditor(g, m) {
    var box = el("div", { class: "f" }, el("span", { class: "f-l", text: "제품 이미지 — 첫 번째가 대표 이미지입니다. 이 모델의 이미지만 바뀌며 다른 모델에는 영향을 주지 않습니다." }));
    var list = el("div", { class: "imgs" });
    (m.images = m.images || []).forEach(function (im, i) {
      var shared = allModels().filter(function (x) { return x.m !== m && live(x.m) && (x.m.images || []).some(function (y) { return y.src === im.src; }); }).length;
      list.appendChild(el("div", { class: "img-item" },
        imageBox({ label: (i === 0 ? "대표 이미지" : "추가 이미지 " + i) + (shared ? " · 현재 다른 " + shared + "개 모델과 같은 사진 사용 중(교체해도 이 모델만 바뀝니다)" : ""), get: function () { return m.images[i]; },
          set: function (r) { if (r) m.images[i] = Object.assign({}, { altKo: im.altKo, altEn: im.altEn }, r[0]); }, dir: function () { return "assets/img/products/" + g.id; }, name: function () { return C.slug(m.model) || m.id; }, sizes: IMG.product }),
        el("div", { class: "pair" }, F.text(im, "altKo", "이미지 설명 (국문)", { ph: "비우면 제품명·모델명이 자동으로 쓰입니다" }), F.text(im, "altEn", "이미지 설명 (영문)")),
        el("div", { class: "grp-bar" }, orderBtns(m.images, i), i > 0 ? btn("대표로 지정", function () { m.images.unshift(m.images.splice(i, 1)[0]); C.changed(); rerender(); }, "sm") : null,
          btn("이 이미지 삭제", function () { m.images.splice(i, 1); C.changed(); rerender(); }, "sm ghost"))));
    });
    box.append(list, btn("+ 이미지 추가", async function () {
      var f = await C.pickFile("image/jpeg,image/png,image/webp"); if (!f) return;
      try { var r = await C.stageImage(f, { dir: "assets/img/products/" + g.id, name: (C.slug(m.model) || m.id) + "-" + C.uid(), sizes: IMG.product }); m.images.push(r[0]); C.changed(); rerender(); } catch (e) { C.toast(e.message, "err"); }
    }, "sm"));
    return box;
  }
  function specEditor(m) {
    var box = el("div", { class: "f" }, el("span", { class: "f-l", text: "제품 사양표 — 항목을 자유롭게 추가·삭제·정렬할 수 있습니다. 값이 비어 있는 항목은 홈페이지에 표시되지 않습니다." }));
    var t = el("table", { class: "tbl spec" }, el("thead", null, el("tr", null, ["항목", "항목명 (국문)", "항목명 (영문)", "값 (국문)", "값 (영문)", ""].map(function (h) { return el("th", { text: h }); }))));
    var tb = el("tbody");
    (m.specifications = m.specifications || []).forEach(function (s, i) {
      var def = (SPEC_KEYS.filter(function (k) { return k[0] === (s.key || ""); })[0] || ["", ""])[1], defEn = s.key ? (D().en.spec[s.key] || "") : "";
      var k = el("select", null, SPEC_KEYS.map(function (o) { return el("option", { value: o[0], text: o[1] }); })); k.value = s.key || "";
      k.addEventListener("change", function () { s.key = k.value; C.changed(); rerender(); });
      var inp = function (key, ph, area) { var x = el(area ? "textarea" : "input", { placeholder: ph || "", rows: 2 }); x.value = s[key] || ""; x.addEventListener("input", function () { s[key] = x.value; C.changed(); }); return x; };
      tb.appendChild(el("tr", null, el("td", null, k), el("td", null, inp("labelKo", s.key ? def + " (기본)" : "예: 색온도")), el("td", null, inp("labelEn", s.key ? defEn + " (기본)" : "e.g. Color temperature")),
        el("td", null, inp("ko", "", true)), el("td", null, inp("en", "", true)),
        el("td", { class: "act" }, orderBtns(m.specifications, i), btn("삭제", function () { m.specifications.splice(i, 1); C.changed(); rerender(); }, "sm ghost"))));
    });
    t.appendChild(tb);
    box.append(el("div", { class: "scroll" }, t), btn("+ 사양 항목 추가", function () { m.specifications.push({ key: "", labelKo: "", labelEn: "", ko: "", en: "" }); C.changed(); rerender(); }, "sm"));
    return box;
  }

  /* ───── 6. 카테고리 ───── */
  VIEWS.categories = function () {
    var P = D().products;
    var cats = el("div");
    P.categories.forEach(function (c, i) {
      if (c.deleted) return;
      var n = P.groups.filter(function (g) { return g.category === c.id && live(g); }).length;
      var d = el("details", { class: "model" }, el("summary", null, el("b", { text: c.nameKo }), el("span", { text: "제품 페이지 " + n + "개 · 주소 " + c.page }), statusBadge(c), el("span", { class: "sp" }), orderBtns(P.categories, i),
        btn("삭제", function (e) { e.preventDefault(); deleteCategory(c, n); }, "sm ghost")));
      d.append(F.pair("카테고리명", c, "nameKo", c, "nameEn"), F.text(c, "eyebrow", "영문 라벨(페이지 상단 작은 글씨)"), F.pair("카테고리 설명", c, "leadKo", c, "leadEn", { multi: true }),
        F.pair("브라우저 제목(Title)", c, "seoTitleKo", c, "seoTitleEn"), F.pair("검색 결과 설명", c, "seoDescKo", c, "seoDescEn", { multi: true }),
        el("div", { class: "pair" }, F.check(c, "published", "홈페이지에 공개", { def: true, after: rerender }), F.check(c, "showPowerFilter", "목록에 전원방식 필터 표시")),
        el("h4", { text: "하위 제품군(목록 필터 유형)" }), subEditor(c));
      cats.appendChild(d);
    });
    main().append(head("제품 카테고리 관리", "상위 카테고리와 하위 제품군을 관리합니다. 새 카테고리를 만들면 제품 목록 페이지와 메뉴가 함께 만들어집니다.", btn("+ 신규 카테고리", function () {
      var id = uniqueId("category-" + (P.categories.length + 1), P.categories.map(function (x) { return x.id; }));
      P.categories.push({ id: id, nameKo: "새 카테고리", nameEn: "New category", page: id + ".html", published: false, eyebrow: "", leadKo: "", leadEn: "", seoTitleKo: "", seoTitleEn: "", seoDescKo: "", seoDescEn: "", cardLabel: "subcategory", showPowerFilter: false, columns: 3 });
      var nav = D().navigation.items.filter(function (x) { return x.id === "products"; })[0];
      if (nav) (nav.children = nav.children || []).push({ id: "cat-" + id, href: id + ".html", labelKo: "", labelEn: "", visible: true, categoryId: id });
      C.changed(); rerender(); C.toast("비공개 상태로 만들었습니다. 이름을 정하고 제품을 넣은 뒤 공개해 주세요.");
    }, "primary")), cats);
  };
  function subEditor(c) {
    var P = D().products, box = el("div");
    P.subcategories.forEach(function (s, i) {
      if (s.category !== c.id) return;
      var used = P.groups.filter(function (g) { return g.category === c.id && g.subcategory === s.id && live(g); }).length;
      box.appendChild(el("div", { class: "line" }, F.text(s, "nameKo", "국문"), F.text(s, "nameEn", "영문"), el("span", { class: "muted", text: "제품 " + used + "개" }),
        btn("↑", function () { var j = i - 1; while (j >= 0 && P.subcategories[j].category !== c.id) j--; if (j >= 0) { P.subcategories[i] = P.subcategories[j]; P.subcategories[j] = s; C.changed(); rerender(); } }, "sm"),
        btn("삭제", function () { if (used) return C.toast("이 제품군에 속한 제품 " + used + "개를 먼저 다른 제품군으로 옮겨 주세요.", "err"); P.subcategories.splice(i, 1); C.changed(); rerender(); }, "sm ghost")));
    });
    box.appendChild(btn("+ 하위 제품군 추가", function () { P.subcategories.push({ id: uniqueId("sub-" + C.uid(), P.subcategories.map(function (x) { return x.id; })), category: c.id, nameKo: "새 제품군", nameEn: "New type" }); C.changed(); rerender(); }, "sm"));
    return box;
  }
  function deleteCategory(c, n) {
    var P = D().products, others = P.categories.filter(function (x) { return x !== c && live(x); });
    var sel = el("select", null, [el("option", { value: "", text: "제품을 비공개로 전환하고 보관" })].concat(others.map(function (o) { return el("option", { value: o.id, text: "'" + o.nameKo + "' 카테고리로 이동" }); })));
    C.modal("카테고리 삭제", el("div", null, el("p", { text: "'" + c.nameKo + "' 카테고리를 삭제합니다. 이 카테고리의 제품 페이지 " + n + "개를 어떻게 할까요? (제품 데이터는 지워지지 않습니다)" }), sel), [{ label: "취소", value: false }, { label: "삭제", value: true, kind: "danger" }]).then(function (ok) {
      if (!ok) return;
      P.groups.forEach(function (g) { if (g.category !== c.id) return; if (sel.value) { g.category = sel.value; g.subcategory = ""; } else g.published = false; });
      c.deleted = true; c.published = false; C.changed(); rerender();
    });
  }

  /* ───── 7~10. 목록형 관리(설치사례·인증서·지적재산권·자료실) ───── */
  function listView(o) {
    var arr = o.arr(), trash = ctx.trash;
    var box = el("div");
    arr.forEach(function (it, i) {
      if (!!it.deleted !== !!trash) return;
      if (o.filter && !o.filter(it)) return;
      var d = el("details", { class: "model", open: ctx.open === it.id }, el("summary", null, o.thumb ? C.thumb(o.thumb(it), "thumb") : null, el("b", { text: o.title(it) }), el("span", { text: o.sub ? o.sub(it) : "" }), statusBadge(it), o.flag ? o.flag(it) : null,
        el("span", { class: "sp" }), trash ? btn("복구", function (e) { e.preventDefault(); delete it.deleted; C.changed(); rerender(); }, "sm") : [orderBtns(arr, i), btn("삭제", function (e) { e.preventDefault(); softDelete(it, o.title(it)); }, "sm ghost")]));
      d.addEventListener("toggle", function () { if (d.open) ctx.open = it.id; });
      if (!trash) o.form(it, d);
      box.appendChild(d);
    });
    if (!box.children.length) box.appendChild(el("p", { class: "empty", text: trash ? "휴지통이 비어 있습니다." : o.empty || "등록된 항목이 없습니다." }));
    main().append(head(o.name, o.desc, btn(trash ? "← 목록" : "휴지통", function () { go(current, { trash: !trash }); }, "ghost"), trash ? null : btn("+ " + o.addLabel, function () { var n = o.make(); arr.push(n); C.changed(); go(current, { open: n.id }); }, "primary")), o.top ? o.top() : null, box);
  }
  function docForm(kind) {
    return function (it, d) {
      var types = kind === "ip" ? [["patent", "특허권"], ["design", "디자인권"], ["trademark", "상표권"], ["utility", "실용신안권"], ["other", "기타 지적재산권"]] : null;
      d.append(imageBox({ label: "문서 이미지 — 교체해도 제목과 다른 정보는 그대로 유지됩니다", get: function () { return it.image ? { src: it.image, w: it.w, h: it.h } : null; },
        set: function (r) { if (r) { it.image = r[0].src; it.w = r[0].w; it.h = r[0].h; } }, dir: function () { return kind === "ip" ? "assets/img/intellectual-properties" : "assets/img/certificates"; }, name: function () { return it.id; }, sizes: IMG.doc }),
        F.pair("문서 제목", it, "nameKo", it, "nameEn"), types ? F.select(it, "type", "지적재산권 유형", types) : null);
      if (kind === "ip") d.append(el("div", { class: "pair" }, F.text(it, "appNo", "출원번호"), F.text(it, "regNo", "등록번호")), el("div", { class: "pair" }, F.text(it, "appDate", "출원일", { type: "date" }), F.text(it, "regDate", "등록일", { type: "date" })), F.text(it, "owner", "권리자"));
      else d.append(el("div", { class: "pair" }, F.text(it, "issuer", "발급기관"), F.text(it, "holder", "발급 대상 법인명")), el("div", { class: "pair" }, F.text(it, "issueDate", "발급일", { type: "date" }), F.text(it, "validUntil", "유효기간(만료일)", { type: "date" })));
      d.append(F.pair("설명", it, "descKo", it, "descEn", { multi: true }), F.check(it, "published", "홈페이지에 공개", { def: true, after: rerender }),
        el("p", { class: "muted", text: "개인정보나 내부 정보가 보이는 원본은 올리지 마세요. 올린 이미지는 누구나 볼 수 있는 홈페이지에 공개됩니다." }));
    };
  }
  VIEWS.certificates = function () {
    var today = new Date().toISOString().slice(0, 10);
    listView({ name: "인증서 관리", desc: "기업 인증서를 추가·교체합니다. 이미지와 제목은 문서 고유 ID로 연결되어 한 장을 바꿔도 다른 문서에는 영향이 없습니다.", addLabel: "신규 인증서", arr: function () { return D().certificates.items; },
      thumb: function (x) { return x.image; }, title: function (x) { return x.nameKo || "(제목 없음)"; }, sub: function (x) { return [x.issuer, x.validUntil ? "유효기간 " + x.validUntil : ""].filter(Boolean).join(" · "); },
      flag: function (x) { return x.validUntil && x.validUntil < today ? badge("유효기간 지남", "warn") : null; },
      make: function () { return { id: "cert-" + C.uid(), nameKo: "", nameEn: "", image: "", published: false, type: "certificate", issuer: "", issueDate: "", validUntil: "", holder: "", descKo: "", descEn: "" }; }, form: docForm("cert") });
  };
  VIEWS.ip = function () {
    listView({ name: "지적재산권 관리", desc: "특허·디자인·상표·실용신안 등록증을 관리합니다. 공개 항목이 한 건이라도 있으면 인증현황 페이지에 '지적재산권' 영역이 나타납니다.", addLabel: "신규 지적재산권", arr: function () { return D().ip.items; },
      empty: "등록된 지적재산권이 없습니다. 현재 홈페이지에는 지적재산권 영역이 표시되지 않습니다.", thumb: function (x) { return x.image; }, title: function (x) { return x.nameKo || "(제목 없음)"; }, sub: function (x) { return [x.regNo, x.regDate].filter(Boolean).join(" · "); },
      make: function () { return { id: "ip-" + C.uid(), nameKo: "", nameEn: "", image: "", published: false, type: "patent", appNo: "", regNo: "", appDate: "", regDate: "", owner: "", descKo: "", descEn: "" }; }, form: docForm("ip") });
  };
  VIEWS.installations = function () {
    var I = D().installations, f = ctx.sf || "";
    var cats = D().products.categories.filter(live).map(function (c) { return [c.id, c.nameKo]; });
    listView({ name: "설치사례 관리", desc: "설치사례 사진을 등록·교체합니다. 설치사례 사진은 제품 이미지와 따로 관리되며 서로 영향을 주지 않습니다.", addLabel: "신규 설치사례", arr: function () { return I.items; },
      filter: function (x) { return !f || x.scene === f; },
      top: function () {
        var s = el("select", null, [el("option", { value: "", text: "전체 구분 (" + I.items.filter(live).length + "장)" })].concat(I.scenes.map(function (x) { return el("option", { value: x.id, text: catName(x.category) + " › " + x.nameKo }); }))); s.value = f;
        s.addEventListener("change", function () { go("installations", { sf: s.value }); });
        return el("div", { class: "filters" }, s, btn("설치 유형(구분) 관리", function () { go("scenes"); }, "sm"));
      },
      thumb: function (x) { return x.thumb || x.image; }, title: function (x) { return x.titleKo || sceneName(x.scene) + " · " + x.id; }, sub: function (x) { return catName(x.category) + (x.sourceCatalogPage ? " · 카탈로그 " + x.sourceCatalogPage + "P" : ""); },
      make: function () { return { id: "inst-" + C.uid(), category: cats[0] ? cats[0][0] : "", scene: f || (I.scenes[0] || {}).id || "", image: "", thumb: "", published: false, relatedGroupIds: [], sourceCatalogPage: "", titleKo: "", titleEn: "", descKo: "", descEn: "" }; },
      form: function (it, d) {
        d.append(imageBox({ label: "설치사례 사진 (목록용 작은 사진은 자동으로 함께 만들어집니다)", get: function () { return it.image ? { src: it.image, w: it.w, h: it.h } : null; },
          set: function (r) { if (r) { it.image = r[0].src; it.thumb = r[1].src; it.w = r[0].w; it.h = r[0].h; it.orientation = r[0].h > r[0].w * 1.05 ? "portrait" : "landscape"; } }, dir: function () { return "assets/img/installations"; }, name: function () { return it.id; }, sizes: IMG.photo }),
          el("div", { class: "pair" }, F.select(it, "category", "상위 분류", cats, { after: rerender }), F.select(it, "scene", "설치 유형", I.scenes.filter(function (s) { return s.category === it.category; }).map(function (s) { return [s.id, s.nameKo]; }))),
          F.pair("제목(선택)", it, "titleKo", it, "titleEn"), F.pair("설명(선택)", it, "descKo", it, "descEn", { multi: true }), F.pair("사진 설명(대체 텍스트)", it, "altKo", it, "altEn"),
          el("div", { class: "pair" }, F.text(it, "region", "설치지역(선택)"), F.text(it, "project", "프로젝트명(선택)")), el("div", { class: "pair" }, F.text(it, "date", "시공일자(선택)"), F.text(it, "client", "발주처(선택)")),
          F.text(it, "model", "설치 제품 모델명(선택)", { hint: "확인된 정보만 입력하세요. 비워 두면 홈페이지에 표시되지 않습니다." }), groupPicker(it), F.check(it, "published", "홈페이지에 공개", { def: true, after: rerender }));
      } });
  };
  function groupPicker(it) {
    var box = el("div", { class: "f" }, el("span", { class: "f-l", text: "관련 제품 (사진을 누르면 연결되는 제품 페이지)" })), wrap = el("div", { class: "chips" });
    D().products.groups.filter(function (g) { return live(g) && g.category === it.category; }).forEach(function (g) {
      var c = el("input", { type: "checkbox", checked: (it.relatedGroupIds || []).indexOf(g.id) > -1 });
      c.addEventListener("change", function () { it.relatedGroupIds = (it.relatedGroupIds || []).filter(function (x) { return x !== g.id; }); if (c.checked) it.relatedGroupIds.push(g.id); C.changed(); });
      wrap.appendChild(el("label", { class: "chip" }, c, g.nameKo));
    });
    box.appendChild(wrap); return box;
  }
  VIEWS.scenes = function () {
    var I = D().installations, cats = D().products.categories.filter(live).map(function (c) { return [c.id, c.nameKo]; });
    var box = card(null);
    I.scenes.forEach(function (s, i) {
      var used = I.items.filter(function (x) { return x.scene === s.id && live(x); }).length;
      box.appendChild(el("div", { class: "line" }, F.select(s, "category", "상위 분류", cats), F.text(s, "nameKo", "국문"), F.text(s, "nameEn", "영문"), el("span", { class: "muted", text: used + "장" }), orderBtns(I.scenes, i),
        btn("삭제", function () { if (used) return C.toast("이 유형의 설치사례 " + used + "장을 먼저 다른 유형으로 옮겨 주세요.", "err"); I.scenes.splice(i, 1); C.changed(); rerender(); }, "sm ghost")));
    });
    main().append(head("설치 유형(구분) 관리", "설치사례 페이지의 필터 버튼으로 쓰이는 분류입니다.", btn("← 설치사례", function () { go("installations"); }),
      btn("+ 유형 추가", function () { I.scenes.push({ id: "scene-" + C.uid(), category: cats[0][0], nameKo: "새 유형", nameEn: "New type", relatedGroupIds: [] }); C.changed(); rerender(); }, "primary")), box);
  };
  VIEWS.downloads = function () {
    listView({ name: "자료실 관리", desc: "카탈로그 등 내려받기 파일을 관리합니다. '대표 카탈로그'로 지정한 파일이 홈페이지 곳곳의 카탈로그 다운로드 버튼에 연결됩니다.", addLabel: "신규 자료", arr: function () { return D().downloads.items; },
      title: function (x) { return x.titleKo || "(제목 없음)"; }, sub: function (x) { return x.file + (x.date ? " · " + x.date : ""); }, flag: function (x) { return x.primary ? badge("대표 카탈로그", "on") : null; },
      make: function () { return { id: "file-" + C.uid(), primary: false, published: false, titleKo: "", titleEn: "", descKo: "", descEn: "", file: "", date: new Date().toISOString().slice(0, 10) }; },
      form: function (it, d) {
        var info = el("p", { class: "muted", text: it.file ? "현재 파일: " + it.file : "등록된 파일이 없습니다." });
        d.append(F.pair("자료 제목", it, "titleKo", it, "titleEn"), F.pair("자료 설명", it, "descKo", it, "descEn", { multi: true }), info,
          el("div", { class: "grp-bar" }, btn(it.file ? "PDF 파일 교체" : "PDF 파일 올리기", async function () {
            var f = await C.pickFile("application/pdf"); if (!f) return;
            try { var r = await C.stagePdf(f, "assets/docs/" + (C.slug(it.id) || "file") + "-" + C.uid() + ".pdf"); it.file = r.file; it.date = new Date().toISOString().slice(0, 10); C.changed(); rerender(); C.toast("파일을 올렸습니다(" + (r.bytes / 1048576).toFixed(1) + "MB). 임시저장을 눌러야 보관됩니다."); } catch (e) { C.toast(e.message, "err"); }
          }, "sm"), it.file ? el("a", { class: "btn sm", href: C.imgUrl(it.file), target: "_blank", rel: "noopener", text: "현재 파일 열어 보기" }) : null),
          el("div", { class: "pair" }, F.text(it, "date", "등록일", { type: "date" }), F.check(it, "published", "홈페이지에 공개", { def: true, after: rerender })),
          F.check(it, "primary", "대표 카탈로그로 지정 (홈페이지의 모든 '카탈로그 다운로드' 버튼에 연결)", { after: function () { if (it.primary) D().downloads.items.forEach(function (x) { if (x !== it) x.primary = false; }); rerender(); } }),
          el("p", { class: "muted", text: "카탈로그 파일을 바꿔도 제품 데이터는 바뀌지 않습니다. 제품 정보는 제품관리에서 따로 수정합니다." }));
      } });
  };

  /* ───── 11. 기업정보 ───── */
  VIEWS.company = function () {
    var c = D().company;
    main().append(head("기업정보 관리", "여기서 고친 내용은 회사소개·문의하기·푸터 등 국문·영문 홈페이지 전체에 함께 반영됩니다."),
      card("기본 정보", F.pair("기업명", c, "nameKo", c, "nameEn"), F.pair("대표이사", c, "ceoKo", c, "ceoEn"), F.pair("주요 사업", c, "businessKo", c, "businessEn"), F.pair("등록 표기", c, "registrationKo", c, "registrationEn"),
        F.text(c, "businessNo", "사업자등록번호(선택)", { hint: "현재 홈페이지에는 표시하지 않고 보관만 합니다." })),
      card("주소·연락처", el("div", { class: "pair" }, F.text(c, "postalCode", "우편번호"), el("span")), F.pair("주소", c, "addressKo", c, "addressEn"),
        el("div", { class: "pair" }, F.text(c, "tel", "대표전화 (국내 표기)"), F.text(c, "telIntl", "대표전화 (국제 표기, 예: +82-31-…)")), el("div", { class: "pair" }, F.text(c, "fax", "팩스 (국내 표기)"), F.text(c, "faxIntl", "팩스 (국제 표기)")), F.text(c, "email", "이메일", { type: "email" })),
      card("브랜드 슬로건", F.pair("슬로건", c, "sloganKo", c, "sloganEn", { multi: true }), F.pair("보조 슬로건", c, "subSloganKo", c, "subSloganEn")));
  };

  /* ───── 12. 메뉴 ───── */
  function knownPages() { return ["index.html", "about.html", "greeting.html", "philosophy.html", "certificates.html", "location.html", "applications.html", "resources.html", "contact.html"].concat(D().products.categories.filter(live).map(function (c) { return c.page; })); }
  VIEWS.menu = function () {
    var N = D().navigation, pages = knownPages();
    var dl = el("datalist", { id: "pages" }, pages.map(function (p) { return el("option", { value: p }); }));
    function row(arr, x, i, child) {
      var auto = x.categoryId, bad = !auto && x.href && pages.indexOf(x.href) < 0 && !/^https?:\/\//.test(x.href) && !/^products\//.test(x.href);
      var line = el("div", { class: "line" + (child ? " child" : "") }, auto ? el("span", { class: "muted", text: "제품 카테고리 '" + catName(x.categoryId) + "' (이름·주소는 카테고리 관리에서 변경)" }) : [F.text(x, "labelKo", "국문 메뉴명"), F.text(x, "labelEn", "영문 메뉴명"),
        F.wrap("연결 페이지", (function () { var inp = el("input", { list: "pages", value: x.href || "", placeholder: child ? "" : "비우면 첫 하위 메뉴로 이동" }); inp.addEventListener("input", function () { x.href = inp.value.trim(); C.changed(); }); inp.addEventListener("change", rerender); return inp; })())],
        F.check(x, "visible", "표시", { def: true }), orderBtns(arr, i), btn("삭제", function () { C.confirmBox("메뉴 삭제", "이 메뉴를 삭제할까요? (페이지 자체는 지워지지 않습니다)", "삭제", true).then(function (ok) { if (ok) { arr.splice(i, 1); C.changed(); rerender(); } }); }, "sm ghost"));
      var out = [line];
      if (bad) out.push(el("p", { class: "warn", text: "'" + x.href + "' 는 홈페이지에 없는 페이지입니다. 주소를 다시 확인해 주세요." }));
      return out;
    }
    var box = card(null, dl);
    N.items.forEach(function (it, i) {
      C.add(box, row(N.items, it, i));
      (it.children || []).forEach(function (ch, j) { C.add(box, row(it.children, ch, j, true)); });
      box.appendChild(btn("+ '" + (it.labelKo || it.id) + "' 아래 하위 메뉴 추가", function () { (it.children = it.children || []).push({ id: "nav-" + C.uid(), href: "", labelKo: "새 메뉴", labelEn: "New menu", visible: true }); C.changed(); rerender(); }, "sm ghost"));
    });
    main().append(head("메뉴 관리", "PC 상단 메뉴, 모바일 메뉴, 푸터 메뉴가 같은 내용을 함께 사용합니다.", btn("+ 상위 메뉴 추가", function () { N.items.push({ id: "nav-" + C.uid(), href: "", labelKo: "새 메뉴", labelEn: "New menu", visible: true }); C.changed(); rerender(); }, "primary")), box);
  };

  /* ───── 13. SEO ───── */
  VIEWS.seo = function () {
    var seo = D().seo.pages, KO = D().ko, EN = D().en;
    var pages = [["index.html", "home", "메인페이지"], ["about.html", "overview", "기업소개"], ["greeting.html", "greeting", "대표이사 인사말"], ["philosophy.html", "philosophy", "경영이념"], ["certificates.html", "certificates", "인증현황"],
      ["location.html", "location", "오시는 길"], ["applications.html", "applications", "설치사례"], ["resources.html", "resources", "자료실"], ["contact.html", "contact", "문의하기"]];
    var box = el("div");
    function extra(path, d) {
      var o = seo[path] || {};
      var touch = function () { seo[path] = o; Object.keys(o).forEach(function (k) { if (o[k] === "" || o[k] === false || o[k] == null) delete o[k]; }); if (!Object.keys(o).length) delete seo[path]; };
      var c = F.check(o, "noindex", "검색엔진에 노출하지 않음(noindex)", { after: touch });
      d.append(c, imageBox({ label: "공유 대표 이미지(Open Graph) — 비우면 기본 이미지 사용", get: function () { return o.ogImage ? { src: o.ogImage } : null; }, set: function (r) { o.ogImage = r ? r[0].src : ""; touch(); }, clear: true,
        dir: function () { return "assets/img/banners"; }, name: function () { return "og-" + C.slug(path); }, sizes: [{ max: 1200, q: 0.85 }] }));
      return { o: o, touch: touch };
    }
    pages.forEach(function (p) {
      var d = el("details", { class: "model" }, el("summary", null, el("b", { text: p[2] }), el("span", { text: p[0] }), seo[p[0]] && seo[p[0]].noindex ? badge("검색 제외", "off") : null));
      d.append(F.pair("브라우저 제목(Title) · 공유 제목", KO[p[1]], "title", EN[p[1]], "title"), F.pair("검색 결과 설명(Meta Description) · 공유 설명", KO[p[1]], "description", EN[p[1]], "description", { multi: true }));
      extra(p[0], d); box.appendChild(d);
    });
    D().products.categories.filter(live).forEach(function (c) {
      var d = el("details", { class: "model" }, el("summary", null, el("b", { text: "제품 목록 › " + c.nameKo }), el("span", { text: c.page })));
      d.append(F.pair("브라우저 제목(Title)", c, "seoTitleKo", c, "seoTitleEn"), F.pair("검색 결과 설명", c, "seoDescKo", c, "seoDescEn", { multi: true })); extra(c.page, d); box.appendChild(d);
    });
    D().products.groups.filter(live).forEach(function (g) {
      var path = "products/" + g.id + ".html";
      var d = el("details", { class: "model" }, el("summary", null, el("b", { text: "제품 상세 › " + g.nameKo }), el("span", { text: path })));
      d.addEventListener("toggle", function once() {
        d.removeEventListener("toggle", once);
        var x = extra(path, d), inp = function (k, label, multi) { var f = (multi ? F.area : F.text)(x.o, k, label, { hint: "비우면 제품명·모델명으로 자동 생성됩니다." }); f.addEventListener("input", x.touch); return f; };
        d.prepend(el("div", { class: "pair" }, inp("titleKo", "제목 (국문)"), inp("titleEn", "제목 (영문)")), el("div", { class: "pair" }, inp("descKo", "설명 (국문)", true), inp("descEn", "설명 (영문)", true)));
      });
      box.appendChild(d);
    });
    main().append(head("SEO 관리", "검색 결과와 SNS 공유에 쓰이는 제목·설명을 페이지별로 관리합니다. canonical, hreflang, sitemap 은 반영할 때 자동으로 다시 만들어집니다."), box);
  };

  /* ───── 14. 변경·배포 이력 ───── */
  VIEWS.history = function () {
    var list = card("변경 이력 — 홈페이지에 반영된 기록", el("p", { class: "muted", text: "불러오는 중…" }));
    var drafts = card("임시저장 기록 (아직 반영 전 포함)", el("p", { class: "muted", text: "불러오는 중…" }));
    main().append(head("변경 및 배포 이력", "언제 누가 무엇을 바꿨는지 확인하고, 필요하면 이전 내용으로 되돌립니다. 되돌린 내용도 미리보기와 홈페이지 반영을 거쳐야 적용됩니다."), list, drafts);
    var names = { company: "기업정보·메인 설정", products: "제품", installations: "설치사례", certificates: "인증서", ip: "지적재산권", downloads: "자료실", navigation: "메뉴", seo: "SEO", ko: "국문 문구", en: "영문 문구" };
    function fill(host, branch) {
      C.gh("GET", "commits?sha=" + branch + "&per_page=40").then(function (cs) {
        host.lastChild.remove();
        var ul = el("ul", { class: "log" });
        cs.filter(function (c) { return !/^\[build\]/.test(c.commit.message); }).forEach(function (c) {
          var li = el("li", null, el("time", { text: fmt(c.commit.author.date) }), el("span", { text: c.commit.message.split("\n")[0] }), el("small", { text: c.commit.author.name }));
          li.appendChild(btn("변경 내용·복구", async function () {
            var d = await C.gh("GET", "commits/" + c.sha), files = (d.files || []).filter(function (f) { return /^(data|assets)\//.test(f.filename); });
            var body = el("div", null, el("p", { class: "muted", text: "이 시점에 바뀐 파일 " + files.length + "개" }));
            var ul2 = el("ul", { class: "files" });
            files.forEach(function (f) {
              var key = Object.keys(C.FILES).filter(function (k) { return C.FILES[k] === f.filename; })[0];
              var row = el("li", null, el("span", { text: (key ? names[key] : f.filename) + " — " + ({ added: "추가", removed: "삭제", modified: "수정" }[f.status] || f.status) }));
              if (key) row.appendChild(btn("이 시점의 '" + names[key] + "' 전체로 되돌리기", async function () {
                var old = await C.readJson(f.filename, c.sha); if (!old) return C.toast("해당 시점에 이 파일이 없습니다.", "err");
                S.docs[key] = old; C.changed(); C.toast("'" + names[key] + "' 를 " + fmt(c.commit.author.date) + " 시점으로 되돌렸습니다. 확인 후 임시저장 → 미리보기 → 홈페이지 반영 순서로 진행해 주세요.");
              }, "sm"));
              if (key === "products") row.appendChild(btn("제품 하나만 복구…", async function () { restoreOne(await C.readJson(f.filename, c.sha)); }, "sm"));
              ul2.appendChild(row);
            });
            body.appendChild(ul2);
            C.modal(fmt(c.commit.author.date) + " · " + c.commit.message.split("\n")[0], body);
          }, "sm"));
          ul.appendChild(li);
        });
        host.appendChild(ul);
      }).catch(function (e) { host.lastChild.textContent = e.message; });
    }
    fill(list, "main"); fill(drafts, "cms-draft");
  };
  function restoreOne(old) {
    if (!old) return;
    var sel = el("select", null, old.groups.map(function (g) { return el("option", { value: g.id, text: g.nameKo + " (" + g.models.map(function (m) { return m.model; }).join(", ") + ")" }); }));
    C.modal("복구할 제품 선택", el("div", null, el("p", { text: "선택한 제품 페이지만 이 시점의 내용으로 되돌립니다. 다른 제품은 바뀌지 않습니다." }), sel), [{ label: "취소", value: false }, { label: "복구", value: true, kind: "primary" }]).then(function (ok) {
      if (!ok) return; var g = old.groups.filter(function (x) { return x.id === sel.value; })[0], arr = D().products.groups, i = arr.findIndex(function (x) { return x.id === g.id; });
      if (i > -1) arr[i] = g; else arr.push(g); C.changed(); C.toast("'" + g.nameKo + "' 를 복구했습니다. 임시저장 후 미리보기로 확인해 주세요."); rerender();
    });
  }

  /* ───── 15. 환경설정 ───── */
  VIEWS.settings = function () {
    var site = D().company.site;
    var api = el("input", { type: "url", value: C.API, placeholder: "https://…workers.dev" });
    main().append(head("환경설정"),
      card("홈페이지 설정", F.check(site, "showVerificationNotes", "카탈로그 표기 확인이 필요한 제품에 '표기 확인 중' 안내 표시", { def: true }), F.text(site, "siteUrl", "홈페이지 주소", { hint: "주소가 바뀐 경우에만 수정합니다. 끝에 / 를 붙입니다." })),
      card("관리자 서버", el("p", { class: "muted", text: "로그인 확인과 저장을 처리하는 서버 주소입니다. 보통 수정할 필요가 없습니다." }), F.wrap("서버 주소", api), btn("저장 후 새로고침", function () { C.setApi(api.value.trim()); }, "sm")),
      card("로그인 정보", el("p", { text: "로그인 계정: " + S.user + " · 연결된 저장소: " + (S.repo || "") + " · 세션 만료: " + (S.exp ? fmt(S.exp) : "") }), el("p", { class: "muted", text: "비밀번호 변경이나 관리자 추가는 서버 설정(ADMIN_USERS)에서 합니다. 비밀번호 해시는 " }, el("a", { href: "hash.html", target: "_blank", text: "해시 만들기 도구" }), "에서 만듭니다.")),
      card("도움말", el("p", null, "사용 방법은 ", el("a", { href: "../GREENONE_ADMIN_USER_GUIDE.md", target: "_blank", text: "관리자 사용자 매뉴얼" }), " 을 참고하세요."),
        el("ol", { class: "help" }, ["수정: 왼쪽 메뉴에서 고칠 항목을 열어 내용을 바꿉니다.", "임시저장: 위쪽 '임시저장'을 누르면 초안으로 보관됩니다. 홈페이지에는 아직 반영되지 않습니다.", "미리보기: '미리보기'로 실제 디자인에 적용된 모습을 확인합니다.", "홈페이지 반영: 확인이 끝나면 '홈페이지 반영'을 눌러 게시합니다. 1~3분 뒤 홈페이지에 나타납니다.", "복구: '변경 및 배포 이력'에서 이전 내용으로 되돌릴 수 있습니다."].map(function (t) { return el("li", { text: t }); }))));
  };

  /* ───── 임시저장 / 미리보기 / 반영 ───── */
  async function doSave() {
    if (!C.isDirty()) { C.toast("저장할 변경이 없습니다."); return true; }
    var dup = duplicates();
    var msg = C.dirtyKeys().map(function (k) { return ({ company: "기업정보·메인", products: "제품", installations: "설치사례", certificates: "인증서", ip: "지적재산권", downloads: "자료실", navigation: "메뉴", seo: "SEO", ko: "국문 문구", en: "영문 문구" })[k]; }).join(", ") || "이미지·파일";
    setBusy("임시저장 중…");
    try { await C.saveDraft(msg + " 수정"); C.toast("임시저장했습니다. 아직 홈페이지에는 반영되지 않았습니다." + (dup.length ? " (중복 확인 필요: " + dup[0] + ")" : "")); return true; }
    catch (e) { C.toast(e.message, "err"); return false; }
    finally { setBusy(""); }
  }
  async function openPreview() {
    if (C.isDirty() && !(await doSave())) return;
    var state = el("p", { class: "muted", text: "미리보기를 준비하는 중입니다… (보통 1분 안팎)" });
    var frame = el("iframe", { class: "pv-frame", title: "미리보기" }), lang = "ko", w = "100%", page = "index.html";
    var set = function () { frame.style.width = w; frame.src = C.API + "/preview/" + S.token + "/" + lang + "/" + page; };
    var pagesSel = el("select", null, [["index.html", "메인"], ["about.html", "기업소개"], ["greeting.html", "인사말"], ["philosophy.html", "경영이념"], ["certificates.html", "인증현황"], ["applications.html", "설치사례"], ["resources.html", "자료실"], ["contact.html", "문의하기"]]
      .concat(D().products.categories.filter(live).map(function (c) { return [c.page, c.nameKo]; })).concat(D().products.groups.filter(isOn).map(function (g) { return ["products/" + g.id + ".html", "제품 › " + g.nameKo]; })).map(function (o) { return el("option", { value: o[0], text: o[1] }); }));
    if (current === "products" && ctx.group) pagesSel.value = page = "products/" + ctx.group + ".html";
    pagesSel.addEventListener("change", function () { page = pagesSel.value; set(); });
    var bar = el("div", { class: "pv-bar" }, pagesSel, btn("국문", function () { lang = "ko"; set(); }, "sm"), btn("영문", function () { lang = "en"; set(); }, "sm"), btn("PC", function () { w = "100%"; set(); }, "sm"), btn("태블릿", function () { w = "768px"; set(); }, "sm"), btn("모바일", function () { w = "390px"; set(); }, "sm"));
    var closed = false;
    var p = C.modal("미리보기 — 아직 홈페이지에 반영되지 않은 초안입니다", el("div", { class: "pv" }, state, bar, el("div", { class: "pv-wrap" }, frame)), [{ label: "닫기", value: null }, { label: "홈페이지 반영…", value: "pub", kind: "primary" }]);
    document.querySelector(".modal-box").classList.add("wide");
    p.then(function (v) { closed = true; if (v === "pub") openPublish(); });
    for (var i = 0; i < 90 && !closed; i++) {
      try {
        var st = await C.previewState();
        if (st.ready) { state.textContent = "미리보기 준비 완료. 저장된 초안 기준입니다."; set(); return; }
        if (st.run && st.run.conclusion === "failure") { state.textContent = "미리보기 생성에 실패했습니다. 입력한 내용에 문제가 있을 수 있습니다. " + (st.run.html_url || ""); state.className = "warn"; return; }
      } catch (e) { state.textContent = e.message; }
      await new Promise(function (r) { setTimeout(r, 2500); });
    }
    if (!closed) state.textContent = "미리보기 준비가 오래 걸리고 있습니다. 잠시 후 다시 시도해 주세요.";
  }
  function diffSummary(live_, draft) {
    var out = [], ids = function (a) { var m = {}; (a || []).forEach(function (x) { m[x.id] = x; }); return m; };
    var onModels = function (doc) { var m = {}; (doc.groups || []).forEach(function (g) { g.models.forEach(function (x) { if (isOn(g) && isOn(x)) m[x.id] = { g: g, m: x }; }); }); return m; };
    var a = onModels(live_.products || {}), b = onModels(draft.products), added = [], removed = [], changedM = [], imgs = [];
    Object.keys(b).forEach(function (k) { if (!a[k]) added.push(b[k].m.model); else { if (JSON.stringify(a[k].m) !== JSON.stringify(b[k].m)) changedM.push(b[k].m.model); if (JSON.stringify(a[k].m.images) !== JSON.stringify(b[k].m.images)) imgs.push(b[k].m.model); } });
    Object.keys(a).forEach(function (k) { if (!b[k]) removed.push(a[k].m.model); });
    if (added.length) out.push(["추가(공개)되는 제품", added]); if (removed.length) out.push(["삭제·비공개되는 제품", removed]); if (changedM.length) out.push(["내용이 바뀌는 제품", changedM]); if (imgs.length) out.push(["이미지가 바뀌는 제품", imgs]);
    var leaves = function (o, p, acc) { if (o && typeof o === "object") Object.keys(o).forEach(function (k) { leaves(o[k], p + "/" + k, acc); }); else acc[p] = o; return acc; };
    ["ko", "en"].forEach(function (L) { var x = leaves(live_[L] || {}, "", {}), y = leaves(draft[L], "", {}), ch = Object.keys(y).filter(function (k) { return x[k] !== y[k]; }).concat(Object.keys(x).filter(function (k) { return !(k in y); }));
      if (ch.length) out.push([(L === "ko" ? "국문" : "영문") + " 카피 변경 " + ch.length + "곳", ch.slice(0, 12).map(function (k) { return (PAGES.filter(function (p) { return p[0] === k.split("/")[1]; })[0] || ["", k.split("/")[1]])[1]; }).filter(function (v, i, s) { return s.indexOf(v) === i; })]); });
    [["certificates", "인증서"], ["ip", "지적재산권"], ["installations", "설치사례"], ["downloads", "자료실"]].forEach(function (p) {
      var x = ids((live_[p[0]] || {}).items), y = ids(draft[p[0]].items), n = Object.keys(y).filter(function (k) { return JSON.stringify(x[k]) !== JSON.stringify(y[k]); }).length + Object.keys(x).filter(function (k) { return !y[k]; }).length;
      if (n) out.push([p[1] + " 변경", [n + "건"]]);
    });
    [["company", "기업정보·메인페이지 설정"], ["navigation", "메뉴"], ["seo", "SEO"]].forEach(function (p) { if (JSON.stringify(live_[p[0]]) !== JSON.stringify(draft[p[0]])) out.push([p[1] + " 변경", []]); });
    return out;
  }
  async function openPublish() {
    if (C.isDirty() && !(await doSave())) return;
    setBusy("변경 내용을 확인하는 중…");
    var files, liveDocs = {};
    try {
      files = await C.pendingFiles();
      await Promise.all(Object.keys(C.FILES).map(async function (k) { liveDocs[k] = await C.readJson(C.FILES[k], "main"); }));
    } catch (e) { setBusy(""); return C.toast(e.message, "err"); }
    setBusy("");
    if (!files.length) return C.toast("홈페이지에 반영할 변경이 없습니다.");
    var sum = diffSummary(liveDocs, S.docs), body = el("div", null, el("p", { text: "아래 내용이 실제 홈페이지(국문·영문)에 게시됩니다. 미리보기로 확인하셨나요?" }));
    body.appendChild(el("ul", { class: "files" }, sum.map(function (s) { return el("li", null, el("b", { text: s[0] }), s[1].length ? el("span", { text: " — " + s[1].slice(0, 15).join(", ") + (s[1].length > 15 ? " 외 " + (s[1].length - 15) + "건" : "") }) : null); })));
    var imgsN = files.filter(function (f) { return /^assets\//.test(f.filename); }).length;
    body.appendChild(el("p", { class: "muted", text: "변경 파일 " + files.length + "개 (이미지·문서 " + imgsN + "개 포함)" }));
    var ok = await C.modal("홈페이지 반영 확인", body, [{ label: "취소", value: false }, { label: "미리보기", value: "pv" }, { label: "홈페이지에 반영", value: true, kind: "primary" }]);
    if (ok === "pv") return openPreview();
    if (!ok) return;
    var steps = ["배포 요청", "사이트 생성 중", "홈페이지 게시 중", "배포 성공"], st = el("ol", { class: "steps" }, steps.map(function (s) { return el("li", { text: s }); })), note = el("p", { class: "muted", text: "" });
    var mark = function (n, fail) { [].forEach.call(st.children, function (li, i) { li.className = i < n ? "done" : i === n ? (fail ? "fail" : "now") : ""; }); };
    var closed = false; C.modal("홈페이지 반영 상태", el("div", null, st, note), [{ label: "닫기", value: null }]).then(function () { closed = true; });
    mark(0);
    try {
      var sha = await C.publish();
      if (!sha) { mark(4); note.textContent = "이미 모든 내용이 반영되어 있습니다."; return; }
      mark(1);
      for (var i = 0; i < 160 && !closed; i++) {
        var d = await C.deployState(sha);
        if (d.run && d.run.conclusion && d.run.conclusion !== "success") { mark(1, true); note.className = "warn"; note.textContent = "배포 실패: 사이트 생성 단계에서 오류가 났습니다. 홈페이지는 이전 상태 그대로입니다. 최근에 고친 내용을 확인하거나 '변경 및 배포 이력'에서 되돌린 뒤 다시 반영해 주세요. " + (d.run.html_url || ""); return; }
        if (d.run && d.run.status === "completed") {
          mark(2);
          if (!d.pages) { mark(4); note.textContent = "사이트 생성이 끝났습니다. 1~2분 뒤 홈페이지에서 확인해 주세요."; return; }
          if (d.pages.status === "errored") { mark(2, true); note.className = "warn"; note.textContent = "배포 실패: 홈페이지 게시 단계에서 오류가 났습니다. 잠시 후 '홈페이지 반영'을 다시 눌러 주세요."; return; }
          if (d.pages.status === "built" && d.pages.commit === d.mainSha) { mark(4); note.textContent = "배포 성공. 홈페이지에 반영되었습니다(브라우저에 이전 화면이 남아 있으면 새로고침)."; C.toast("홈페이지에 반영되었습니다."); return; }
        }
        await new Promise(function (r) { setTimeout(r, 3000); });
      }
      if (!closed) note.textContent = "배포가 오래 걸리고 있습니다. '변경 및 배포 이력'에서 나중에 다시 확인해 주세요.";
    } catch (e) { mark(0, true); note.className = "warn"; note.textContent = "배포 요청 실패: " + e.message; }
  }
  function setBusy(t) { var b = document.getElementById("busy"); b.textContent = t; b.hidden = !t; }

  /* ───── 화면 틀 ───── */
  var MENU = [["dashboard", "대시보드"], ["home", "메인페이지 관리"], ["copy", "전체 페이지 카피 관리"], ["about", "회사소개 관리"], ["products", "제품관리"], ["categories", "제품 카테고리 관리"], ["installations", "설치사례 관리"],
    ["certificates", "인증서 관리"], ["ip", "지적재산권 관리"], ["downloads", "자료실 관리"], ["company", "기업정보 관리"], ["menu", "메뉴 관리"], ["seo", "SEO 관리"], ["history", "변경 및 배포 이력"], ["settings", "환경설정"]];
  function render() {
    var v = main(); v.textContent = "";
    document.querySelectorAll("#side button").forEach(function (b) { b.classList.toggle("on", b.dataset.v === current || (current === "scenes" && b.dataset.v === "installations")); });
    try { (VIEWS[current] || VIEWS.dashboard)(); } catch (e) { console.error(e); v.appendChild(el("p", { class: "warn", text: "화면을 표시하는 중 오류가 발생했습니다: " + e.message })); }
  }
  function status() {
    var s = document.getElementById("state"), dirty = C.isDirty();
    s.textContent = dirty ? "수정 중 — 임시저장하지 않은 변경이 있습니다" : "임시저장 완료";
    s.className = "state " + (dirty ? "dirty" : "ok");
  }
  async function start() {
    document.getElementById("login").hidden = true; document.getElementById("app").hidden = false;
    setBusy("내용을 불러오는 중…");
    try { await C.loadAll(); } catch (e) { setBusy(""); if (S.token) C.toast(e.message, "err"); return; }
    setBusy("");
    document.getElementById("who").textContent = S.user;
    var side = document.getElementById("side"); side.textContent = "";
    MENU.forEach(function (m, i) { side.appendChild(el("button", { type: "button", "data-v": m[0], text: (i + 1) + ". " + m[1], onclick: function () { go(m[0]); } })); });
    render(); status();
  }
  S.listeners.push(status);
  window.CMS_onLogout = function (expired) { document.getElementById("app").hidden = true; document.getElementById("login").hidden = false; document.getElementById("login-msg").textContent = expired ? "로그인 시간이 지나 자동으로 로그아웃되었습니다." : ""; };
  window.addEventListener("beforeunload", function (e) { if (S.token && C.isDirty()) { e.preventDefault(); e.returnValue = ""; } });
  document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("login-form").addEventListener("submit", async function (e) {
      e.preventDefault(); var f = e.target, msg = document.getElementById("login-msg"); msg.textContent = "확인 중…";
      try { await C.login(f.id.value.trim(), f.pw.value); f.pw.value = ""; msg.textContent = ""; start(); } catch (err) { msg.textContent = err.message; }
    });
    document.getElementById("b-save").addEventListener("click", doSave);
    document.getElementById("b-preview").addEventListener("click", openPreview);
    document.getElementById("b-publish").addEventListener("click", openPublish);
    document.getElementById("b-reload").addEventListener("click", function () { (C.isDirty() ? C.confirmBox("새로 불러오기", "임시저장하지 않은 수정 내용은 사라집니다. 계속할까요?", "새로 불러오기", true) : Promise.resolve(true)).then(function (ok) { if (ok) start(); }); });
    document.getElementById("b-logout").addEventListener("click", function () { (C.isDirty() ? C.confirmBox("로그아웃", "임시저장하지 않은 수정 내용은 사라집니다. 로그아웃할까요?", "로그아웃", true) : Promise.resolve(true)).then(function (ok) { if (ok) C.logout(false); }); });
    if (!C.API) document.getElementById("login-msg").textContent = "관리자 서버 주소가 아직 설정되지 않았습니다. 설치 안내(GREENONE_ADMIN_DEVELOPMENT_REPORT.md)를 확인해 주세요.";
    if (S.token) start();
  });
  window.CMS_go = go; window.CMS_test = { doSave: doSave, openPublish: openPublish, openPreview: openPreview, diffSummary: diffSummary };
})();
