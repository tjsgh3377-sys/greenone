/* 언어 선택 페이지(public/index.html): 브라우저 언어가 한국어면 /ko/, 아니면 /en/ 으로 이동 */
(function () {
  var l = (navigator.language || "ko").toLowerCase();
  location.replace(l.indexOf("ko") === 0 ? "ko/" : "en/");
})();
