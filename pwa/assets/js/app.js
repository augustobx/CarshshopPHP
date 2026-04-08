// assets/js/app.js — CarShop PWA Premium (ARS principal)
document.addEventListener('DOMContentLoaded', () => {

  /* ═══ Service Worker ═══ */
  if ('serviceWorker' in navigator) {
    let swRefreshing = false;
    navigator.serviceWorker.register('sw.js').then(reg => {
      if (reg.waiting) reg.waiting.postMessage({ type: 'SKIP_WAITING' });
    }).catch(() => { });
    navigator.serviceWorker.addEventListener('controllerchange', () => {
      if (swRefreshing) return;
      swRefreshing = true;
      window.location.reload();
    });
  }

  /* ═══ DOM Elements ═══ */
  const splashScreen = document.getElementById('splash-screen');
  const loginScreen = document.getElementById('login-screen');
  const mainApp = document.getElementById('main-app');
  const detailView = document.getElementById('detail-view');
  const loginForm = document.getElementById('login-form');
  const vehicleList = document.getElementById('vehicle-list');
  const searchBar = document.getElementById('search-bar');
  const backButton = document.getElementById('back-button');
  const detailTabs = document.querySelectorAll('#detail-view .tab-button');
  const tabIndicator = document.querySelector('#detail-view .tab-indicator');
  const anotacionesForm = document.getElementById('anotaciones-form');
  const btnCotizadorExt = document.getElementById('btn-cotizador-externo');
  const btnLogout = document.getElementById('btn-logout');
  const offlineBanner = document.getElementById('offline-banner');
  const dolarPill = document.getElementById('dolar-pill');
  const dolarValueEl = document.getElementById('dolar-value');

  /* ═══ State ═══ */
  let allVehicles = [];
  let currentUser = null;
  let currentVehicle = null;
  const API_BASE = '../api/';
  let DOLAR_VENTA = 0;
  let TNA_DEFAULT = 0;

  /* ═══ Utilities ═══ */
  function smartParseNumber(v) {
    if (v == null) return 0;
    if (typeof v === 'number') return isFinite(v) ? v : 0;
    const s = String(v).trim();
    const hasDot = s.includes('.'), hasComma = s.includes(',');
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

  /* ═══ Toast ═══ */
  function showToast(msg, duration = 2500) {
    let toast = document.querySelector('.toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.className = 'toast';
      document.body.appendChild(toast);
    }
    toast.textContent = msg;
    requestAnimationFrame(() => {
      toast.classList.add('visible');
      setTimeout(() => toast.classList.remove('visible'), duration);
    });
  }

  /* ═══ Connectivity Banner ═══ */
  function updateConnectivity() {
    if (!navigator.onLine) {
      offlineBanner.classList.remove('hidden');
      requestAnimationFrame(() => offlineBanner.classList.add('visible'));
    } else {
      offlineBanner.classList.remove('visible');
      setTimeout(() => offlineBanner.classList.add('hidden'), 400);
    }
  }
  window.addEventListener('online', () => { updateConnectivity(); showToast('Conexión restaurada ✓'); });
  window.addEventListener('offline', updateConnectivity);
  updateConnectivity();

  /* ═══ Tab Indicator ═══ */
  function moveTabIndicator() {
    const activeTab = document.querySelector('#detail-view .tab-button.active');
    if (activeTab && tabIndicator) {
      tabIndicator.style.left = activeTab.offsetLeft + 'px';
      tabIndicator.style.width = activeTab.offsetWidth + 'px';
    }
  }

  /* ═══ Config ═══ */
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
    } catch { return false; }
  }

  async function fetchDolarFromFeed() {
    try {
      const r = await fetch(API_BASE + 'dolares_proxy.php?t=' + Date.now(), {
        cache: 'no-store', credentials: 'same-origin'
      });
      const raw = await r.text();
      if (!raw) return;
      const j = JSON.parse(raw);
      const rows = Array.isArray(j) ? j : (Array.isArray(j && j.data) ? j.data : []);
      const pick = (name) => rows.find(x => (x && String(x.casa).toLowerCase() === name));
      const blue = pick('blue'), ofi = pick('oficial');
      const src = blue || ofi || rows[0];
      const venta = smartParseNumber(src && src.venta);
      if (venta > 0) DOLAR_VENTA = venta;
    } catch { }
  }

  function updateDolarPill() {
    if (DOLAR_VENTA > 0 && dolarPill && dolarValueEl) {
      dolarValueEl.textContent = '$' + DOLAR_VENTA.toLocaleString('es-AR', { maximumFractionDigits: 0 });
      dolarPill.classList.remove('hidden');
    }
  }

  /* ═══ Login ═══ */
  loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = loginForm.querySelector('button[type=submit]');
    const origHTML = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span>Ingresando…</span>';

    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    try {
      const res = await fetch(API_BASE + 'login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password }),
        credentials: 'same-origin'
      });
      const data = await res.json();
      if (data.status === 'success') {
        currentUser = data.usuario;
        sessionStorage.setItem('currentUser', JSON.stringify(currentUser));
        showToast(`Bienvenido, ${currentUser.nombre} 👋`);
        await loadAfterAuth();
      } else {
        showToast(data.message || 'Credenciales inválidas');
      }
    } catch {
      showToast('Error de conexión. Verificá tu red.');
    }
    btn.disabled = false;
    btn.innerHTML = origHTML;
  });

  /* ═══ Logout ═══ */
  if (btnLogout) {
    btnLogout.addEventListener('click', () => {
      sessionStorage.removeItem('currentUser');
      currentUser = null;
      allVehicles = [];
      vehicleList.innerHTML = '';
      showLoginScreen();
      showToast('Sesión cerrada');
    });
  }

  /* ═══ Vehicles ═══ */
  async function loadVehicles() {
    vehicleList.innerHTML = '<p>Cargando vehículos…</p>';
    try {
      const res = await fetch(API_BASE + 'vehiculos.php', { cache: 'no-store', credentials: 'same-origin' });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      allVehicles = await res.json();
      displayVehicles(allVehicles);
    } catch (err) {
      vehicleList.innerHTML = '<p>No se pudieron cargar los vehículos.</p>';
    }
  }

  function estadoBadgeHTML(estado) {
    const map = {
      'Listo para Venta': { cls: 'listo', label: 'Listo' },
      'En Preparación': { cls: 'preparacion', label: 'Preparación' },
      'En Consignación': { cls: 'consignacion', label: 'Consignación' },
    };
    const info = map[estado] || { cls: 'preparacion', label: estado || '—' };
    return `<span class="estado-badge ${info.cls}">${info.label}</span>`;
  }

  function displayVehicles(vehicles) {
    vehicleList.innerHTML = '';
    if (!Array.isArray(vehicles) || !vehicles.length) {
      vehicleList.innerHTML = '<p>No se encontraron vehículos.</p>';
      return;
    }
    vehicles.forEach(v => {
      const ars = smartParseNumber(v.precio_venta_ars);
      const usd = smartParseNumber(v.precio_venta_usd);
      const card = document.createElement('div');
      card.className = 'vehicle-card';
      card.dataset.vehicleId = v.id_vehiculo;
      card.innerHTML = `
        <div class="card-top-row">
          <h3>${v.marca} ${v.modelo} (${v.anio})</h3>
          ${estadoBadgeHTML(v.estado)}
        </div>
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

  /* ═══ Navigation ═══ */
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
    updateDolarPill();
  }

  if (btnCotizadorExt) {
    btnCotizadorExt.addEventListener('click', () => { window.location.href = 'cotizador.html'; });
  }

  vehicleList.addEventListener('click', (e) => {
    const card = e.target.closest('.vehicle-card');
    if (!card) return;
    const id = card.dataset.vehicleId;
    currentVehicle = allVehicles.find(v => String(v.id_vehiculo) === String(id));
    if (currentVehicle) showDetailView(currentVehicle);
  });

  backButton.addEventListener('click', () => showMainApp());

  /* ═══ Detail View ═══ */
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
      <div class="detail-item"><strong>Estado:</strong><span>${estadoBadgeHTML(vehicle.estado)}</span></div>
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

    // Reset tabs to Detalles
    detailTabs.forEach(btn => {
      btn.classList.remove('active');
      if (btn.dataset.tab === 'detalles') btn.classList.add('active');
    });
    document.querySelectorAll('#detail-view .tab-pane').forEach(p => {
      p.style.display = (p.id === 'detalles') ? 'block' : 'none';
    });
    // Delay indicator to ensure layout is rendered
    requestAnimationFrame(() => requestAnimationFrame(moveTabIndicator));

    initInternalQuoteTab(vehicle, usd);
    await loadAnnotations(vehicle.id_vehiculo);
  }

  /* ═══ Annotations ═══ */
  async function loadAnnotations(vehicleId) {
    const list = document.getElementById('anotaciones-list');
    list.innerHTML = '<p style="color:var(--text-muted)">Cargando…</p>';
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
          div.innerHTML = `<p>${n.anotacion}</p><small>Por ${n.vendedor_nombre} — ${fecha}</small>`;
          list.appendChild(div);
        });
      } else {
        list.innerHTML = '<p style="color:var(--text-muted)">No hay anotaciones para este vehículo.</p>';
      }
    } catch {
      list.innerHTML = '<p style="color:var(--text-muted)">Error al cargar anotaciones.</p>';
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
        }),
        credentials: 'same-origin'
      });
      const data = await r.json();
      if (data.status === 'success') {
        document.getElementById('anotacion-texto').value = '';
        showToast('Anotación guardada ✓');
        await loadAnnotations(currentVehicle.id_vehiculo);
      } else {
        showToast(data.message || 'No se pudo guardar.');
      }
    } catch {
      showToast('Error al guardar la anotación.');
    }
  });

  /* ═══ Tabs ═══ */
  detailTabs.forEach(btn => {
    btn.addEventListener('click', () => {
      detailTabs.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const tabId = btn.dataset.tab;
      document.querySelectorAll('#detail-view .tab-pane').forEach(p => {
        p.style.display = (p.id === tabId) ? 'block' : 'none';
      });
      moveTabIndicator();
    });
  });

  /* ═══ Quote Calculator ═══ */
  function initInternalQuoteTab(vehicle, priceUsd) {
    const pane = document.getElementById('cotizador');
    if (!pane) return;
    const f = document.getElementById('cotizador-form');
    if (!f) return;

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

    const outSaldoUsd = document.getElementById('q_saldo_usd');
    const outSaldoArs = document.getElementById('q_saldo_ars');
    const outCuotaUsd = document.getElementById('q_cuota_usd');
    const outCuotaArs = document.getElementById('q_cuota_ars');
    const outTotalUsd = document.getElementById('q_total_usd');
    const outTotalArs = document.getElementById('q_total_ars');
    const outCrono = document.getElementById('q_cronograma');

    const btnGenerar = document.getElementById('q_generar');
    const btnGuardar = document.getElementById('q_guardar');
    const btnCompartir = document.getElementById('q_compartir');

    const vehicleArs = smartParseNumber(vehicle.precio_venta_ars);
    const vehicleUsd = smartParseNumber(vehicle.precio_venta_usd);

    if (elPrecioArs) elPrecioArs.value = vehicleArs.toFixed(2);
    if (elPrecioUsd) elPrecioUsd.value = vehicleUsd.toFixed(2);

    if (!elFecha.value) {
      const t = new Date();
      elFecha.value = `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`;
    }
    if (elTna && !elTna.value && TNA_DEFAULT > 0) elTna.value = String(TNA_DEFAULT);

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

      if (!syncing) {
        syncing = true;
        refreshAllUsdFromArs();
        syncing = false;
      }

      const precioArs = smartParseNumber(elPrecioArs && elPrecioArs.value);
      const anticipoArs = smartParseNumber(elAntArs && elAntArs.value);
      const descArs = smartParseNumber(elDescArs && elDescArs.value);
      const n = Math.max(1, parseInt(elCuotas && elCuotas.value || '1', 10));
      const tna = smartParseNumber(elTna && elTna.value);
      const mensual = (tna > 0) ? (tna / 12 / 100) : 0;

      const principalArs = Math.max(0, precioArs - anticipoArs - descArs);
      const cuotaArs = (mensual > 0) ? (principalArs * (mensual / (1 - Math.pow(1 + mensual, -n)))) : (principalArs / n);
      const totalArs = cuotaArs * n;

      const principalUsd = principalArs / (DOLAR_VENTA || 1);
      const cuotaUsd = cuotaArs / (DOLAR_VENTA || 1);
      const totalUsd = totalArs / (DOLAR_VENTA || 1);

      outSaldoArs.textContent = fmtARS(principalArs);
      outSaldoUsd.textContent = fmtUSD(principalUsd);
      outCuotaArs.textContent = fmtARS(cuotaArs);
      outCuotaUsd.textContent = fmtUSD(cuotaUsd);
      outTotalArs.textContent = fmtARS(totalArs);
      outTotalUsd.textContent = fmtUSD(totalUsd);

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
          body: JSON.stringify(payload),
          credentials: 'same-origin'
        });
        const data = await r.json();
        if (data.ok) {
          showToast(`Cotización #${data.id} guardada ✓`);
        } else {
          showToast('Error: ' + (data.error || 'No se pudo guardar'));
        }
      } catch {
        showToast('Error al guardar cotización');
      }
    });

    btnCompartir && (btnCompartir.onclick = () => {
      const txt = [
        `🚗 Cotización ${vehicle.marca} ${vehicle.modelo} (${vehicle.anio})`,
        `Precio: ${fmtARS(smartParseNumber(elPrecioArs.value))} • ${fmtUSD(smartParseNumber(elPrecioUsd.value))}`,
        `Saldo: ${outSaldoArs.textContent} • ${outSaldoUsd.textContent}`,
        `Cuota: ${outCuotaArs.textContent} • ${outCuotaUsd.textContent}`,
        `Total: ${outTotalArs.textContent} • ${outTotalUsd.textContent}`,
        `— CarShop`
      ].join('\n');
      if (navigator.share) {
        navigator.share({ title: 'Cotización CarShop', text: txt }).catch(() => { });
      } else {
        navigator.clipboard.writeText(txt).then(() => showToast('Copiado al portapapeles ✓'));
      }
    });

    calc();
  }

  /* ═══ Post-Auth Load ═══ */
  async function loadAfterAuth() {
    // Config endpoints ya no requieren auth, cargar siempre
    if (DOLAR_VENTA <= 0) {
      await fetchConfigUnified();
      if (DOLAR_VENTA <= 0) await fetchDolarFromFeed();
    }
    updateDolarPill();
    showMainApp();
  }

  /* ═══ Init ═══ */
  async function init() {
    const appContainer = document.getElementById('app');
    if (appContainer) appContainer.classList.remove('hidden');

    // Cargar config pública (no requiere auth)
    await fetchConfigUnified();
    if (DOLAR_VENTA <= 0) await fetchDolarFromFeed();
    updateDolarPill();

    const saved = sessionStorage.getItem('currentUser');
    if (saved) {
      try {
        currentUser = JSON.parse(saved);
        // Validar sesión PHP con un endpoint autenticado
        const check = await fetch(API_BASE + 'vehiculos.php?t=' + Date.now(), {
          cache: 'no-store', credentials: 'same-origin'
        }).catch(() => null);

        if (check && check.ok) {
          // Sesión válida — usar los vehículos de la respuesta
          try {
            allVehicles = await check.json();
            displayVehicles(allVehicles);
            loginScreen.classList.add('hidden');
            mainApp.classList.remove('hidden');
            detailView.classList.remove('visible');
            detailView.classList.add('hidden');
          } catch {
            showMainApp();
          }
        } else {
          // Sesión expirada
          sessionStorage.removeItem('currentUser');
          currentUser = null;
          showLoginScreen();
        }
      } catch {
        sessionStorage.removeItem('currentUser');
        currentUser = null;
        showLoginScreen();
      }
    } else {
      showLoginScreen();
    }

    // Kill splash
    if (splashScreen) {
      setTimeout(() => splashScreen.classList.add('hidden'), 1800);
    }
  }

  init();
});
