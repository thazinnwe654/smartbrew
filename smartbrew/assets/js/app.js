(function () {
  var form = document.getElementById("custom-form");
  var price = document.getElementById("live-price");
  var rules = window.SB_PRICE || null;
  function mmk(n) {
    return Math.max(0, Math.round(n)).toLocaleString("en-US") + " MMK";
  }
  function refresh() {
    if (!form || !price || !rules) return;
    var total = Number(price.dataset.base || 0);
    if (form.dataset.allowSize === "1") {
      var size = form.querySelector('input[name="size"]:checked');
      total += size ? Number(rules.size[size.value] || 0) : 0;
    }
    if (form.dataset.allowMilk === "1") {
      var milk = form.querySelector('input[name="milk"]:checked');
      total += milk ? Number(rules.milk[milk.value] || 0) : 0;
    }
    if (form.dataset.allowShot === "1" && form.querySelector('input[name="shot"]:checked')) total += Number(rules.shot);
    if (form.dataset.allowSyrup === "1") {
      var syrup = form.querySelector('select[name="syrup"]');
      if (syrup && syrup.value !== "none") total += Number(rules.syrup);
    }
    if (form.dataset.allowWhip === "1" && form.querySelector('input[name="whip"]:checked')) total += Number(rules.whip);
    var qty = Number((form.querySelector('input[name="qty"]') || {}).value || 1);
    price.textContent = mmk(total * qty);
  }
  if (form) {
    form.addEventListener("change", refresh);
    form.addEventListener("input", refresh);
    refresh();
  }
  document.querySelectorAll("form[data-once]").forEach(function (node) {
    node.addEventListener("submit", function () {
      var button = node.querySelector('button[type="submit"]');
      if (button) {
        button.disabled = true;
        button.textContent = "Working…";
      }
    });
  });
  if (window.Html5QrcodeScanner && document.getElementById("qr-reader")) {
    var scanner = new Html5QrcodeScanner("qr-reader", { fps: 8, qrbox: 220 }, false);
    scanner.render(function (text) {
      var input = document.getElementById("token");
      var scanForm = document.getElementById("scan-form");
      if (input && scanForm) {
        input.value = text;
        scanner.clear().finally(function () { scanForm.submit(); });
      }
    });
  }
  if (window.QRCode) {
    document.querySelectorAll("[data-qr]").forEach(function (node) {
      new QRCode(node, { text: node.getAttribute("data-qr"), width: 180, height: 180 });
    });
  }
})();
