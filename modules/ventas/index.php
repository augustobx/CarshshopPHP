<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) {
  header('Location: ../../login.php');
  exit();
}

$activeTab   = isset($_GET['tab']) ? $_GET['tab'] : 'listado';
$idVentaParam = isset($_GET['id_venta']) ? (int)$_GET['id_venta'] : 0;

include '../../includes/header.php';
?>
<div class="page-header" style="border-bottom: none; margin-bottom: 24px;">
  <h1 style="font-size: 2rem; font-weight: 800; color: #0f172a;"><i class="fa-solid fa-handshake text-indigo"></i> Ventas</h1>
  <div class="actions">
    <a href="venta_registrar.php" class="btn-v3-primary">
      <i class="fa-solid fa-plus"></i> Registrar venta
    </a>
  </div>
</div>

<?php if (isset($_GET['venta']) && $_GET['venta'] === 'success'): ?>
  <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> ¡Venta registrada con éxito!</div>
<?php elseif (isset($_GET['venta']) && $_GET['venta'] === 'error'): ?>
  <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i> No se pudo registrar la venta.</div>
<?php endif; ?>

<!-- FILTROS LISTADO VENTAS -->
<?php if ($activeTab === 'listado'): 
  $dateFilter = htmlspecialchars($_GET['date_filter'] ?? 'all');
  $searchQ = htmlspecialchars($_GET['search'] ?? '');
