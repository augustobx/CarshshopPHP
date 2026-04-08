<?php
// configuracion.php — panel para elegir y guardar el dólar; con botón "Actualizar ahora"

require_once __DIR__ . '/config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: login.php'); exit; }
$title = "Configuración";
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container" style="max-width:1200px;margin:0 auto;padding:12px 16px;">
  <h2 style="margin:8px 0 16px; font-weight:600;">Configuración</h2>

  <!-- ===== FEED ===== -->
  <div class="card" style="margin:10px 0; border:1px solid #e0e0e0; border-radius:8px;">
    <div style="padding:12px 14px; border-bottom:1px solid #eee; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
      <strong>Últimas cotizaciones (feed)</strong>
      <button id="btn-refrescar-feed" class="btn btn-sm btn-secondary" type="button">Refrescar</button>
      <a href="<?php echo BASE_URL; ?>api/dolares_proxy.php" target="_blank" rel="noopener" class="btn btn-sm btn-light">Abrir feed</a>
      <span id="feed-status" style="color:#666;"></span>
    </div>
    <div style="padding:12px 14px;">
      <div style="overflow:auto;">
        <table id="tabla-feed" class="table" style="width:100%; min-width:720px; border-collapse:collapse;">
          <thead>
            <tr style="background:#fafafa;">
              <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Moneda</th>
              <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Casa</th>
              <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Nombre</th>
              <th style="text-align:right; padding:8px; border-bottom:1px solid #eee;">Compra</th>
              <th style="text-align:right; padding:8px; border-bottom:1px solid #eee;">Venta</th>
              <th style="text-align:left; padding:8px; border-bottom:1px solid #eee;">Actualizado</th>
            </tr>
          </thead>
          <tbody id="feed-body">
            <tr><td colspan="6" style="padding:10px; color:#666;">Cargando…</td></tr>
          </tbody>
        </table>
      </div>
      <pre id="feed-debug" style="display:none; margin-top:10px; padding:8px; background:#111; color:#0f0; font:12px/1.4 monospace; border-radius:6px; max-height:220px; overflow:auto;"></pre>
      <small style="color:#777;">Fuente directa (cliente): <code><?php echo BASE_URL; ?>api/dolares_proxy.php</code></small>
    </div>
  </div>

  <!-- ===== Preferencia & Guardado ===== -->
  <div class="card" style="margin:10px 0; border:1px solid #e0e0e0; border-radius:8px;">
    <div style="padding:12px 14px; border-bottom:1px solid #eee; display:flex; align-items:center; gap:12px;">
      <strong>Preferencia de dólar a usar</strong>
    </div>
    <div style="padding:12px 14px;">
      <?php
        $fuente_actual = strtolower((string)(get_config_value($conn, 'dolar_source') ?: 'blue'));
        $field_actual  = strtolower((string)(get_config_value($conn, 'dolar_field')  ?: 'venta'));
        $dolar_guardado = (float)(get_config_value($conn, 'dolar') ?: 0);
      ?>
      <form id="form-dolar-config" onsubmit="return false;" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        <label for="dolar_source" style="min-width:120px;">Fuente (casa)</label>
        <select id="dolar_source" name="source" class="form-select" style="min-width:240px"></select>

        <label for="dolar_field" style="min-width:100px;">Campo</label>
        <select id="dolar_field" name="field" class="form-select" style="min-width:160px">
          <option value="venta" <?php echo $field_actual==='venta'?'selected':''; ?>>Venta</option>
          <option value="compra" <?php echo $field_actual==='compra'?'selected':''; ?>>Compra</option>
        </select>

        <label for="dolar_value" style="min-width:120px;">Valor a guardar</label>
        <input id="dolar_value" type="number" step="0.01" class="form-control" style="width:160px" placeholder="ej. 1405">

        <button id="btn-guardar-dolar" class="btn btn-primary" type="button">Guardar preferencia + valor</button>

        <span id="dolar-status" style="margin-left:8px;color:#444;">
          Actual en configuración:
          <b id="dolar-actual-config"><?php echo number_format($dolar_guardado, 2, ',', '.'); ?></b>
          (<?php echo htmlspecialchars($fuente_actual); ?> • <?php echo htmlspecialchars($field_actual); ?>)
        </span>
      </form>
    </div>
  </div>

  <!-- ===== TNA (Tasa Nominal Anual) ===== -->
  <div class="card" id="tna" style="margin:10px 0; border:1px solid #e0e0e0; border-radius:8px;">
    <div style="padding:12px 14px; border-bottom:1px solid #eee;">
      <strong>TNA (tasa nominal anual) por defecto</strong>
      <small style="color:#666; display:block;">Se usa en ventas en cuotas si no se indica otra.</small>
    </div>
    <div style="padding:12px 14px;">
      <form action="<?php echo BASE_URL; ?>configuracion_guardar.php" method="post" style="display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap;">
        <div class="form-group">
          <label for="tna" style="min-width:160px;">TNA Anual (%)</label>
          <input id="tna" name="tna" type="number" step="0.01" class="form-control" style="width:160px"
                 value="<?php echo htmlspecialchars((string)get_config_value($conn,'tna') ?: '0', ENT_QUOTES); ?>"
                 placeholder="Ej: 60">
        </div>
        <button type="submit" class="btn btn-primary">Guardar TNA</button>
        <span style="color:#444;">Actual: <b><?php echo number_format((float)(get_config_value($conn,'tna') ?: 0), 2, ',', '.'); ?> %</b></span>
      </form>
    </div>
  </div>

  <!-- ===== Tema del Sistema ===== -->
  <div class="card" id="tema-sistema" style="margin:10px 0; border:1px solid #e0e0e0; border-radius:8px;">
    <div style="padding:12px 14px; border-bottom:1px solid #eee;">
      <strong>Tema del Sistema</strong>
      <small style="color:#666; display:block;">Elige cómo quieres que luzca la interfaz base del sistema.</small>
    </div>
    <div style="padding:12px 14px;">
      <?php $theme_mode = get_config_value($conn, 'theme_mode') ?: 'light'; ?>
      <form action="<?php echo BASE_URL; ?>configuracion_guardar.php" method="post" style="display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap;">
        <div class="form-group">
          <label for="theme_mode" style="min-width:160px;">Selección de Tema</label>
          <select id="theme_mode" name="theme_mode" class="form-select" style="min-width:240px">
            <option value="light" <?= $theme_mode === 'light' ? 'selected' : '' ?>>Claro (Por Defecto)</option>
            <option value="dark" <?= $theme_mode === 'dark' ? 'selected' : '' ?>>Oscuro (BETA)</option>
            <option value="thematic" <?= $theme_mode === 'thematic' ? 'selected' : '' ?>>Temático (Rojo/Logo)</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary" name="action_theme" value="save">Aplicar Tema</button>
      </form>
    </div>
  </div>

  <!-- ===== Imagen de Fondo / Logo ===== -->
  <div class="card" style="margin:10px 0; border:1px solid #e0e0e0; border-radius:8px;">
    <div style="padding:12px 14px; border-bottom:1px solid #eee;">
      <strong>Imagen de Fondo / Logo Marca de Agua</strong>
      <small style="color:#666; display:block;">Sube una imagen para usarla como fondo o logo central (recomendado para Tema Temático).</small>
    </div>
    <div style="padding:12px 14px;">
      <?php $bg_image = get_config_value($conn, 'bg_image'); ?>
      <form action="<?php echo BASE_URL; ?>configuracion_guardar.php" method="post" enctype="multipart/form-data" style="display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap;">
        <div class="form-group">
          <label style="min-width:160px;">Seleccionar Imagen (JPG, PNG)</label>
          <input type="file" name="bg_image" class="form-control" accept="image/jpeg, image/png, image/webp" style="width: 300px;">
        </div>
        <button type="submit" name="action_bg" value="upload" class="btn btn-primary"><i class="fa-solid fa-upload"></i> Subir Fondo</button>
        <?php if (!empty($bg_image) && file_exists(__DIR__ . '/' . $bg_image)): ?>
          <button type="submit" name="action_bg" value="delete" class="btn btn-danger" onclick="return confirm('¿Seguro que deseas eliminar el fondo actual?');"><i class="fa-solid fa-trash"></i> Eliminar Fondo</button>
          <div style="margin-top:10px; border-radius:6px; overflow:hidden; border:1px solid #ccc; display:inline-block; max-width:200px;">
             <img src="<?php echo BASE_URL . $bg_image; ?>" style="width:100%; display:block; object-fit:cover; opacity: 0.8;" alt="Fondo Actual">
          </div>
        <?php else: ?>
          <span style="color:#888; font-size:0.9em; margin-left: 10px;">(Sin fondo actual)</span>
        <?php endif; ?>
      </form>
    </div>
  </div>
