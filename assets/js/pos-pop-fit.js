/* Pin every POS overlay to the visible screen, including Chrome Desktop site. */
(function () {
  "use strict";
  var root = document.documentElement;
  var ticking = false;

  function viewBox() {
    var v = window.visualViewport;
    if (v) {
      return { top: v.offsetTop, left: v.offsetLeft, w: v.width, h: v.height };
    }
    return { top: 0, left: 0, w: window.innerWidth, h: window.innerHeight };
  }

  function setVar(name, value) {
    root.style.setProperty(name, value);
  }

  function setViewVars() {
    var vp = viewBox();
    setVar("--ame-vv-top", Math.round(vp.top) + "px");
    setVar("--ame-vv-left", Math.round(vp.left) + "px");
    setVar("--ame-vv-width", Math.round(vp.w) + "px");
    setVar("--ame-vv-height", Math.round(vp.h) + "px");
  }

  function centerBox(widthCap, heightRatio, topVar, leftVar, widthVar, maxVar) {
    var vp = viewBox();
    var pad = 12;
    var width = Math.max(220, Math.min(widthCap, vp.w - pad * 2));
    var maxH = Math.max(160, Math.min(vp.h - pad * 2, Math.round(vp.h * heightRatio)));
    var left = vp.left + (vp.w - width) / 2;
    var top = vp.top + Math.max(pad, (vp.h - maxH) / 2);
    setVar(topVar, Math.round(top) + "px");
    setVar(leftVar, Math.round(left) + "px");
    setVar(widthVar, Math.round(width) + "px");
    setVar(maxVar, Math.round(maxH) + "px");
  }

  function fit() {
    ticking = false;
    setViewVars();
    centerBox(720, 0.72, "--ame-product-pop-top", "--ame-product-pop-left", "--ame-product-pop-width", "--ame-product-pop-max");
    centerBox(720, 0.72, "--ame-customer-pop-top", "--ame-customer-pop-left", "--ame-customer-pop-width", "--ame-customer-pop-max");
    centerBox(280, 0.5, "--ame-recent-top", "--ame-recent-left", "--ame-recent-w", "--ame-recent-max");
    centerBox(320, 0.45, "--ame-eng-top", "--ame-eng-left", "--ame-eng-w", "--ame-eng-max");
    centerBox(640, 0.86, "--ame-fold-top", "--ame-fold-left", "--ame-fold-width", "--ame-fold-max");
  }

  function schedule() {
    if (ticking) return;
    ticking = true;
    if (typeof requestAnimationFrame === "function") requestAnimationFrame(fit);
    else fit();
  }

  function watch(el) {
    if (!el || typeof MutationObserver !== "function") return;
    new MutationObserver(schedule).observe(el, {
      attributes: true,
      childList: true,
      subtree: true,
      attributeFilter: ["hidden", "class", "style"]
    });
  }

  function showNotice(message, withCancel) {
    return new Promise(function (resolve) {
      var old = document.getElementById("amePosAsk");
      if (old) old.remove();
      var rootEl = document.createElement("div");
      rootEl.id = "amePosAsk";
      rootEl.className = "ame-cash-ask";
      var card = document.createElement("div");
      card.className = "ame-cash-ask-card";
      card.setAttribute("role", "dialog");
      var body = document.createElement("p");
      body.className = "ame-cash-ask-bubble";
      body.textContent = String(message || "");
      var actions = document.createElement("div");
      actions.className = "ame-cash-ask-actions";
      var ok = document.createElement("button");
      ok.type = "button";
      ok.className = "ame-cash-ask-yes";
      ok.textContent = "ঠিক আছে";
      function close(value) {
        rootEl.remove();
        resolve(value);
      }
      ok.addEventListener("click", function () { close(true); });
      actions.appendChild(ok);
      if (withCancel) {
        var no = document.createElement("button");
        no.type = "button";
        no.className = "ame-cash-ask-no";
        no.textContent = "না";
        no.addEventListener("click", function () { close(false); });
        actions.appendChild(no);
      }
      card.appendChild(body);
      card.appendChild(actions);
      rootEl.appendChild(card);
      rootEl.addEventListener("click", function (e) {
        if (e.target === rootEl) close(!withCancel);
      });
      document.body.appendChild(rootEl);
      ok.focus();
    });
  }

  function patchNative() {
    if (window.__amePosAskPatched) return;
    window.__amePosAskPatched = true;
    window.alert = function (message) {
      showNotice(message, false);
    };
  }

  function boot() {
    if (!document.body || !document.body.classList.contains("ame-pos-terminal-page")) return;
    patchNative();
    fit();
    [
      "search-res",
      "posCustomerSearchList",
      "amePosRecentFlyout",
      "ameCustomItemBox",
      "amePosServiceBox"
    ].forEach(function (id) {
      watch(document.getElementById(id));
    });
    document.querySelectorAll(".ame-eng-search-res").forEach(watch);
    if (typeof MutationObserver === "function") {
      new MutationObserver(schedule).observe(document.body, { childList: true, subtree: true });
    }
    window.addEventListener("resize", schedule);
    window.addEventListener("orientationchange", schedule);
    window.addEventListener("scroll", schedule, true);
    if (window.visualViewport) {
      window.visualViewport.addEventListener("resize", schedule);
      window.visualViewport.addEventListener("scroll", schedule);
    }
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
  else boot();
})();
