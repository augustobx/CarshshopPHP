/*! Dólar realtime (polling) — respeta BASE_URL del sistema */
(function(){
  'use strict';
  var timers = { poll: null };

  function getBASE(){
    var b = (typeof window!=='undefined' && window.BASE_URL) ? window.BASE_URL : '/';
    return (''+b).replace(/\/?$/, '/');
  }

  function fetchDolar(){
    var url = getBASE() + 'config/dolar_value.php';
    return fetch(url, {cache:'no-store'})
      .then(function(r){ return r.json(); })
      .then(function(j){ return (j && typeof j.value !== 'undefined') ? Number(j.value) : NaN; })
      .catch(function(){ return NaN; });
  }

  function setDolar(v){
    if (!isFinite(v) || v<=0) return;
    if (window.COTIZACION_DOLAR !== v){
      window.COTIZACION_DOLAR = v;

      // Evento para listeners opcionales
      try { window.dispatchEvent(new CustomEvent('cotizacion:update', { detail: { value: v }})); } catch(_){}

      // Actualizar chip "Blue" del topbar si existe (no rompe si no está)
      try{
        var chips = document.querySelectorAll('.tb-quotes .tb-chip');
        chips.forEach(function(ch){
          var k = ch.querySelector('.k'); var vEl = ch.querySelector('.v');
          if (k && vEl && /blue/i.test(k.textContent||'')) {
            vEl.textContent = '$ ' + Number(v).toLocaleString('es-AR',{minimumFractionDigits:2, maximumFractionDigits:2});
          }
        });
      }catch(_){}

      // Disparar 'input' en campos comunes para forzar recálculo sin tocar el resto del código
      var sel = [
        'input[name*="ars" i]','input[name*="usd" i]',
        '#monto_ars', '#monto_gasto_ars', '#monto_usd', '#monto_gasto_usd',
        'input[data-money="ars"]','input[data-money="usd"]'
      ];
      try {
        var evt;
        try { evt = new Event('input', {bubbles:true}); }
        catch(e){ evt = document.createEvent('Event'); evt.initEvent('input', true, true); }
        document.querySelectorAll(sel.join(',')).forEach(function(el){ el.dispatchEvent(evt); });
      } catch(_){}
    }
  }

  function tick(){ fetchDolar().then(setDolar); }

  // Primer tick al cargar y luego cada 30s
  tick();
  timers.poll = setInterval(tick, 30000);
})();
