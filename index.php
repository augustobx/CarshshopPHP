<?php
require 'config/db.php';

// --- Seguridad ---
if (!isset($_SESSION['id_usuario'])) {
  header('Location: login.php');
  exit();
}

// --- KPIs por estado ---
$Q = fn($sql) => ($conn->query($sql)->fetch_assoc());
$total_preparacion   = (int)($Q("SELECT COUNT(id_vehiculo) AS t FROM vehiculos WHERE estado='En Preparación'")['t'] ?? 0);
$total_stock         = (int)($Q("SELECT COUNT(id_vehiculo) AS t FROM vehiculos WHERE estado='Listo para Venta'")['t'] ?? 0);
$total_consignacion  = (int)($Q("SELECT COUNT(id_vehiculo) AS t FROM vehiculos WHERE estado='En Consignación'")['t'] ?? 0);
$total_vendidos      = (int)($Q("SELECT COUNT(id_vehiculo) AS t FROM vehiculos WHERE estado='Vendido'")['t'] ?? 0);
// Venta Externa (consignaciones activas -> cuenta vehículos únicos con consignación activa)
$total_venta_externa = (int)($Q("SELECT COUNT(DISTINCT id_vehiculo) AS t FROM consignaciones WHERE estado_consignacion='Activa'")['t'] ?? 0);


// Rango por defecto (últimos 30 días) para métricas informativas
$hoy = date('Y-m-d');
$desde = date('Y-m-d', strtotime('-30 days'));
$desdeDT = "$desde 00:00:00";
$hastaDT = "$hoy 23:59:59";

require_once 'includes/CurrencyManager.php';
$currency = new CurrencyManager($conn);
$dolar_blue = $currency->getCotizacion();

// Métricas rápidas
$tareas_pend = (int)($Q("SELECT COUNT(*) c FROM tareas WHERE estado_tarea='Pendiente'")['c'] ?? 0);

$r = $Q("SELECT COUNT(*) c, COALESCE(SUM(precio_final_usd),0) usd FROM ventas WHERE fecha_venta BETWEEN '$desdeDT' AND '$hastaDT'");
$ventas_count = (int)($r['c'] ?? 0);
$ventas_usd = (float)($r['usd'] ?? 0);

$r = $Q("SELECT COUNT(*) c, COALESCE(SUM(monto_usd),0) usd FROM venta_cuotas WHERE estado='Pagada' AND fecha_pago BETWEEN '$desdeDT' AND '$hastaDT'");
$cuotas_pag_c = (int)($r['c'] ?? 0);
$cuotas_pag_usd = (float)($r['usd'] ?? 0);

$r = $Q("SELECT COUNT(*) c, COALESCE(SUM(monto_usd),0) usd FROM venta_cuotas WHERE estado='Pendiente'");
$cuotas_pend_c = (int)($r['c'] ?? 0);
$cuotas_pend_usd = (float)($r['usd'] ?? 0);

