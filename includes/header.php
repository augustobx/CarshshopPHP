<?php
// Asumimos sesión y $conn disponibles desde db.php
require_once __DIR__ . '/../config/db.php';

/* ===================== Helpers de configuración seguros ===================== */

if (!function_exists('get_config_value')) {
  // Fallback por si no existiera el helper en tu proyecto
  function get_config_value($conn, $clave) {
    $sql = "SELECT valor FROM configuracion WHERE clave = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $clave);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) return $row['valor'];
    return null;
  }
}

/** Devuelve el valor crudo (string) o null si no existe */
if (!function_exists('cfg_get')) {
  function cfg_get($conn, $key) {
    $v = get_config_value($conn, $key);
    return ($v === '' || $v === null) ? null : $v;
  }
}

/** Devuelve valor numérico si existe y es válido; si no, $default */
if (!function_exists('cfg_num')) {
  function cfg_num($conn, $key, $default = 0.0) {
    $v = cfg_get($conn, $key);
    return (is_numeric($v) ? (float)$v : (float)$default);
  }
}

/** Primera clave numérica que exista en la lista dada */
if (!function_exists('cfg_first_numeric')) {
  function cfg_first_numeric($conn, array $keys, $default = 0.0, &$resolved_key = null) {
    foreach ($keys as $k) {
      $raw = cfg_get($conn, $k);
      if ($raw !== null && $raw !== '' && is_numeric($raw)) {
        $resolved_key = $k;
        return (float)$raw;
      }
    }
    $resolved_key = null;
    return (float)$default;
  }
}

/* ===================== Resolver cotización “activa” ===================== */

$__source = strtolower((string)(cfg_get($conn, 'dolar_source') ?: 'blue'));
$__field  = strtolower((string)(cfg_get($conn, 'dolar_field')  ?: 'venta'));

// Prioridad: dolar_{source}_{field} → dolar_{source} → dolar (legacy)
$__resolved_key = null;
$__dolar_val = cfg_first_numeric(
  $conn,
  array_unique([
    "dolar_{$__source}_{$__field}",
    "dolar_{$__source}",
    "dolar",
  ]),
  0.0,
  $__resolved_key
);

// TNA (se expone al front; no se muestra en UI acá)
$__tna_val = cfg_num($conn, 'tna', 0);

/* ===================== Cotizaciones del top bar (si existen) ===================== */
/* Intentamos múltiples claves por cada “casa” por si tu backend guarda variantes */

$__quotes = [
  'Oficial'     => cfg_first_numeric($conn, ['dolar_oficial_venta','dolar_oficial','usd_oficial'], 0),
  'Blue'        => cfg_first_numeric($conn, ['dolar_blue_venta','dolar_blue'], 0),
  'Bolsa / MEP' => cfg_first_numeric($conn, ['dolar_mep_venta','dolar_mep','dolar_bolsa_venta','dolar_bolsa'], 0),
  'CCL'         => cfg_first_numeric($conn, ['dolar_ccl_venta','dolar_ccl','dolar_contadoconliqui_venta','dolar_contadoconliqui'], 0),
  'Tarjeta'     => cfg_first_numeric($conn, ['dolar_tarjeta_venta','dolar_tarjeta'], 0),
  'Cripto'      => cfg_first_numeric($conn, ['dolar_crypto_venta','dolar_crypto','dolar_cripto_venta','dolar_cripto'], 0),
  'Mayorista'   => cfg_first_numeric($conn, ['dolar_mayorista_venta','dolar_mayorista'], 0),
];

/* ===================== Precio vehículo en contexto (chip opcional) ============== */
/* Si una página define $VEHICULO_ID_TOPBAR, o hay ?id_vehiculo / ?id, mostramos USD/ARS */
$__veh_chip = null;
$__veh_id = isset($VEHICULO_ID_TOPBAR) ? (int)$VEHICULO_ID_TOPBAR
          : (isset($_GET['id_vehiculo']) ? (int)$_GET['id_vehiculo']
          : (isset($_GET['id']) ? (int)$_GET['id'] : 0));
if ($__veh_id > 0) {
  $st = $conn->prepare("SELECT precio_venta_usd, precio_venta_ars FROM vehiculos WHERE id_vehiculo=?");
  $st->bind_param("i", $__veh_id);
  if ($st->execute() && ($rs = $st->get_result()) && ($row = $rs->fetch_assoc())) {
    $p_usd = is_numeric($row['precio_venta_usd']) ? (float)$row['precio_venta_usd'] : 0.0;
    $p_ars = is_numeric($row['precio_venta_ars']) ? (float)$row['precio_venta_ars'] : 0.0;
    if ($p_ars <= 0 && $p_usd > 0 && $__dolar_val > 0) $p_ars = $p_usd * $__dolar_val;
    if ($p_usd > 0 || $p_ars > 0) {
      $__veh_chip = ['usd' => $p_usd, 'ars' => $p_ars];
    }
  }
  $st->close();
}