</div>

<script>
(function(){
  'use strict';
  var BASE = (window.BASE_URL || '/'); BASE = (''+BASE).replace(/\/?$/, '/');

  var FEED_ROWS = [];
  var feedBody   = document.getElementById('feed-body');
  var feedStatus = document.getElementById('feed-status');
  var feedDebug  = document.getElementById('feed-debug');
  var btnRefrescar = document.getElementById('btn-refrescar-feed');

  var selSource  = document.getElementById('dolar_source');
  var selField   = document.getElementById('dolar_field');
  var inputValue = document.getElementById('dolar_value');
  var btnGuardar = document.getElementById('btn-guardar-dolar');
  var dolarActualConfig = document.getElementById('dolar-actual-config');

  var fuenteActual = "<?php echo htmlspecialchars($fuente_actual, ENT_QUOTES, 'UTF-8'); ?>";

  function fmt(n){ try { return Number(n).toLocaleString('es-AR',{minimumFractionDigits:2,maximumFractionDigits:2}); } catch(_){ return (Math.round(n*100)/100).toFixed(2); } }
  function num(n){ var v=Number(n); return (isFinite(v)?v:NaN); }

  function fetchFeed(){
    var url = BASE + 'api/dolares_proxy.php?t=' + Date.now();
    feedStatus.textContent = 'Cargando…';
    feedDebug.style.display='none'; feedDebug.textContent='';
    return fetch(url,{cache:'no-store',credentials:'same-origin'})
      .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.text(); })
      .then(function(txt){
        var raw=(txt||'').replace(/^\uFEFF/,'').trim();
        if(!raw) throw new Error('Respuesta vacía');
        var j; try{ j=JSON.parse(raw); }catch(e){ feedDebug.style.display='block'; feedDebug.textContent=raw.slice(0,1000); throw new Error('FEED parse error: '+e.message); }
        return Array.isArray(j)?j:(Array.isArray(j&&j.data)?j.data:[]);
      });
  }
  function poblarFeed(rows){
    FEED_ROWS = rows||[];
    feedBody.innerHTML='';
    if(!FEED_ROWS.length){
      feedBody.innerHTML='<tr><td colspan="6" style="padding:10px; color:#c00;">Feed vacío</td></tr>';
      feedStatus.textContent='Sin datos'; return;
    }
    FEED_ROWS.forEach(function(row){
      var tr=document.createElement('tr');
      function td(t,a){ var el=document.createElement('td'); el.textContent=t; el.style.padding='8px'; el.style.borderBottom='1px solid #f0f0f0'; if(a) el.style.textAlign=a; return el; }
      tr.appendChild(td(row.moneda||'','left'));
      tr.appendChild(td(row.casa||'','left'));
      tr.appendChild(td(row.nombre||'','left'));
      tr.appendChild(td(typeof row.compra!=='undefined'?fmt(row.compra):'-','right'));
      tr.appendChild(td(typeof row.venta!=='undefined'?fmt(row.venta):'-','right'));
      tr.appendChild(td(row.fechaActualizacion?new Date(row.fechaActualizacion).toLocaleString('es-AR'):'-','left'));
      feedBody.appendChild(tr);
    });
    feedStatus.textContent='OK';

    // llenar select casas
    var casas={}; FEED_ROWS.forEach(function(r){ if(r&&r.casa) casas[String(r.casa).toLowerCase()] = r; });
    selSource.innerHTML='';
    Object.keys(casas).forEach(function(k){
      var o=document.createElement('option');
      var label=casas[k].nombre || (k.charAt(0).toUpperCase()+k.slice(1));
      o.value=k; o.textContent=label+' ('+k+')';
      if(k===fuenteActual) o.selected=true;
      selSource.appendChild(o);
    });

    actualizarInputDesdeSeleccion();
  }
  function actualizarInputDesdeSeleccion(){
    if(!FEED_ROWS.length) return;
    var src=(selSource.value||'blue').toLowerCase();
    var fld=(selField.value||'venta').toLowerCase();
    var row=FEED_ROWS.find(function(r){ return r && String(r.casa).toLowerCase()===src; });
    var v=row?num(row[fld]):NaN;
    if(isFinite(v)&&v>0) inputValue.value=String(v);
  }

  function guardar(){
    var src=(selSource.value||'blue').toLowerCase();
    var fld=(selField.value||'venta').toLowerCase();
    var v=num(inputValue.value);
    if(!isFinite(v)||v<=0){ alert('Valor inválido para guardar'); return; }

    var body='source='+encodeURIComponent(src)+'&field='+encodeURIComponent(fld)+'&value='+encodeURIComponent(v);
    btnGuardar.disabled=true;
    fetch(BASE+'api/sync_dolar.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:body,cache:'no-store',credentials:'same-origin'})
      .then(function(r){ return r.json(); })
      .then(function(j){
        if(!j||!j.ok) throw new Error((j&&(j.error||j.detail))||'No se pudo guardar');
        dolarActualConfig.textContent = fmt(j.value);
        try{ window.COTIZACION_DOLAR=Number(j.value); }catch(_){}
        try{ window.dispatchEvent(new CustomEvent('cotizacion:update',{detail:{value:Number(j.value)}})); }catch(_){}
        alert('Guardado OK: '+j.value+' ('+j.source+' '+j.field+')');
      })
      .catch(function(e){ alert('Error: '+e.message); })
      .finally(function(){ btnGuardar.disabled=false; });
  }

  // eventos
  if(btnRefrescar) btnRefrescar.addEventListener('click', function(){
    fetchFeed().then(poblarFeed).catch(function(e){
      feedStatus.textContent='Error: '+(e&&e.message?e.message:e);
      feedBody.innerHTML='<tr><td colspan="6" style="padding:10px; color:#c00;">No se pudo cargar el feed.</td></tr>';
      try{ console.error('[FEED error]', e); }catch(_){}
    });
  });
  if(selSource) selSource.addEventListener('change', actualizarInputDesdeSeleccion);
  if(selField)  selField.addEventListener('change', actualizarInputDesdeSeleccion);
  if(btnGuardar) btnGuardar.addEventListener('click', guardar);

  // carga inicial
  fetchFeed().then(poblarFeed).catch(function(e){
    feedStatus.textContent='Error: '+(e&&e.message?e.message:e);
    try{ console.error('[FEED error]', e); }catch(_){}
  });
})();
</script>

<!-- Importante: incluir el scheduler 1h -->
<script src="<?php echo BASE_URL; ?>assets/js/dolar-hourly.js?v=20251013-1"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
