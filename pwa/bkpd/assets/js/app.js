// assets/js/app.js - PWA con ARS como moneda principal
document.addEventListener('DOMContentLoaded', () => {
  // Service Worker
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').then(() => { }).catch(() => { });
  }

  // DOM Elements
  const splashScreen = document.getElementById('splash-screen');
  const loginScreen = document.getElementById('login-screen');
  const mainApp = document.getElementById('main-app');
  const detailView = document.getElementById('detail-view');
  const loginForm = document.getElementById('login-form');
  const vehicleList = document.getElementById('vehicle-list');
  const searchBar = document.getElementById('search-bar');
  const backButton = document.getElementById('back-button');
  const detailTabs = document.querySelectorAll('#detail-view .tab-button');
  const anotacionesForm = document.getElementById('anotaciones-form');
  const btnCotizadorExt = document.getElementById('btn-cotizador-externo');

  // State
  let allVehicles = [];
  let currentUser = null;
  let currentVehicle = null;
  const API_BASE = '../api/';
  let DOLAR_VENTA = 0;
  let TNA_DEFAULT = 0;

  /* ========== UTILITIES ========== */
  function smartParseNumber(v) {
    if (v == null) return 0;
    if (typeof v === 'number') return isFinite(v) ? v : 0;
    const s = String(v).trim();
    const hasDot = s.includes('.');
    const hasComma = s.includes(',');
    if (hasDot && hasComma) return parseFloat(s.replace(/\./g, '').replace(',', '.')) || 0;
    if (!hasDot && hasComma) return parseFloat(s.replace(',', '.')) || 0;
    return parseFloat(s) || 0;
  }

  function fmtUSD(n) {
    const v = Number(n) || 0;
    return 'U$S ' + v.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function fmtARS(n) {
    const v = Number(n) || 0;
    return '$ ' + v.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function addMonthsISO(isoDate, add) {
    if (!isoDate) return '';
    const [y, m, d] = isoDate.split('-').map(n => parseInt(n, 10));
    const dt = new Date(y, m - 1, d);
    dt.setMonth(dt.getMonth() + add);
    if (dt.getDate() !== d) dt.setDate(0);
    return dt.toISOString().split('T')[0];
  }

  /* ========== CONFIG ========== */
  async function fetchConfigUnified() {
    try {
      const r = await fetch(API_BASE + 'config_public.php?t=' + Date.now(), {
        cache: 'no-store', credentials: 'same-origin'
      });
      if (!r.ok) return false;
      const j = await r.json().catch(() => null);
      if (!j || !j.ok) return false;
      const dv = smartParseNumber(j.dolar_venta);
      const tna = smartParseNumber(j.tna);
      if (dv > 0) DOLAR_VENTA = dv;
      if (tna > 0) TNA_DEFAULT = tna;
      return true;
    } catch {
      return false;
    }
  }

  async function fetchDolarFromFeed() {
    try {
      const url = API_BASE + 'dolares_proxy.php?t=' + Date.now();
      const r = await fetch(url, { cache: 'no-store', credentials: 'same-origin' });
      const raw = await r.text();
      if (!raw) return;
      const j = JSON.parse(raw);
      const rows = Array.isArray(j) ? j : (Array.isArray(j && j.data) ? j.data : []);
      const pick = (name) => rows.find(x => (x && String(x.casa).toLowerCase() === name));
      const blue = pick('blue');
      const ofi = pick('oficial');
      const src = blue || ofi || rows[0];
      const venta = smartParseNumber(src && src.venta);
      if (venta > 0) DOLAR_VENTA = venta;
    } catch { }
  }

  /* ========== LOGIN ========== */
  loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    try {
      const res = await fetch(API_BASE + 'login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password })
      });
      const data = await res.json();
      if (data.status === 'success') {
        currentUser = data.usuario;
        sessionStorage.setItem('currentUser', JSON.stringify(currentUser));
        showMainApp();
      } else {
        alert(data.message || 'Credenciales inválidas');
      }
    } catch {
      alert('Error de conexión.');
    }
  });

  /* ========== VEHICLES ========== */
  async function loadVehicles() {
    try {
      const res = await fetch(API_BASE + 'vehiculos.php', { cache: 'no-store', credentials: 'same-origin' });
      allVehicles = await res.json();
      displayVehicles(allVehicles);
    } catch {
      vehicleList.innerHTML = '<p>No se pudieron cargar los vehículos.</p>';
    }
  }

  function displayVehicles(vehicles) {
    vehicleList.innerHTML = '';
    if (!Array.isArray(vehicles) || !vehicles.length) {
      vehicleList.innerHTML = '<p>No se encontraron vehículos.</p>';
      return;
    }
    vehicles.forEach(v => {
      const usd = smartParseNumber(v.precio_venta_usd);
      const ars = smartParseNumber(v.precio_venta_ars);

      const card = document.createElement('div');
      card.className = 'vehicle-card';
      card.dataset.vehicleId = v.id_vehiculo;
      card.innerHTML = `
        <h3>${v.marca} ${v.modelo} (${v.anio})</h3>
        <p class="km">${(parseInt(v.km || 0)).toLocaleString('es-AR')} km</p>
        <div class="price-ars-main">${fmtARS(ars)}</div>
        <div class="price-usd-secondary">≈ ${fmtUSD(usd)}</div>
      `;
      vehicleList.appendChild(card);
    });
  }

  searchBar.addEventListener('input', () => {
    const q = (searchBar.value || '').toLowerCase();
    const filtered = allVehicles.filter(v =>
      (v.marca || '').toLowerCase().includes(q) ||
      (v.modelo || '').toLowerCase().includes(q) ||
      (v.patente || '').toLowerCase().includes(q)
    );
    displayVehicles(filtered);
  });

  /* ========== NAVIGATION ========== */
  function showLoginScreen() {
    loginScreen.classList.remove('hidden');
    mainApp.classList.add('hidden');
    detailView.classList.remove('visible');
    detailView.classList.add('hidden');
  }

  function showMainApp() {
    loginScreen.classList.add('hidden');
    mainApp.classList.remove('hidden');
    detailView.classList.remove('visible');
    detailView.classList.add('hidden');
    loadVehicles();
  }

  if (btnCotizadorExt) {
    btnCotizadorExt.addEventListener('click', () => {
      window.location.href = 'cotizador.html';
    });
  }

  vehicleList.addEventListener('click', (e) => {
    const card = e.target.closest('.vehicle-card');
    if (!card) return;
    const id = card.dataset.vehicleId;
    currentVehicle = allVehicles.find(v => String(v.id_vehiculo) === String(id));
    if (currentVehicle) showDetailView(currentVehicle);
  });

  backButton.addEventListener('click', () => showMainApp());

  /* ========== DETAIL VIEW ========== */
  async function showDetailView(vehicle) {
    detailView.classList.add('visible');
    detailView.classList.remove('hidden');
    mainApp.classList.add('hidden');

    document.getElementById('detail-vehicle-title').textContent = `${vehicle.marca} ${vehicle.modelo}`;

    const usd = smartParseNumber(vehicle.precio_venta_usd);
    const ars = smartParseNumber(vehicle.precio_venta_ars);

    const detailContent = document.querySelector('#detalles');
    detailContent.innerHTML = `
      <div class="detail-item"><strong>Precio Venta:</strong><span class="price-ars-main">${fmtARS(ars)}</span></div>
      <div class="detail-item"><strong></strong><span class="price-usd-secondary">≈ ${fmtUSD(usd)}</span></div>
      <div class="detail-item"><strong>Marca:</strong><span>${vehicle.marca || 'N/A'}</span></div>
      <div class="detail-item"><strong>Modelo:</strong><span>${vehicle.modelo || 'N/A'}</span></div>
      <div class="detail-item"><strong>Año:</strong><span>${vehicle.anio || 'N/A'}</span></div>
      <div class="detail-item"><strong>Kilometraje:</strong><span>${(parseInt(vehicle.km || 0)).toLocaleString('es-AR')} km</span></div>
      <div class="detail-item"><strong>Patente:</strong><span>${vehicle.patente || 'N/A'}</span></div>
      <div class="detail-item"><strong>Motor:</strong><span>${vehicle.motor || 'N/A'}</span></div>
      <div class="detail-item"><strong>Chasis (VIN):</strong><span>${vehicle.vin || 'N/A'}</span></div>
      <div class="detail-item"><strong>Color:</strong><span>${vehicle.color || 'N/A'}</span></div>
      <div class="detail-item"><strong>Transmisión:</strong><span>${vehicle.transmision || 'N/A'}</span></div>
    `;

    detailTabs.forEach(btn => {
      btn.classList.remove('active');
      if (btn.dataset.tab === 'detalles') btn.classList.add('active');
    });
    document.querySelectorAll('#detail-view .tab-pane').forEach(p => {
      p.style.display = (p.id === 'detalles') ? 'block' : 'none';
    });

    initInternalQuoteTab(vehicle, usd);
    await loadAnnotations(vehicle.id_vehiculo);
  }

  /* ========== ANNOTATIONS ========== */
  async function loadAnnotations(vehicleId) {
    const list = document.getElementById('anotaciones-list');
    list.innerHTML = '<p>Cargando...</p>';
    try {
      const r = await fetch(API_BASE + `anotaciones.php?id_vehiculo=${encodeURIComponent(vehicleId)}`, {
        cache: 'no-store', credentials: 'same-origin'
      });
      const data = await r.json();
      list.innerHTML = '';
      if (data.status === 'success' && Array.isArray(data.anotaciones) && data.anotaciones.length) {
        data.anotaciones.forEach(n => {
          const div = document.createElement('div');
          div.className = 'anotacion-item';
          const fecha = new Date(n.fecha_creacion).toLocaleString('es-AR');
          div.innerHTML = `<p>${n.anotacion}</p><small>Por ${n.vendedor_nombre} el ${fecha}</small>`;
          list.appendChild(div);
        });
      } else {
        list.innerHTML = '<p>No hay anotaciones para este vehículo.</p>';
      }
    } catch {
      list.innerHTML = '<p>Error al cargar anotaciones.</p>';
    }
  }

  anotacionesForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const texto = document.getElementById('anotacion-texto').value;
    if (!texto || !currentVehicle || !currentUser) return;
    try {
      const r = await fetch(API_BASE + 'anotaciones.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id_vehiculo: currentVehicle.id_vehiculo,
          id_usuario: currentUser.id,
          anotacion: texto
        })
      });
      const data = await r.json();
      if (data.status === 'success') {
        document.getElementById('anotacion-texto').value = '';
        await loadAnnotations(currentVehicle.id_vehiculo);
      } else {
        alert(data.message || 'No se pudo guardar la anotación.');
      }
    } catch {
      alert('No se pudo guardar la anotación.');
    }
  });

  detailTabs.forEach(btn => {
    btn.addEventListener('click', () => {
      detailTabs.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const tabId = btn.dataset.tab;
      document.querySelectorAll('#detail-view .tab-pane').forEach(p => {
        p.style.display = (p.id === tabId) ? 'block' : 'none';
      });
    });
  });

  /* ========== QUOTE CALCULATOR ========== */
  function initInternalQuoteTab(vehicle, priceUsd) {
    const pane = document.getElementById('cotizador');
    if (!pane) return;
    const f = document.getElementById('cotizador-form');
    if (!f) return;

    // Inputs
    const elPrecioUsd = document.getElementById('q_precio_usd');
    const elPrecioArs = document.getElementById('q_precio_ars');
    const elAntUsd = document.getElementById('q_anticipo_usd');
    const elAntArs = document.getElementById('q_anticipo_ars');
    const elDescUsd = document.getElementById('q_descuento_usd');
    const elDescArs = document.getElementById('q_descuento_ars');
    const elCuotas = document.getElementById('q_cuotas');
    const elTna = document.getElementById('q_tna');
    const elFecha = document.getElementById('q_fecha_inicio');
    const elDolar = document.getElementById('q_dolar_manual');

    // Outputs
    const outSaldoUsd = document.getElementById('q_saldo_usd');
    const outSaldoArs = document.getElementById('q_saldo_ars');
    const outCuotaUsd = document.getElementById('q_cuota_usd');
    const outCuotaArs = document.getElementById('q_cuota_ars');
    const outTotalUsd = document.getElementById('q_total_usd');
    const outTotalArs = document.getElementById('q_total_ars');
    const outCrono = document.getElementById('q_cronograma');

    // Buttons
    const btnGenerar = document.getElementById('q_generar');
    const btnGuardar = document.getElementById('q_guardar');
    const btnCompartir = document.getElementById('q_compartir');

    // Initialize - Usar precios normalizados del vehículo
    const vehicleArs = smartParseNumber(vehicle.precio_venta_ars);
    const vehicleUsd = smartParseNumber(vehicle.precio_venta_usd);

    if (elPrecioArs) elPrecioArs.value = vehicleArs.toFixed(2);
    if (elPrecioUsd) elPrecioUsd.value = vehicleUsd.toFixed(2);

    if (!elFecha.value) {
      const t = new Date();
      const y = t.getFullYear();
      const m = String(t.getMonth() + 1).padStart(2, '0');
      const d = String(t.getDate()).padStart(2, '0');
      elFecha.value = `${y}-${m}-${d}`;
    }
    if (elTna && !elTna.value && TNA_DEFAULT > 0) elTna.value = String(TNA_DEFAULT);

    // Sync functions - PRIORIDAD ARS
    let syncing = false;
    function arsToUsd(arsInput, usdInput) {
      if (!usdInput || !arsInput) return;
      const ars = smartParseNumber(arsInput.value);
      usdInput.value = (DOLAR_VENTA > 0 ? (ars / DOLAR_VENTA) : 0).toFixed(2);
    }
    function usdToArs(usdInput, arsInput) {
      if (!usdInput || !arsInput) return;
      const usd = smartParseNumber(usdInput.value);
      arsInput.value = (DOLAR_VENTA > 0 ? (usd * DOLAR_VENTA) : 0).toFixed(2);
    }
    function refreshAllUsdFromArs() {
      arsToUsd(elPrecioArs, elPrecioUsd);
      arsToUsd(elAntArs, elAntUsd);
      arsToUsd(elDescArs, elDescUsd);
    }

    function calc() {
      const manual = smartParseNumber(elDolar && elDolar.value);
      if (manual > 0) DOLAR_VENTA = manual;

      // Syncronizar USD desde ARS (prioridad ARS)
      if (!syncing) {
        syncing = true;
        refreshAllUsdFromArs();
        syncing = false;
      }

      // Trabajar desde ARS
      const precioArs = smartParseNumber(elPrecioArs && elPrecioArs.value);
      const anticipoArs = smartParseNumber(elAntArs && elAntArs.value);
      const descArs = smartParseNumber(elDescArs && elDescArs.value);
      const n = Math.max(1, parseInt(elCuotas && elCuotas.value || '1', 10));
      const tna = smartParseNumber(elTna && elTna.value);
      const mensual = (tna > 0) ? (tna / 12 / 100) : 0;

      // Calcular en ARS
      const principalArs = Math.max(0, precioArs - anticipoArs - descArs);
      const cuotaArs = (mensual > 0)
        ? (principalArs * (mensual / (1 - Math.pow(1 + mensual, -n))))
        : (principalArs / n);
      const totalArs = cuotaArs * n;

      // Convertir a USD
      const principalUsd = principalArs / (DOLAR_VENTA || 1);
      const cuotaUsd = cuotaArs / (DOLAR_VENTA || 1);
      const totalUsd = totalArs / (DOLAR_VENTA || 1);

      // Mostrar resultados - ARS primero
      outSaldoArs.textContent = fmtARS(principalArs);
      outSaldoUsd.textContent = fmtUSD(principalUsd);
      outCuotaArs.textContent = fmtARS(cuotaArs);
      outCuotaUsd.textContent = fmtUSD(cuotaUsd);
      outTotalArs.textContent = fmtARS(totalArs);
      outTotalUsd.textContent = fmtUSD(totalUsd);

      // Cronograma
      outCrono.innerHTML = '';
      const start = elFecha.value || null;
      if (start) {
        for (let i = 1; i <= n; i++) {
          const vto = addMonthsISO(start, i);
          const li = document.createElement('li');
          li.textContent = `#${i} — ${vto} — ${fmtARS(cuotaArs)} • ${fmtUSD(cuotaUsd)}`;
          outCrono.appendChild(li);
        }
      }
    }

    // Event listeners
    ['input', 'change'].forEach(ev => {
      elAntUsd && elAntUsd.addEventListener(ev, () => { if (syncing) return; syncing = true; usdToArs(elAntUsd, elAntArs); syncing = false; calc(); });
      elDescUsd && elDescUsd.addEventListener(ev, () => { if (syncing) return; syncing = true; usdToArs(elDescUsd, elDescArs); syncing = false; calc(); });
      elPrecioUsd && elPrecioUsd.addEventListener(ev, () => { if (syncing) return; syncing = true; usdToArs(elPrecioUsd, elPrecioArs); syncing = false; calc(); });
      elAntArs && elAntArs.addEventListener(ev, () => { if (syncing) return; syncing = true; arsToUsd(elAntArs, elAntUsd); syncing = false; calc(); });
      elDescArs && elDescArs.addEventListener(ev, () => { if (syncing) return; syncing = true; arsToUsd(elDescArs, elDescUsd); syncing = false; calc(); });
    });

    elCuotas && elCuotas.addEventListener('input', calc);
    elTna && elTna.addEventListener('input', calc);
    elDolar && elDolar.addEventListener('input', calc);

    btnGenerar && (btnGenerar.onclick = calc);

    btnGuardar && (btnGuardar.onclick = async () => {
      const nombre_cliente = prompt('Nombre del cliente:');
      if (!nombre_cliente) return;
      const payload = {
        id_vehiculo: vehicle.id_vehiculo,
        nombre_cliente,
        fecha_inicio: elFecha.value,
        cantidad_cuotas: parseInt(elCuotas.value),
        tna: smartParseNumber(elTna.value),
        precio_usd: smartParseNumber(elPrecioUsd.value),
        anticipo_usd: smartParseNumber(elAntUsd.value),
        dolar: DOLAR_VENTA,
        saldo_financiar_usd: smartParseNumber(elPrecioUsd.value) - smartParseNumber(elAntUsd.value) - smartParseNumber(elDescUsd.value),
        cuota_mensual_usd: smartParseNumber(outCuotaUsd.textContent.replace(/[^\d,.-]/g, '').replace(',', '.')),
        cuota_mensual_ars: smartParseNumber(outCuotaArs.textContent.replace(/[^\d,.-]/g, '').replace(',', '.')),
        total_a_pagar_usd: smartParseNumber(outTotalUsd.textContent.replace(/[^\d,.-]/g, '').replace(',', '.')),
        total_a_pagar_ars: smartParseNumber(outTotalArs.textContent.replace(/[^\d,.-]/g, '').replace(',', '.'))
      };
      try {
        const r = await fetch(API_BASE + 'cotizaciones_guardar.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await r.json();
        if (data.ok) {
          alert(`Cotización guardada con ID: ${data.id}`);
        } else {
          alert('Error: ' + (data.error || 'No se pudo guardar'));
        }
      } catch {
        alert('Error al guardar cotización');
      }
    });

    btnCompartir && (btnCompartir.onclick = () => {
      const txt = [
        `Cotización ${vehicle.marca} ${vehicle.modelo}`,
        `Precio: ${fmtUSD(smartParseNumber(elPrecioUsd.value))} • ${fmtARS(smartParseNumber(elPrecioUsd.value) * (DOLAR_VENTA || 0))}`,
        `Saldo: ${outSaldoUsd.textContent} • ${outSaldoArs.textContent}`,
        `Cuota: ${outCuotaUsd.textContent} • ${outCuotaArs.textContent}`,
        `Total: ${outTotalUsd.textContent} • ${outTotalArs.textContent}`,
      ].join('\n');
      if (navigator.share) {
        navigator.share({ title: 'Cotización', text: txt }).catch(() => { });
      } else {
        navigator.clipboard.writeText(txt).then(() => alert('Copiado al portapapeles.'));
      }
    });

    calc();
  }

  /* ========== INIT ========== */
  async function init() {
    await fetchConfigUnified();
    if (DOLAR_VENTA <= 0) await fetchDolarFromFeed();
    const appContainer = document.getElementById('app');
    if (appContainer) appContainer.classList.remove('hidden');

    const saved = sessionStorage.getItem('currentUser');
    if (saved) {
      try {
        currentUser = JSON.parse(saved);
        showMainApp();
      } catch {
        showLoginScreen();
      }
    } else {
      showLoginScreen();
    }

    if (splashScreen) {
      setTimeout(() => {
        splashScreen.classList.add('hidden');
      }, 1500);
    }
  }

  init();
});