$__user_name = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <title>Sistema de Gestión</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <!-- Tipografía y FontAwesome -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />

  <!-- CSS principal con cache-buster -->
  <link rel="stylesheet" href="<?= rtrim(BASE_URL,'/') ?>/assets/css/style.css?v=2025-11-25-smart-refresh-v3">
  <link rel="stylesheet" href="<?= rtrim(BASE_URL,'/') ?>/assets/css/sales-form.css?v=2025-11-25-margin">

  <!-- Base URL y cotización activa para el front -->
  <script>
    window.BASE_URL = <?= json_encode(rtrim(BASE_URL,'/').'/') ?>;
    window.COTIZACION_DOLAR = <?= json_encode($__dolar_val) ?>;
    window.DOLAR_PREF = <?= json_encode([
      'source'      => $__source,
      'field'       => $__field,
      'resolvedKey' => $__resolved_key,
    ]) ?>;
    window.TNA_DEFAULT = <?= json_encode($__tna_val) ?>;

    // Shim: prioriza COTIZACION_DOLAR cuando el sistema llame a getDolar()
    (function(){
      try{
        var orig = (typeof window.getDolar === 'function') ? window.getDolar : null;
        window.getDolar = function(){
          var v = Number(window.COTIZACION_DOLAR);
          if (isFinite(v) && v > 0) return v;
          return orig ? orig.apply(this, arguments) : 0;
        };
      }catch(_){}
    })();
  </script>

  <?php
  // Aplicar tema del sistema
  $__theme_mode = cfg_get($conn, 'theme_mode') ?: 'light';
  $__bg_image = cfg_get($conn, 'bg_image');
  ?>
  <style>
    /* ==================================
       TEMA OSCURO (DARK MODE)
       ================================== */
    <?php if ($__theme_mode === 'dark'): ?>
    :root {
      --color-background-light: #0f172a; /* Slate 900 */
      --color-background-muted: #1e293b; /* Slate 800 */
      --surface: #1e293b;
      --surface-2: #334155;
      --border: #334155;
      --color-text-dark: #f8fafc;
      --color-text-body: #e2e8f0;
      --color-text-muted: #94a3b8;
      
      --sidebar-bg: #000000;
      --sidebar-hover: #0f172a;
      --sidebar-border: #1e293b;
    }
    .card, .stat-card, .table-container, .modal-content, .bento-card, .v3-hero,
    .bg-white, .card-body, .list-group-item, .offcanvas, .dropdown-menu,
    .data-container, .filters-container, .form-container, .kpi-card, .info-item, 
    .task-item, .task-header, .timeline-content, .search-results,
    .mini-card, .feed-item, .bg-highlight {
      background-color: var(--surface) !important;
      border-color: var(--border) !important;
      color: var(--color-text-body) !important;
    }
    .topbar {
      background: var(--surface) !important;
      border-bottom-color: var(--border) !important;
      color: var(--color-text-body);
    }
    h1, h2, h3, h4, h5, h6, .text-dark, .brand-name, label, .card-title, .result-item div,
    .mini-card strong, .feed-item h4 {
      color: var(--color-text-dark) !important;
    }
    .text-muted, .form-text, .small {
      color: var(--color-text-muted) !important;
    }
    .result-item:hover, .mini-card.interactive:hover, .feed-item:hover {
      background: var(--surface-2) !important;
    }
    .nav-tabs .nav-link {
      color: var(--color-text-muted) !important;
    }
    .nav-tabs .nav-link.active {
      color: var(--color-accent) !important;
      background: transparent !important;
      border-bottom-color: var(--color-accent) !important;
    }
    /* Tablas en Dark Mode */
    .table-light th, .table thead th, .system-table thead th { 
        background-color: var(--surface-2) !important; 
        color: var(--color-text-dark) !important; 
        border-color: var(--border) !important; 
    }
    .table tbody tr, .table tr, .table td, 
    .system-table tbody tr, .system-table tr, .system-table td { 
        background-color: transparent !important; 
        border-color: var(--border) !important; 
        color: var(--color-text-body) !important; 
    }
    .table tbody tr:nth-child(even), .system-table tbody tr:nth-child(even) { 
        background-color: rgba(255,255,255,0.02) !important; 
    }
    /* Formularios y Buscadores */
    input, select, textarea, .form-control, .form-select, .input-group-text, 
    .search-container input[type='text'], .select2-container .select2-selection {
        background-color: var(--surface-2) !important;
        color: var(--color-text-body) !important;
        border-color: var(--border) !important;
    }
    input:focus, select:focus, textarea:focus, .form-control:focus, .form-select:focus {
        background-color: var(--surface-2) !important;
        color: var(--color-text-dark) !important;
        border-color: var(--color-accent) !important;
        box-shadow: 0 0 0 0.25rem rgba(79, 70, 229, 0.25) !important;
    }
    <?php endif; ?>

    /* ==================================
       TEMA TEMÁTICO (ROJO/LOGO)
       ================================== */
    <?php if ($__theme_mode === 'thematic'): ?>
    :root {
      --color-primary: #000000; 
      --color-accent: #e51010;  
      --sidebar-bg: #000000;    
      --sidebar-accent: #e51010; 
      --sidebar-hover: #1a1a1a;
      --sidebar-border: #1a1a1a;
    }
    /* Botones y badges temáticos */
    .btn-primary, .btn-v3-primary { 
        background-color: var(--color-accent) !important; 
        border-color: var(--color-accent) !important; 
        color: white !important; 
        box-shadow: 0 4px 14px 0 rgba(229, 16, 16, 0.3) !important;
    }
    .btn-primary:hover, .btn-v3-primary:hover { 
        background-color: #b90e0e !important; 
        border-color: #b90e0e !important; 
        transform: translateY(-2px);
    }
    .brand-icon { background-color: var(--color-accent) !important; box-shadow: 0 4px 14px 0 rgba(229, 16, 16, 0.39) !important; }
    a, .text-indigo { color: var(--color-accent) !important; }
    a:hover { color: #b90e0e !important; }
    <?php endif; ?>

    /* ==================================
       MARCA DE AGUA (OPCIONAL)
       Se aplica en modos light/thematic si hay logo.
       ================================== */
    <?php if (!empty($__bg_image) && file_exists(__DIR__ . '/../' . $__bg_image) && $__theme_mode !== 'dark'): ?>
    .main-wrapper {
      position: relative;
    }
    .main-wrapper::before {
      content: "";
      position: absolute;
      top: 50%; 
      left: 50%; 
      transform: translate(-50%, -50%);
      width: clamp(250px, 40%, 600px);
      height: clamp(250px, 40%, 600px);
      background-image: url('<?= rtrim(BASE_URL,'/') . '/' . $__bg_image ?>');
      background-size: contain;
      background-position: center center;
      background-repeat: no-repeat;
      z-index: 0;
      opacity: 0.05; /* Muy suave, ideal como marca de agua en fondos claros */
      pointer-events: none;
    }
    .content {
      position: relative;
      z-index: 1;
    }
    <?php endif; ?>
  </style>
</head>
<body>

  <!-- TOP BAR (cotizaciones) -->
  <header class="topbar">
    <div class="tb-left">
      <div class="brand-mini">
        <i class="fa-solid fa-chart-line"></i>
        <span>Hoy</span>
      </div>
    </div>

    <div class="tb-quotes">
      <?php foreach ($__quotes as $label => $val): if ($val > 0): ?>
        <div class="tb-chip" data-quote="<?= htmlspecialchars(strtolower($label)) ?>">
          <span class="k"><?= htmlspecialchars($label) ?>:</span>
          <span class="v">$ <?= number_format($val, 2, ',', '.') ?></span>
          <?php if (strtolower($label) === 'blue'): ?>
            <!-- Botón refresh: pushea a la API y guarda en configuracion la cotización activa -->
            <a href="#" id="tb-refresh-dolar" class="tb-refresh" title="Actualizar y guardar dólar activo" aria-label="Actualizar dólar">
              <i class="fa-solid fa-rotate-right"></i>
            </a>
          <?php endif; ?>
        </div>
      <?php endif; endforeach; ?>

      <?php if ($__veh_chip): ?>
        <div class="tb-chip" data-quote="vehiculo">
          <span class="k">Vehículo:</span>
          <?php if ($__veh_chip['usd'] > 0): ?>
            <span class="v">USD <?= number_format($__veh_chip['usd'], 2, ',', '.') ?></span>
          <?php endif; ?>
          <?php if ($__veh_chip['ars'] > 0): ?>
            <span class="v">ARS <?= number_format($__veh_chip['ars'], 2, ',', '.') ?></span>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="tb-right">
      <div class="tb-user">
        <i class="fa-regular fa-user"></i> <?= htmlspecialchars($__user_name) ?>
      </div>
    </div>
  </header>

  <div class="main-wrapper">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="content">
      <script>
  // Refresh de dólar activo (usa la preferencia de source/field actuales)
  document.addEventListener('DOMContentLoaded', function(){
    var btn = document.getElementById('tb-refresh-dolar');
    if(!btn) return;

    function toNumber(x){
      if (x == null) return 0;
      var s = String(x).trim();
      if (!s) return 0;
      s = s.replace(/[^\d,.\-]/g,'');
      if (s.includes(',') && s.includes('.')) s = s.replace(/\./g,'').replace(',', '.');
      else if (s.includes(',') && !s.includes('.')) s = s.replace(',', '.');
      var n = parseFloat(s);
      return isFinite(n) ? n : 0;
    }

    function getFeed(){
      // intenta feed “nuevo”; si falla, cae al proxy
      var url1 = window.BASE_URL + 'api/dolares_feed.php?t=' + Date.now();
      var url2 = window.BASE_URL + 'api/dolares_proxy.php?t=' + Date.now();

      function parseToRows(txt){
        var raw = (txt||'').replace(/^\uFEFF/,'').trim();
        if (!raw) return [];
        var j = JSON.parse(raw);
        // soporto: [], {data:[...]}, {status:'success',data:[...]}
        if (Array.isArray(j)) return j;
        if (j && Array.isArray(j.data)) return j.data;
        return [];
      }

      return fetch(url1, {cache:'no-store'})
        .then(function(r){ return r.text(); })
        .then(parseToRows)
        .then(function(rows){ if (rows.length) return rows; throw new Error('feed vacío'); })
        .catch(function(){
          return fetch(url2, {cache:'no-store'})
            .then(function(r){ return r.text(); })
            .then(parseToRows);
        });
    }

    btn.addEventListener('click', function(ev){
      ev.preventDefault();
      if (btn.dataset.loading === '1') return;
      btn.dataset.loading = '1';
      var icon = btn.querySelector('i');
      if (icon) icon.className = 'fa-solid fa-rotate';

      var src = (window.DOLAR_PREF && window.DOLAR_PREF.source) ? String(window.DOLAR_PREF.source).toLowerCase() : 'blue';
      var fld = (window.DOLAR_PREF && window.DOLAR_PREF.field)  ? String(window.DOLAR_PREF.field).toLowerCase()  : 'venta';

      getFeed()
        .then(function(rows){
          var value = 0;

          // match exacto por "casa"
          var match = rows.find(function(x){
            return String(x && x.casa || '').toLowerCase() === src;
          });
          // si no, por nombre que contenga el source
          if (!match) {
            match = rows.find(function(x){
              var nombre = String(x && x.nombre || '').toLowerCase();
              var casa   = String(x && x.casa   || '').toLowerCase();
              return nombre.includes(src) || casa.includes(src);
            });
          }
          if (match) {
            var compra = toNumber(match.compra);
            var venta  = toNumber(match.venta);
            value = (fld === 'compra' ? compra : venta) || venta || compra || 0;
          }

          if (!(isFinite(value) && value > 0)) {
            throw new Error('No pude resolver el valor del feed para ' + src + ' ' + fld);
          }

          // Guardar en DB: usar POST (igual que en configuracion.php)
          var body = 'source=' + encodeURIComponent(src)
                   + '&field='  + encodeURIComponent(fld)
                   + '&value='  + encodeURIComponent(value.toFixed(2));

          return fetch(window.BASE_URL + 'api/sync_dolar.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},
            body: body,
            cache: 'no-store',
            credentials: 'same-origin'
          }).then(function(r){ return r.json(); }).then(function(j){
            if (!j || j.ok === false) {
              throw new Error((j && (j.error || j.detail)) || 'No se pudo guardar');
            }
            // feedback visual inmediato (opcional)
            try{
              var chip = document.querySelector('.tb-chip[data-quote*="blue"] .v');
              if (chip) chip.textContent = '$ ' + value.toFixed(2).replace('.', ',');
              window.COTIZACION_DOLAR = Number(value);
            }catch(_){}
          });
        })
        .then(function(){
          if (icon) icon.className = 'fa-solid fa-check';
          // recarga dura para ver impacto global
          setTimeout(function(){ window.location.reload(true); }, 200);
        })
        .catch(function(err){
          console.error(err);
          if (icon) icon.className = 'fa-solid fa-triangle-exclamation';
          btn.removeAttribute('data-loading');
          alert('No se pudo actualizar el dólar: ' + (err && err.message ? err.message : err));
        });
    });
  });
</script>