?>
<div class="bento-card" style="margin-bottom: 20px; padding: 16px 20px;">
  <form method="GET" action="index.php" class="row g-3 align-items-end">
    <input type="hidden" name="tab" value="listado">
    <div class="col-md-3">
      <label class="form-label" style="font-size: 13px; color: #555; font-weight: 600;">Fecha</label>
      <select name="date_filter" class="form-select" onchange="this.form.submit()">
        <option value="all" <?= $dateFilter === 'all' ? 'selected' : '' ?>>Todas las fechas</option>
        <option value="today" <?= $dateFilter === 'today' ? 'selected' : '' ?>>Hoy</option>
        <option value="week" <?= $dateFilter === 'week' ? 'selected' : '' ?>>Esta Semana</option>
        <option value="month" <?= $dateFilter === 'month' ? 'selected' : '' ?>>Este Mes</option>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label" style="font-size: 13px; color: #555; font-weight: 600;">Buscar Cliente, Vehículo o ID</label>
      <input type="text" name="search" class="form-control" placeholder="Ej. Juan Perez, Kangoo, 123..." value="<?= $searchQ ?>">
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn-v3-primary" style="width: 100%; justify-content:center;"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="bento-card" style="padding: 24px;">
  <div class="table-responsive" style="overflow:auto; border-radius:12px; border:1px solid transparent;">
    <table class="table system-table align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th style="width:70px;">#</th>
          <th style="width:140px;">Fecha</th>
          <th>Vehículo</th>
          <th>Cliente</th>
          <th style="width:120px;">Forma</th>
          <th style="width:120px;">Estado</th>
          <th style="width:160px;" class="text-end">Precio (ARS)</th>
          <th style="width:160px;" class="text-end">Ganancia (ARS)</th>
          <th style="width:80px;" class="text-center">Cuotas</th>
          <th class="text-center" style="width:140px;">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php
        // Trae info + contadores de cuotas + costos
        $sql = "
          SELECT 
            v.id_venta, v.fecha_venta, v.precio_final_usd, v.precio_final_ars, v.cotizacion_dolar_venta,
            v.forma_pago, v.cantidad_cuotas, v.valor_cuota_usd, v.estado_venta,
            ve.marca, ve.modelo, ve.patente, ve.precio_compra_ars,
            c.nombre_completo AS cliente,
            COALESCE(vc.tot,0) AS cuotas_tot,
            COALESCE(vc.pag,0) AS cuotas_pag,
            COALESCE((SELECT SUM(g.monto_ars) FROM tareas t JOIN gastos g ON g.id_tarea = t.id_tarea WHERE t.id_vehiculo = v.id_vehiculo), 0) AS param_gastos_ars
          FROM ventas v
          LEFT JOIN vehiculos ve ON ve.id_vehiculo = v.id_vehiculo
          LEFT JOIN clientes  c  ON c.id_cliente  = v.id_cliente
          LEFT JOIN (
            SELECT id_venta, COUNT(*) AS tot, SUM(estado='Pagada') AS pag
            FROM venta_cuotas
            GROUP BY id_venta
          ) vc ON vc.id_venta = v.id_venta
          WHERE 1=1
        ";

        $params = [];
        $types = "";

        if (isset($_GET['date_filter'])) {
            $df = $_GET['date_filter'];
            if ($df === 'today') {
                $sql .= " AND DATE(v.fecha_venta) = CURDATE()";
            } elseif ($df === 'week') {
                $sql .= " AND YEARWEEK(v.fecha_venta, 1) = YEARWEEK(CURDATE(), 1)";
            } elseif ($df === 'month') {
                $sql .= " AND MONTH(v.fecha_venta) = MONTH(CURDATE()) AND YEAR(v.fecha_venta) = YEAR(CURDATE())";
            }
        }

        if (!empty($_GET['search'])) {
            $sq = "%" . $_GET['search'] . "%";
            $sql .= " AND (c.nombre_completo LIKE ? OR ve.marca LIKE ? OR ve.modelo LIKE ? OR ve.patente LIKE ? OR v.id_venta LIKE ?)";
            $params = array_merge($params, [$sq, $sq, $sq, $sq, $sq]);
            $types .= "sssss";
        }

        $sql .= " ORDER BY v.fecha_venta DESC LIMIT 500";

        if (!empty($params)) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($sql);
        }

        if ($result && $result->num_rows > 0):
          while ($row = $result->fetch_assoc()):
            $vehiculo = trim(($row['marca'] ?? '') . ' ' . ($row['modelo'] ?? ''));
            $fecha    = $row['fecha_venta'] ? date('d/m/Y H:i', strtotime($row['fecha_venta'])) : '';
            $isCuotas = (strtolower($row['forma_pago'] ?? '') === 'cuotas') || ((int)$row['cuotas_tot'] > 0);
            $estado = $row['estado_venta'] ?? null;
            if (!$estado) {
              if ($isCuotas) {
                $estado = ((int)$row['cuotas_tot'] > 0 && (int)$row['cuotas_tot'] === (int)$row['cuotas_pag']) ? 'Finalizada' : 'En Proceso';
              } else {
                $estado = 'Finalizada';
              }
            }
            $badge = $estado === 'Finalizada'
              ? '<span class="v3-badge" style="background:rgba(16,185,129,0.1);color:#10b981;">Finalizada</span>'
              : '<span class="v3-badge" style="background:rgba(245,158,11,0.1);color:#f59e0b;">En Proceso</span>';

            $cot = (float)($row['cotizacion_dolar_venta'] ?? 0);
            $pf_usd = (float)($row['precio_final_usd'] ?? 0);
            $pf_ars = (float)($row['precio_final_ars'] ?? 0);
            
            if ($pf_ars <= 0 && $pf_usd > 0 && $cot > 0) $pf_ars = $pf_usd * $cot;
            if ($pf_usd <= 0 && $pf_ars > 0 && $cot > 0) $pf_usd = $pf_ars / $cot;

            $costoBase = (float)($row['precio_compra_ars'] ?? 0) + (float)($row['param_gastos_ars'] ?? 0);
            $ganancia = $pf_ars - $costoBase;
            $margenPct = $costoBase > 0 ? ($ganancia / $costoBase) * 100 : 0;
            $gananciaColor = $margenPct >= 15 ? '#10b981' : ($margenPct >= 0 ? '#f59e0b' : '#ef4444');
        ?>
            <tr>
              <td><?php echo (int)$row['id_venta']; ?></td>
              <td><?php echo htmlspecialchars($fecha); ?></td>
              <td>
                <?php echo htmlspecialchars($vehiculo ?: '-'); ?>
                <?php if (!empty($row['patente'])): ?>
                  <div class="text-muted small"><?php echo htmlspecialchars($row['patente']); ?></div>
                <?php endif; ?>
              </td>
              <td><?php echo htmlspecialchars($row['cliente'] ?? '-'); ?></td>
              <td><?php echo htmlspecialchars($row['forma_pago'] ?? '-'); ?></td>
              <td><?php echo $badge; ?></td>
              <td class="text-end">
                <strong><?php echo $pf_ars>0 ? fmt_ars($pf_ars) : '—'; ?></strong>
                <?php if ($pf_usd > 0): ?>
                  <div class="text-muted small">≈ <?php echo fmt_usd($pf_usd); ?></div>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <strong style="color: <?= $gananciaColor ?>"><?php echo fmt_ars($ganancia); ?></strong>
                <div class="text-muted small"><?php echo number_format($margenPct, 1); ?>%</div>
              </td>
              <td class="text-center">
                <?php echo $isCuotas ? ((int)$row['cantidad_cuotas'] ?: (int)$row['cuotas_tot']) : '-'; ?>
              </td>
              <td class="text-center">
                <?php if ($isCuotas): ?>
                  <a class="btn-v3-primary" style="padding:6px 14px; font-size:13px; text-decoration:none;" href="../cuotas/index.php?tab=cuotas&origen=Venta&id=<?php echo (int)$row['id_venta']; ?>">
                    <i class="fa-solid fa-receipt"></i> Ver Cuotas
                  </a>
                <?php else: ?>
                  <a class="btn-v3-secondary" style="padding:6px 14px; font-size:13px; text-decoration:none;" href="venta_detalle.php?id=<?php echo (int)$row['id_venta']; ?>">
                    <i class="fa-solid fa-eye"></i> Detalle
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php
          endwhile;
        else:
          ?>
          <tr>
            <td colspan="10" class="text-center text-muted" style="padding:40px 0;">No hay ventas registradas aún.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../../includes/footer.php'; ?>
