/*!
 * Autoconversión ARS ↔ USD (cierre de tareas)
 * - Si escribís ARS -> completa USD = ARS / DÓLAR
 * - Si escribís USD -> completa ARS = USD * DÓLAR
 * - Usa window.COTIZACION_DOLAR (inyectada desde PHP); si falta, la busca en la página.
 * - Tolerante a nombres distintos: detecta por name/id/placeholder/labels.
 * - Funciona en formularios dinámicos (modales) y también al enviar (rellena el que falte).
 */
(function () {
  'use strict';
  var DEBUG = false; // poné true para ver logs en consola

  // ---------- Utilidades ----------
  function log(){ if(!DEBUG) return; try{ console.log.apply(console, arguments); }catch(_){ } }

  function getDolar() {
    if (typeof window.COTIZACION_DOLAR === 'number' && isFinite(window.COTIZACION_DOLAR) && window.COTIZACION_DOLAR > 0) {
      return window.COTIZACION_DOLAR;
    }
    var el = document.querySelector(
      'input[name="cotizacion_dolar_venta"], input[name="cotizacion_dolar"],' +
      '#cotizacion_dolar, [data-dolar], [data-cotizacion]'
    );
    var raw = el ? (el.value || el.getAttribute('data-dolar') || el.getAttribute('data-cotizacion') || el.textContent || '').trim() : '';
    raw = raw.replace(/\./g, '').replace(',', '.'); // "1.234,56" -> "1234.56"
    var v = parseFloat(raw);
    return (isFinite(v) && v > 0) ? v : null;
  }

  function toNumberOrEmpty(v) {
    var s = String(v || '').trim().replace(/\./g, '').replace(',', '.');
    var n = parseFloat(s);
    return isFinite(n) ? n : '';
  }

  // ---------- Detección de pares ARS↔USD ----------
  // Selectores “obvios”
  var ARS_SELECTORS = [
    'input[name="monto_ars"]',
    'input[name="monto_gasto_ars"]',
    'input[name*="ars" i]',
    '#monto_ars', '#monto_gasto_ars',
    'input[data-money="ars"]'
  ];
  var USD_SELECTORS = [
    'input[name="monto_usd"]',
    'input[name="monto_gasto_usd"]',
    'input[name*="usd" i]',
    '#monto_usd', '#monto_gasto_usd',
    'input[data-money="usd"]'
  ];

  // Contenedor lógico donde buscamos la “pareja”
  function nearestContainer(el){
    return el.closest('form, fieldset, .modal, .card, .box, .row, .container, .task-body, .gastos-form') || document;
  }

  function byPlaceholderOrLabel(container) {
    var inputs = container.querySelectorAll('input[type="number"], input[type="text"]');
    var arsEl = null, usdEl = null;

    inputs.forEach(function(inp){
      if (arsEl && usdEl) return;
      var ph = (inp.getAttribute('placeholder') || '').toUpperCase();
      var id = inp.id;
      var name = (inp.name || '').toUpperCase();

      // por placeholder / name / id
      if (!arsEl && (ph.includes('ARS') || name.includes('ARS') || (id && id.toUpperCase().includes('ARS')))) arsEl = inp;
      if (!usdEl && (ph.includes('USD') || name.includes('USD') || (id && id.toUpperCase().includes('USD')))) usdEl = inp;

      // por labels
      if (!arsEl && id) {
        var label = container.querySelector('label[for="'+id+'"]');
        if (label && label.textContent && label.textContent.toUpperCase().includes('ARS')) arsEl = inp;
      }
      if (!usdEl && id) {
        var label2 = container.querySelector('label[for="'+id+'"]');
        if (label2 && label2.textContent && label2.textContent.toUpperCase().includes('USD')) usdEl = inp;
      }
    });

    // fallback: si hay exactamente 2 inputs numéricos, asumimos [ARS, USD] por orden / placeholder
    if ((!arsEl || !usdEl) && inputs.length === 2) {
      var a = inputs[0], b = inputs[1];
      var aT = ((a.placeholder||a.name||a.id||'')+'').toUpperCase();
      var bT = ((b.placeholder||b.name||b.id||'')+'').toUpperCase();
      if (!arsEl && !usdEl) {
        if (aT.includes('USD') || bT.includes('ARS')) { usdEl = a; arsEl = b; }
        else { arsEl = a; usdEl = b; }
      }
    }
    return { arsEl: arsEl || null, usdEl: usdEl || null };
  }

  function findPair(startEl){
    var container = nearestContainer(startEl);
    // 1) directos por selector
var arsEl = container.querySelector(ARS_SELECTORS.join(','));
    var usdEl = container.querySelector(USD_SELECTORS.join(','));
    if (arsEl && usdEl) return { arsEl: arsEl, usdEl: usdEl };

    // 2) heurística por placeholder/label/ids
    var h = byPlaceholderOrLabel(container);
    return h;
  }

  // ---------- Conversión y autocompletado ----------
  function convertAndFill(changedEl) {
    var dolar = getDolar();
    if (!dolar) { log('Sin cotización válida'); return; }

    var pair = findPair(changedEl);
    if (!pair.arsEl || !pair.usdEl) { log('No se encontró pareja ARS/USD en el contenedor', nearestContainer(changedEl)); return; }

    if (changedEl === pair.arsEl) {
      var vArs = toNumberOrEmpty(pair.arsEl.value);
      pair.usdEl.value = (vArs === '') ? '' : (Number(vArs) / dolar).toFixed(2);
      log('ARS→USD', vArs, '->', pair.usdEl.value, 'dólar:', dolar);
    } else if (changedEl === pair.usdEl) {
      var vUsd = toNumberOrEmpty(pair.usdEl.value);
      pair.arsEl.value = (vUsd === '') ? '' : (Number(vUsd) * dolar).toFixed(2);
      log('USD→ARS', vUsd, '->', pair.arsEl.value, 'dólar:', dolar);
    }
  }

  function fillMissingOnSubmit(formEl) {
var dolar = getDolar();
    if (!dolar) return;

    var p = findPair(formEl);
    if (!p.arsEl && !p.usdEl) return;

var a = p.arsEl ? toNumberOrEmpty(p.arsEl.value) : '';
    var u = p.usdEl ? toNumberOrEmpty(p.usdEl.value) : '';

    if (a === '' && u === '') return;
    if (a === '' && u !== '' && p.arsEl) p.arsEl.value = (Number(u) * dolar).toFixed(2);
    if (u === '' && a !== '' && p.usdEl) p.usdEl.value = (Number(a) / dolar).toFixed(2);

    // Alias por compatibilidad (si el backend los espera)
    if (p.arsEl && !formEl.querySelector('input[name="monto_gasto_ars"]')) {
      var h1 = document.createElement('input'); h1.type = 'hidden'; h1.name = 'monto_gasto_ars'; h1.value = p.arsEl.value || '0';
      formEl.appendChild(h1);
    }
    if (p.usdEl && !formEl.querySelector('input[name="monto_gasto_usd"]')) {
      var h2 = document.createElement('input'); h2.type = 'hidden'; h2.name = 'monto_gasto_usd'; h2.value = p.usdEl.value || '0';
      formEl.appendChild(h2);
    }
  }

  // ---------- Listeners delegados (funciona con modales dinámicos) ----------
  document.addEventListener('input', function(e){
    var t = e.target;
    if (!t.matches('input, textarea')) return;
    // si el nombre o id sugiere ARS o USD, intentamos convertir
    var hint = ((t.name||t.id||'')+'').toLowerCase();
var ph   = ((t.getAttribute('placeholder')||'')+'').toLowerCase();
    if (hint.includes('ars') || hint.includes('usd') || ph.includes('ars') || ph.includes('usd')) {
      convertAndFill(t);
    }
  }, true);

  document.addEventListener('change', function(e){
var t = e.target;
    if (!t.matches('input, textarea')) return;
var hint = ((t.name||t.id||'')+'').toLowerCase();
var ph   = ((t.getAttribute('placeholder')||'')+'').toLowerCase();
    if (hint.includes('ars') || hint.includes('usd') || ph.includes('ars') || ph.includes('usd')) {
      convertAndFill(t);
    }
  }, true);

  // Completar faltante al enviar (si el cierre de tarea envía un form real)
  document.addEventListener('submit', function(e){
    var form = e.target;
    if (!form || !form.querySelector) return;
    // Sólo si existe algún input que sugiera montos ARS/USD
    var looksMoney = form.querySelector(ARS_SELECTORS.join(',')) || form.querySelector(USD_SELECTORS.join(','))
                   || form.querySelector('input[name*="ars" i], input[name*="usd" i]');
    if (looksMoney) fillMissingOnSubmit(form);
  }, true);

  // Si el UI crea el bloque al vuelo, un observer ayuda a autocompletar cuando aparezca con un solo valor
  var obs = new MutationObserver(function(){
    // Intentamos completar si ya hay un valor cargado en uno de los dos y el otro vacío
    document.querySelectorAll('form, .modal, .task-body, .gastos-form').forEach(function(c){
var p = byPlaceholderOrLabel(c);
      if (p.arsEl && p.usdEl) {
        var d = getDolar(); if (!d) return;
var a = toNumberOrEmpty(p.arsEl.value);
var u = toNumberOrEmpty(p.usdEl.value);
        if (a !== '' && (u === '' || u == null)) p.usdEl.value = (Number(a)/d).toFixed(2);
        if (u !== '' && (a === '' || a == null)) p.arsEl.value = (Number(u)*d).toFixed(2);
      }
    });
  });
  obs.observe(document.documentElement, { childList: true, subtree: true });

})();
