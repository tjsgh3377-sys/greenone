/* GreenOne ADMIN — 공통 스크립트 (라이브러리 없음)
   1. 삭제 확인  2. 이미지 미리보기  3. 반복 입력 행 추가·삭제·순서 이동 */
(function () {
  "use strict";
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* 1. form[data-confirm] 제출 전 확인 */
  document.addEventListener("submit", function (e) {
    var f = e.target;
    if (f.dataset && f.dataset.confirm && !window.confirm(f.dataset.confirm)) e.preventDefault();
  });

  /* 2. input[type=file][data-preview] 선택 시 미리보기 */
  document.addEventListener("change", function (e) {
    var input = e.target;
    if (!input.matches || !input.matches("input[type=file][data-preview]") || !input.files || !input.files[0]) return;
    var box = input.closest(".img-field");
    var prev = box ? box.querySelector(".img-prev") : null;
    if (!prev || !/^image\//.test(input.files[0].type)) return;
    var img = document.createElement("img");
    img.alt = "";
    img.src = URL.createObjectURL(input.files[0]);
    prev.innerHTML = "";
    prev.appendChild(img);
  });

  /* 3. 반복 입력: [data-repeater] 안의 <template> 을 복제. 행 이름의 __i__ 는 고유 번호로 바뀐다. */
  var seq = Date.now();
  document.addEventListener("click", function (e) {
    var t = e.target.closest ? e.target.closest("[data-rep-add],[data-rep-del],[data-rep-up],[data-rep-down]") : null;
    if (!t) return;
    e.preventDefault();
    var rep = t.closest("[data-repeater]");
    var list = rep ? rep.querySelector(".rep-list") : null;
    if (t.hasAttribute("data-rep-add")) {
      var tpl = rep.querySelector("template");
      var html = tpl.innerHTML.replace(/__i__/g, "n" + (seq++));
      var wrap = document.createElement("div");
      wrap.innerHTML = html.trim();
      var row = wrap.firstElementChild;
      list.appendChild(row);
      var first = row.querySelector("input, select, textarea");
      if (first) first.focus();
      return;
    }
    var r = t.closest(".rep-row");
    if (!r) return;
    if (t.hasAttribute("data-rep-del")) r.remove();
    else if (t.hasAttribute("data-rep-up") && r.previousElementSibling) r.parentNode.insertBefore(r, r.previousElementSibling);
    else if (t.hasAttribute("data-rep-down") && r.nextElementSibling) r.parentNode.insertBefore(r.nextElementSibling, r);
  });
})();
