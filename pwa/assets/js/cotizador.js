// pwa/assets/js/cotizador.js
document.addEventListener('DOMContentLoaded', function() {
  const API_BASE = '../api/';
  let DOLAR_VENTA = 0;
  let TNA_DEFAULT = 0;

  /* ========== UTILIDADES ========== */
  function smartParseNumber(v){
    if (v==null) return 0;
    if (typeof v==='number') return isFinite(v)?v:0;
    const s=String(v).trim();
    const hasDot=s.includes('.'), hasComma=s.includes(',');
    if (hasDot && hasComma) return parseFloat(s.replace(/\./g,'').replace(',','.'))||0;
    if (!hasDot && hasComma) return parseFloat(s.replace(',','.'))||0;
    return parseFloat(s)||0;
  }
  function fmtUSD(n){ return 'U$S '+(Number(n)||0).toLocaleString('es-AR',{minimumFractionDigits:2,maximumFractionDigits:2}); }
  function fmtARS(n){ return '$ '+(Number(n)||0).toLocaleString('es-AR',{minimumFractionDigits:2,maximumFractionDigits:2}); }
  function todayISO(){
    const t=new Date(), y=t.getFullYear(), m=String(t.getMonth()+1).padStart(2,'0'), d=String(t.getDate()).padStart(2,'0');
    return `${y}-${m}-${d}`;
  }
  function addMonthsISO(iso, add){
    if(!iso) return '';
    const [y,m,d]=iso.split('-').map(n=>parseInt(n,10));
    const dt=new Date(y,m-1,d); const t=dt.getMonth()+add; const nd=new Date(dt); nd.setMonth(t);
    if (nd.getDate()!==d) nd.setDate(0);
    const yy=nd.getFullYear(), mm=String(nd.getMonth()+1).padStart(2,'0'), dd=String(nd.getDate()).padStart(2,'0');
    return `${yy}-${mm}-${dd}`;
  }

  /* ========== 🔄 SINCRONIZACIÓN ========== */
  async function fetchConfigUnified(){
    try{
      const r=await fetch(API_BASE+'config_public.php?t='+Date.now(),{cache:'no-store',credentials:'same-origin'});
      if (!r.ok) throw 0;
      const j=await r.json();
      if (j && j.ok){
        const dv=smartParseNumber(j.dolar_venta);
        const t =smartParseNumber(j.tna);
        if (dv>0) DOLAR_VENTA=dv;
        if (t>0)  TNA_DEFAULT=t;
        // pintar feedback si existen
        markUpdated([eDolar, eTna]);
        return true;
      }
      throw 0;
    }catch{
      alert('No se pudieron sincronizar los valores.');
      return false;
    }
  }

  function markUpdated(els){
    els.forEach(el=>{
      if(!el) return;
      el.classList.add('sync-updated');
      setTimeout(()=>el.classList.remove('sync-updated'),1200);
    });
  }

  /* ========== DOM (con fallback de IDs) ========== */
  function getEl(...ids){
    for (const id of ids){
      const el = document.getElementById(id);
      if (el) return el;
    }
    return null;
  }

  const ePrecio = getEl('e_precio','precio');
  const eAnt    = getEl('e_anticipo','anticipo');
  const eDesc   = getEl('e_descuento','descuento');
  const eN      = getEl('e_cuotas','cuotas');
  const eTna    = getEl('e_tna','tna');
  const eFecha  = getEl('e_fecha','fecha','e_fecha_inicio');

  const eSaldo  = getEl('out_saldo','saldo');
  const eCuota  = getEl('out_cuota','cuota');
  const eTotal  = getEl('out_total','total');
  const eCrono  = getEl('out_cronograma','cronograma');

  const eDolar  = getEl('e_dolar','dolar','dolar_manual'); // opcional
  const btnCopy = getEl('btn_copy','copiar','btnCopiar');   // opcional
  const btnSync = getEl('btn_sync','e_sync','sync');        // opcional

  // También soportamos (si existen) pares ARS para sincronizar
  const ePrecioArs   = getEl('e_precio_ars');
  const eAntArs      = getEl('e_anticipo_ars');
  const eDescArs     = getEl('e_descuento_ars');

  /* ========== 💰 CÁLCULO ========== */
  function calc(){
    // dólar manual si hay input
    const manual = smartParseNumber(eDolar && eDolar.value);
    if (manual>0) DOLAR_VENTA = manual;

    const precio   = smartParseNumber(ePrecio && ePrecio.value);
    const anticipo = smartParseNumber(eAnt && eAnt.value);
    const desc     = smartParseNumber(eDesc && eDesc.value);
    const n        = Math.max(1, parseInt((eN && eN.value) || '1',10));
    const tna      = smartParseNumber(eTna && eTna.value);
    const m        = (tna>0)?(tna/12/100):0;

    const principal  = Math.max(0, precio - anticipo - desc);
    const cuota      = (m>0) ? (principal * (m/(1 - Math.pow(1+m, -n)))) : (principal/n);
    const total      = cuota*n;

    if (eSaldo) eSaldo.textContent = `${fmtUSD(principal)}  •  ${fmtARS(principal*(DOLAR_VENTA||0))}`;
    if (eCuota) eCuota.textContent = `${fmtUSD(cuota)}  •  ${fmtARS(cuota*(DOLAR_VENTA||0))}`;
    if (eTotal) eTotal.textContent = `${fmtUSD(total)}  •  ${fmtARS(total*(DOLAR_VENTA||0))}`;

    // Cronograma
    if (eCrono){
      eCrono.innerHTML='';
      const startISO = (eFecha && eFecha.value) ? eFecha.value : todayISO();
      for (let i=1;i<=n;i++){
        const vto = addMonthsISO(startISO, i);
        const li = document.createElement('li');
        li.textContent = `#${i} — ${vto} — ${fmtUSD(cuota)} • ${fmtARS(cuota*(DOLAR_VENTA||0))}`;
        eCrono.appendChild(li);
      }
    }

    return {principal,cuota,total};
  }

  /* ========== Sincronía USD↔ARS en inputs (si existen) ========== */
  let syncing = false;
  function syncUsdToArs(usdInput, arsInput){
    if (!usdInput || !arsInput) return;
    const usd=smartParseNumber(usdInput.value);
    arsInput.value = (DOLAR_VENTA>0 ? (usd*DOLAR_VENTA) : 0).toFixed(2);
  }
  function syncArsToUsd(arsInput, usdInput){
    if (!usdInput || !arsInput) return;
    const ars=smartParseNumber(arsInput.value);
    usdInput.value = (DOLAR_VENTA>0 ? (ars/DOLAR_VENTA) : 0).toFixed(2);
  }
  function refreshAllArsFromUsd(){
    syncUsdToArs(ePrecio, ePrecioArs);
    syncUsdToArs(eAnt,    eAntArs);
    syncUsdToArs(eDesc,   eDescArs);
  }

  /* ========== EVENTOS ========== */
  ['input','change'].forEach(evt=>{
    // Recalcular sobre entradas base
    [ePrecio,eAnt,eDesc,eN,eTna,eFecha,eDolar].forEach(el=> el && el.addEventListener(evt, ()=>{ 
      if(!syncing){ syncing=true; refreshAllArsFromUsd(); syncing=false; }
      calc(); 
    }));

    // Vincular pares USD↔ARS si existen
    ePrecio   && ePrecio.addEventListener(evt, ()=>{ if(syncing) return; syncing=true; syncUsdToArs(ePrecio, ePrecioArs); syncing=false; calc(); });
    eAnt      && eAnt.addEventListener(evt,    ()=>{ if(syncing) return; syncing=true; syncUsdToArs(eAnt,    eAntArs);    syncing=false; calc(); });
    eDesc     && eDesc.addEventListener(evt,   ()=>{ if(syncing) return; syncing=true; syncUsdToArs(eDesc,   eDescArs);   syncing=false; calc(); });

    ePrecioArs&& ePrecioArs.addEventListener(evt,()=>{ if(syncing) return; syncing=true; syncArsToUsd(ePrecioArs, ePrecio); syncing=false; calc(); });
    eAntArs   && eAntArs.addEventListener(evt,   ()=>{ if(syncing) return; syncing=true; syncArsToUsd(eAntArs,    eAnt);    syncing=false; calc(); });
    eDescArs  && eDescArs.addEventListener(evt,  ()=>{ if(syncing) return; syncing=true; syncArsToUsd(eDescArs,   eDesc);   syncing=false; calc(); });
  });

  btnCopy && btnCopy.addEventListener('click', ()=>{
    const {principal, cuota, total} = calc();
    const txt = [
      `Saldo: ${fmtUSD(principal)} (${fmtARS(principal*(DOLAR_VENTA||0))})`,
      `Cuota: ${fmtUSD(cuota)} (${fmtARS(cuota*(DOLAR_VENTA||0))})`,
      `Total: ${fmtUSD(total)} (${fmtARS(total*(DOLAR_VENTA||0))})`,
    ].join('\n');
    if (navigator.share) navigator.share({title:'Cotización', text:txt}).catch(()=>{});
    else navigator.clipboard.writeText(txt).then(()=>alert('Copiado.'));
  });

  btnSync && btnSync.addEventListener('click', async ()=>{
    const ok = await fetchConfigUnified();
    if (ok){
      if (eTna   && TNA_DEFAULT>0) eTna.value   = String(TNA_DEFAULT);
      if (eDolar && DOLAR_VENTA>0) eDolar.value = String(DOLAR_VENTA.toFixed(2));
      refreshAllArsFromUsd();
      calc();
    }
  });

  /* ========== INICIALIZACIÓN SEGURA ========== */
  // Fecha por defecto si existe el input
  if (eFecha && !eFecha.value) eFecha.value = todayISO();

  // Carga de config y primer cálculo
  fetchConfigUnified().then(()=>{
    if (eTna   && TNA_DEFAULT>0) eTna.value   = String(TNA_DEFAULT);
    if (eDolar && DOLAR_VENTA>0) eDolar.value = String(DOLAR_VENTA.toFixed(2));
    refreshAllArsFromUsd();
    calc();
  });
});