$r = $Q("
  SELECT COUNT(*) cnt, COALESCE(SUM(GREATEST(c.precio_consignacion_usd-COALESCE(p.pagado,0),0)),0) saldo
  FROM consignaciones c
  LEFT JOIN (SELECT id_consignacion, SUM(monto_pago_usd) pagado FROM consignacion_pagos GROUP BY id_consignacion) p
    ON p.id_consignacion=c.id_consignacion
  WHERE c.estado_consignacion='Activa'");
$cons_act = (int)($r['cnt'] ?? 0);
$cons_saldo = (float)($r['saldo'] ?? 0);

$dolar_cfg = (float)get_config_value($conn, 'dolar_blue');

include 'includes/header.php';

function usd($n)
{
  return 'U$S ' . number_format((float)$n, 2, '.', ',');
}
?>
<div class="dashboard-v3">
  <!-- Hero Section -->
  <div class="v3-hero">
    <div class="hero-text">
      <h1>Hola, <?php echo htmlspecialchars(explode(' ', trim($_SESSION['nombre']))[0]); ?> <span class="wave">👋</span></h1>
      <p>Este es el resumen operativo de tu concesionaria de hoy, <?php echo date('d/m/Y'); ?>.</p>
    </div>
    <div class="hero-actions">
      <a href="modules/ventas/venta_registrar.php" class="btn-v3-primary"><i class="fa-solid fa-plus"></i> Ingresar Venta</a>
    </div>
  </div>

  <!-- Bento Top Metrics -->
  <div class="bento-grid-4">
    <div class="bento-card interactive" data-href="modules/ventas/index.php">
      <div class="b-header">
        <span>Ventas (30d)</span>
        <div class="b-icon c-indigo"><i class="fa-solid fa-handshake"></i></div>
      </div>
      <div class="b-body">
        <div class="huge-number"><?php echo $ventas_count; ?></div>
        <div class="b-footer">
          <span class="v3-badge success"><i class="fa-solid fa-arrow-trend-up"></i> U$S <?php echo number_format($ventas_usd, 0, ',', '.'); ?></span>
        </div>
      </div>
    </div>

    <div class="bento-card interactive" data-href="modules/vehiculos/vehiculos.php?tab=listos">
      <div class="b-header">
        <span>Stock Disponible</span>
        <div class="b-icon c-emerald"><i class="fa-solid fa-warehouse"></i></div>
      </div>
      <div class="b-body">
        <div class="huge-number"><?php echo $total_stock; ?></div>
        <div class="b-footer">
          <span class="text-muted">Unidades listas p/venta</span>
        </div>
      </div>
    </div>

    <div class="bento-card interactive" data-href="modules/tareas/tareas.php">
      <div class="b-header">
        <span>Tareas Pendientes</span>
        <div class="b-icon c-rose"><i class="fa-solid fa-list-check"></i></div>
      </div>
      <div class="b-body">
        <div class="huge-number"><?php echo $tareas_pend; ?></div>
        <div class="b-footer">
          <?php if($tareas_pend > 0): ?>
            <span class="v3-badge danger">Requiere atención</span>
          <?php else: ?>
            <span class="text-muted">Todo al día</span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="bento-card interactive" data-href="modules/consignaciones/consignaciones.php">
      <div class="b-header">
        <span>Consignaciones</span>
        <div class="b-icon c-fuchsia"><i class="fa-solid fa-truck-ramp-box"></i></div>
      </div>
      <div class="b-body">
        <div class="huge-number"><?php echo $cons_act; ?></div>
        <div class="b-footer">
          <span class="text-muted">Saldo U$S <?php echo number_format($cons_saldo, 0, ',', '.'); ?></span>
        </div>
      </div>
    </div>
  </div>

  <!-- Widget de Cotizaciones Flotante -->
  <div class="bento-quotes-wrapper" style="margin-bottom: 24px;">
    <?php include __DIR__ . '/modules/dashboard/dolares_widget.php'; ?>
  </div>

  <!-- Bento Main Widget Area -->
  <div class="bento-grid-main">
    
    <!-- Left Widget: Activity Feed -->
    <div class="bento-card col-span-2">
      <div class="b-header-line">
        <h3><i class="fa-solid fa-bolt text-indigo"></i> Estado Operativo</h3>
      </div>
      
      <div class="bento-feed">
        <!-- Preparados -->
        <div class="feed-item">
          <div class="f-icon bg-orange"><i class="fa-solid fa-screwdriver-wrench"></i></div>
          <div class="f-content">
            <h4><?php echo $total_preparacion; ?> vehículos en preparación</h4>
            <p>Unidades acondicionándose en taller / lavadero.</p>
          </div>
          <div class="f-action"><a href="modules/vehiculos/vehiculos.php?tab=en_preparacion" class="btn-v3-link">Ver</a></div>
        </div>
        
        <!-- Historico Vendidos -->
        <div class="feed-item">
          <div class="f-icon bg-blue"><i class="fa-solid fa-flag-checkered"></i></div>
          <div class="f-content">
            <h4><?php echo $total_vendidos; ?> operaciones cerradas</h4>
            <p>Total histórico de vehículos vendidos.</p>
          </div>
          <div class="f-action"><a href="modules/vehiculos/vehiculos.php?tab=vendidos" class="btn-v3-link">Ver</a></div>
        </div>

        <!-- Venta Externa -->
        <div class="feed-item">
          <div class="f-icon bg-sky"><i class="fa-solid fa-arrow-right-arrow-left"></i></div>
          <div class="f-content">
            <h4><?php echo $total_venta_externa; ?> publicados en red externa</h4>
            <p>Vehículos compartidos con tu red de vendedores.</p>
          </div>
          <div class="f-action"><a href="modules/vehiculos/vehiculos.php?tab=venta_externa" class="btn-v3-link">Ver</a></div>
        </div>



      </div>
    </div>

    <!-- Right Widgets -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
      
      <!-- Cumpleaños -->
      <div class="bento-card">
        <div class="b-header-line">
          <h3><i class="fa-solid fa-cake-candles" style="color:#f59e0b;"></i> Próximos Cumpleaños</h3>
        </div>
        <div class="bento-feed">
          <?php if (empty($cumples)): ?>
            <p class="text-muted" style="text-align:center; padding: 20px 0;">No hay cumpleaños próximos.</p>
          <?php else: ?>
            <?php foreach (array_slice($cumples, 0, 3) as $c): 
               $f = new DateTime($c['prox_cumple']);
               $diffDays = (new DateTime())->diff($f)->days;
            ?>
            <div class="feed-item bg-highlight" style="padding: 12px; gap: 12px;">
              <div class="f-icon bg-cake" style="width: 36px; height: 36px; font-size:1rem;">🎂</div>
              <div class="f-content">
                <h4 style="font-size:0.95rem; margin-bottom:2px;"><?php echo htmlspecialchars(ucwords($c['nombre_completo'])); ?></h4>
                <p style="font-size:0.8rem;">En <?php echo $diffDays; ?> días (<?php echo $f->format('d/m'); ?>)</p>
              </div>
              <div class="f-action">
                <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $c['telefono']); ?>" target="_blank" class="btn-v3-link wpp" style="padding: 6px 10px;"><i class="fa-brands fa-whatsapp"></i></a>
              </div>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Financial Widget -->
      <div class="bento-card">
      <div class="b-header-line">
        <h3><i class="fa-solid fa-vault text-emerald"></i> Finanzas (Cuotas)</h3>
      </div>
      
      <div class="bento-finance">
        <div class="finance-block">
          <div class="fin-label">COBRADAS (ÚLT. 30 DÍAS)</div>
          <div class="fin-value c-emerald"><?php echo $cuotas_pag_c; ?> <span class="fin-sub">pagos</span></div>
          <div class="fin-amount">U$S <?php echo number_format($cuotas_pag_usd, 0, ',', '.'); ?></div>
          <div class="fin-ars">$ <?php echo number_format($cuotas_pag_usd * $dolar_blue, 0, ',', '.'); ?> ARS</div>
        </div>

        <div class="fin-divider"></div>

        <div class="finance-block">
          <div class="fin-label">PENDIENTES (EN LA CALLE)</div>
          <div class="fin-value c-rose"><?php echo $cuotas_pend_c; ?> <span class="fin-sub">pagos</span></div>
          <div class="fin-amount">U$S <?php echo number_format($cuotas_pend_usd, 0, ',', '.'); ?></div>
          <div class="fin-ars">$ <?php echo number_format($cuotas_pend_usd * $dolar_blue, 0, ',', '.'); ?> ARS</div>
        </div>
      </div>
      </div>
    </div>

  </div>
</div>

<script>
  (function() {
    // Hace clickeables las tarjetas con data-href
    document.addEventListener('click', function(ev) {
      const card = ev.target.closest('.bento-card.interactive, .stat-card, .kpi-card, .info-item, .info-card, .mini-card.interactive');
      if (!card) return;
      const href = card.getAttribute('data-href');
      if (!href) return;
      // Evita abrir si se clickeó un botón/link interno
      if (ev.target.closest('a, button')) return;
      window.location.href = href;
    });

    // Accesibilidad: Enter/Space también navegan
    document.querySelectorAll('.bento-card.interactive, .stat-card, .kpi-card, .info-item, .info-card, .mini-card.interactive').forEach(el => {
      if (el.getAttribute('data-href')) {
        el.setAttribute('role', 'button');
        el.setAttribute('tabindex', '0');
        el.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            const href = el.getAttribute('data-href');
            if (href) window.location.href = href;
          }
        });
      }
    });
  })();
</script>

<?php include 'includes/footer.php'; ?>