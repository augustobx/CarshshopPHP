/*
 * ARS Live Recalc
 * Recalcula y muestra los precios en ARS en tiempo real
 * basándose en la cotización del dólar actual
 */
(function () {
  'use strict';

  // Obtener cotización actual
  function getCotizacion() {
    if (typeof window.COTIZACION_DOLAR === 'number' && window.COTIZACION_DOLAR > 0) {
      return window.COTIZACION_DOLAR;
    }
    return 0;
  }

  // Parsear número flexible (tanto formato AR como US)
  function parsePrice(str) {
    if (!str) return 0;
    var s = String(str).trim();
    // Remover símbolos de moneda y espacios
    s = s.replace(/[U$S\s]/gi, '');

    // Detectar formato
    var lastComma = s.lastIndexOf(',');
    var lastDot = s.lastIndexOf('.');

    if (lastComma > lastDot) {
      // Formato AR: 1.234,56
      s = s.replace(/\./g, '').replace(',', '.');
    } else {
      // Formato US: 1,234.56
      s = s.replace(/,/g, '');
    }

    var n = parseFloat(s);
    return isFinite(n) ? n : 0;
  }

  // Formatear  ARS
  function formatARS(n) {
    try {
      return new Intl.NumberFormat('es-AR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      }).format(Number(n || 0));
    } catch (e) {
      return String(n);
    }
  }

  // Recalcular todos los precios ARS
  function recalcAll() {
    var cotiz = getCotizacion();
    if (cotiz <= 0) return;

    // Buscar elementos que muestran precios USD
    var elements = document.querySelectorAll('[data-price-usd], .price-usd, .precio-usd');

    elements.forEach(function (el) {
      var usdStr = el.getAttribute('data-price-usd') || el.textContent || '';
      var usd = parsePrice(usdStr);

      if (usd > 0) {
        var ars = usd * cotiz;

        // Buscar o crear elemento ARS asociado
        var arsId = el.getAttribute('data-ars-target');
        var arsEl = arsId ? document.getElementById(arsId) : el.nextElementSibling;

        if (arsEl && (arsEl.classList.contains('price-ars') || arsEl.hasAttribute('data-price-ars'))) {
          arsEl.textContent = '$ ' + formatARS(ars);
        }
      }
    });
  }

  // Ejecutar al cargar
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', recalcAll);
  } else {
    recalcAll();
  }

  // Recalcular ante cambios de cotización
  try {
    window.addEventListener('cotizacion:update', function (ev) {
      recalcAll();
    });
  } catch (_) { }

})();
