/* assets/js/dolares_widget.js
   Widget de Cotizaciones — versión minimal:
   - Muestra sólo: "Dólar XXX: $ x.xxx,xx" (precio de VENTA)
   - Auto-refresh cada 60s
   - Respeta estilos del sistema (info-grid / info-item)
*/
(function () {
  "use strict";

  // Detectar base /crsp/ de forma robusta
  var BASE = (function () {
    if (typeof window !== "undefined") {
      if (window.BASE_URL) return ("" + window.BASE_URL).replace(/\/?$/, "/");
      var m = location.pathname.match(/^(.*?\/crsp\/)/i);
      if (m) return m[1];
    }
    return "/crsp/";
  })();

  function buildUrl(p) {
    if (!p) return BASE;
    if (/^https?:\/\//i.test(p)) return p;
    if (p[0] === "/") return p;
    return BASE + p.replace(/^\/+/, "");
  }

  function moneyArs(n) {
    try {
      return new Intl.NumberFormat("es-AR", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      }).format(Number(n || 0));
    } catch (e) {
      return String(n);
    }
  }

  var order = ["oficial", "blue", "bolsa", "contadoconliqui", "mayorista", "cripto", "tarjeta"];
  var nice = { oficial: "Oficial", blue: "Blue", bolsa: "Bolsa / MEP", contadoconliqui: "CCL", mayorista: "Mayorista", cripto: "Cripto", tarjeta: "Tarjeta" };

  function sortData(arr) {
    return arr.slice().sort(function (a, b) {
      var ia = order.indexOf(a.casa), ib = order.indexOf(b.casa);
      if (ia < 0) ia = 999; if (ib < 0) ib = 999;
      return ia - ib;
    });
  }

  function render(data) {
    var grid = document.getElementById("dolares-grid");
    if (!grid) return;
    grid.innerHTML = "";

    sortData(data).forEach(function (d) {
      var nombre = "Dólar " + (nice[d.casa] || d.nombre || d.casa);
      var venta = Number(d.venta || 0);

      var item = document.createElement("div");
      item.className = "mini-card";
      item.style.justifyContent = "center";
      item.innerHTML = '<strong style="color:var(--sidebar-accent); text-transform:uppercase;">' + nombre + '</strong><span style="font-size:1.25rem; font-weight:800; color:var(--color-text-dark);">$ ' + moneyArs(venta) + ' <small style="font-size:0.75rem; color:#64748b; font-weight:600;">ARS</small></span>';
      grid.appendChild(item);
    });
  }

  function showEmpty(msg) {
    var grid = document.getElementById("dolares-grid");
    if (grid) {
      grid.innerHTML = '<div class="info-item"><strong>Cotizaciones USD</strong><span class="text-muted">' + (msg || "Sin datos") + "</span></div>";
    }
  }

  function fetchData() {
    return fetch(buildUrl("api/dolares_proxy.php"), {
      cache: "no-store",
      credentials: "same-origin", // asegura sesión
    })
      .then(function (r) {
        var status = r.status;
        return r.text().then(function (txt) {
          try {
            var j = JSON.parse(txt);
            if (!j || j.status !== "success" || !Array.isArray(j.data)) {
              throw new Error("Payload inválido");
            }
            return j.data;
          } catch (e) {
            throw new Error("HTTP " + status);
          }
        });
      });
  }

  function init() {
    if (!document.getElementById("dolares-box")) return;
    fetchData().then(render).catch(function (err) {
      console.error("[Dólares] ", err);
      showEmpty("Sin datos");
    });
    // Auto-refresh cada 60s
    setInterval(function () {
      fetchData().then(render).catch(function (err) {
        console.error("[Dólares] refresh ", err);
      });
    }, 60000);
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
  else init();
})();
