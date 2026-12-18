document.documentElement.className += " js";

try {
  var t = localStorage.getItem("mandat.tema");
  if (t === "terang" || t === "gelap") { document.documentElement.setAttribute("data-tema", t); }
  if (localStorage.getItem("mandat.kontras") === "1") { document.documentElement.className += " kontras"; }
} catch (e) { }
