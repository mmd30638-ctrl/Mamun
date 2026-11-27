/* POS top row: title removed; K/P/D price modes and customer-type radios moved into the top row. */
(function () {
  "use strict";
  var tries = 0, syncing = false;
  function sync(root) {
    root.querySelectorAll("label").forEach(function (l) {
      var i = l.querySelector("input");
      l.classList.toggle("is-on", !!(i && i.checked));
    });
  }
  function run() {
    var body = document.body;
    if (!body || !body.classList.contains("ame-pos-terminal-page")) return true;
    var nav = document.querySelector("#main-content > .ame-page-nav") || document.querySelector(".ame-page-nav");
    var box = document.getElementById("posToolbarCustomerRadios");
    var price = document.getElementById("posPriceModeBar");
    if (!box || !price) return false;
    var line = document.getElementById("amePosTypeLine");
    var vehicle = document.getElementById("posVehicleBox");
    var eng = document.getElementById("amePosEngBtn");
    if (vehicle && vehicle.parentNode !== box) box.appendChild(vehicle);
    if (eng && eng.parentNode !== box) box.appendChild(eng);
    if (line) {
      if (price.parentNode !== line) line.insertBefore(price, box);
      if (box.parentNode !== line) line.appendChild(box);
      [box, price].forEach(function (g) {
        g.addEventListener("change", function () { sync(g); });
        g.addEventListener("click", function () { setTimeout(function () { sync(g); }, 0); });
        sync(g);
      });
      setInterval(function () { sync(box); sync(price); }, 800);
      return true;
    }
    return true;
  }
  function moveQuick() {
    var hold = document.getElementById("hdrPosAdds");
    if (hold && hold.querySelector("#openQuickCustomer") && hold.querySelector("#amePosAddProductBtn")) return true;
    var group = document.querySelector(".master-header-fixed .hdr-btn-group");
    if (!group) return false;
    if (!hold) {
      hold = document.createElement("div");
      hold.id = "hdrPosAdds";
      hold.className = "hdr-pos-adds";
    }
    if (hold.parentNode !== group) group.appendChild(hold);
    var cust = document.getElementById("openQuickCustomer");
    var prod = document.getElementById("amePosAddProductBtn") || document.querySelector("#amePosTopTools button.ame-desk-tool-add");
    if (cust && cust.parentNode !== hold) hold.appendChild(cust);
    if (prod && prod.parentNode !== hold) hold.appendChild(prod);
    return !!(cust && prod);
  }
  function moveZikir() {
    var nav = document.querySelector("#main-content > .ame-page-nav") || document.querySelector(".ame-page-nav");
    if (nav && nav.querySelector(".ame-pos-nav-zikir")) return true;
    var zikir = document.querySelector(".ame-pos-top-zikir") || document.querySelector("#amePosTopStrip .ame-search-zikir");
    if (!nav || !zikir) return false;
    zikir.classList.add("ame-pos-nav-zikir");
    if (zikir.parentNode !== nav) {
      var home = nav.querySelector(".ame-page-nav__home");
      if (home) nav.insertBefore(zikir, home);
      else nav.appendChild(zikir);
    }
    return true;
  }
  function typeDrawer() {
    var line = document.getElementById("amePosTypeLine");
    var drawer = document.getElementById("amePosTypeDrawer");
    var toggle = document.getElementById("amePosTypeToggle");
    var nav = document.querySelector("#main-content > .ame-page-nav") || document.querySelector(".ame-page-nav");
    var arrow = toggle ? toggle.querySelector(".ame-pos-type-toggle-arrow") : null;
    if (!line || !toggle || !drawer) return false;
    if (nav && toggle.parentNode !== nav) {
      var zikir = nav.querySelector(".ame-pos-nav-zikir") || nav.querySelector(".ame-search-zikir");
      if (zikir) nav.insertBefore(toggle, zikir);
      else nav.appendChild(toggle);
    }
    if (toggle.getAttribute("data-ame-bound") === "1") return true;
    toggle.setAttribute("data-ame-bound", "1");
    function setOpen(open) {
      line.classList.toggle("is-shut", !open);
      drawer.classList.toggle("is-shut", !open);
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      if (arrow) arrow.textContent = open ? "▴" : "▾";
    }
    setOpen(false);
    toggle.addEventListener("click", function (e) {
      e.preventDefault();
      e.stopPropagation();
      setOpen(toggle.getAttribute("aria-expanded") !== "true");
    });
    document.addEventListener("pointerdown", function (e) {
      if (drawer.classList.contains("is-shut")) return;
      var t = e.target;
      if (!(t instanceof Node)) return;
      if (toggle.contains(t) || drawer.contains(t)) return;
      setOpen(false);
    }, true);
    return true;
  }
  function loop() {
    moveQuick();
    moveZikir();
    typeDrawer();
    if (run() || ++tries > 60) return;
    setTimeout(loop, 100);
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", loop);
  else loop();
  window.addEventListener("load", function () { moveQuick(); moveZikir(); typeDrawer(); run(); });
})();
