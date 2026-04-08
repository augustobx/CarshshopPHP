/*! dolar-hourly: update cada 1h + botón manual, sin loopback de servidor */
;(function(){
  'use strict';
  var ONE_HOUR = 60*60*1000, timer = null;
  function base(){ var b=(window.BASE_URL||'/'); return (''+b).replace(/\/?$/, '/'); }
  function fmt(n){ try{return Number(n).toLocaleString('es-AR',{minimumFractionDigits:2,maximumFractionDigits:2})}catch(_){return (Math.round(n*100)/100).toFixed(2)} }

  function fetchPrefs(){
    return fetch(base()+'config/dolar_value.php',{cache:'no-store',credentials:'same-origin'})
      .then(function(r){return r.json()})
      .then(function(j){ return {source:(j&&j.source)||'blue', field:(j&&j.field)||'venta'}; });
  }
  function fetchFeed(){
    return fetch(base()+'api/dolares_proxy.php?t='+Date.now(),{cache:'no-store',credentials:'same-origin'})
      .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); });
  }
  function pickValue(rows, source, field){
    if(!Array.isArray(rows)) return NaN;
    source=(source||'blue').toLowerCase(); field=(field||'venta').toLowerCase();
    var row = rows.find(function(r){ return r && String(r.casa).toLowerCase()===source; });
    var v = row ? Number(row[field]) : NaN;
    return (isFinite(v)&&v>0)?v:NaN;
  }
  function saveValue(source, field, value){
    var body = 'source='+encodeURIComponent(source)+'&field='+encodeURIComponent(field)+'&value='+encodeURIComponent(value);
    return fetch(base()+'api/sync_dolar.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:body,cache:'no-store',credentials:'same-origin'})
      .then(function(r){return r.json()});
  }
  function applyUI(value){
    if(!isFinite(value)||value<=0) return;
    if(window.COTIZACION_DOLAR!==value){
      window.COTIZACION_DOLAR = value;
      try{ window.dispatchEvent(new CustomEvent('cotizacion:update',{detail:{value:value}})); }catch(_){}
      // actualizar chip "Blue" si existe
      try{
        document.querySelectorAll('.tb-quotes .tb-chip').forEach(function(ch){
          var k=ch.querySelector('.k'), vEl=ch.querySelector('.v');
          if(k&&vEl&&/blue/i.test(k.textContent||'')) vEl.textContent='$ '+fmt(value);
        });
      }catch(_){}
      // forzar recálculo de formularios
      try{
        var ev; try{ ev=new Event('input',{bubbles:true}); }catch(e){ ev=document.createEvent('Event'); ev.initEvent('input',true,true); }
        document.querySelectorAll('input[name*="ars" i],input[name*="usd" i],#monto_ars,#monto_gasto_ars,#monto_usd,#monto_gasto_usd,input[data-money="ars"],input[data-money="usd"]').forEach(function(el){ el.dispatchEvent(ev); });
      }catch(_){}
    }
  }
  function cycle(){
    return fetchPrefs()
      .then(function(prefs){ return Promise.all([Promise.resolve(prefs), fetchFeed()]); })
      .then(function(res){
        var prefs = res[0], rows = res[1];
        var v = pickValue(rows, prefs.source, prefs.field);
        if(!isFinite(v)||v<=0) throw new Error('Feed sin valor válido para '+prefs.source+' '+prefs.field);
        return saveValue(prefs.source, prefs.field, v).then(function(){ return {prefs:prefs, value:v}; });
      })
      .then(function(x){ applyUI(x.value); return x; })
      .catch(function(e){ console && console.warn && console.warn('[dolar-hourly]', e); });
  }

  // Botón manual si existe
  document.addEventListener('DOMContentLoaded', function(){
    var btn = document.getElementById('btn-actualizar-ahora');
    if(btn){
      btn.addEventListener('click', function(){
        btn.disabled = true;
        cycle().then(function(x){
          if(x && x.value) alert('Actualizado: '+fmt(x.value)+' ('+x.prefs.source+' '+x.prefs.field+')');
        }).finally(function(){ btn.disabled = false; });
      });
    }
  });

  // Primera ejecución + cada 1 hora
  cycle();
  timer = setInterval(cycle, ONE_HOUR);
})();
