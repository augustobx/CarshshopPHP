<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) {
  header('Location: ../../login.php');
  exit();
}

include '../../includes/header.php';
?>
<div class="page-header" style="border-bottom: none; margin-bottom: 24px;">
  <h1 style="font-size: 2rem; font-weight: 800; color: #0f172a;"><i class="fa-solid fa-hand-holding-dollar text-emerald"></i> Préstamos y Planes de Cuotas</h1>
  <div class="actions">
    <a href="prestamo_registrar.php" class="btn-v3-primary">
      <i class="fa-solid fa-plus"></i> Generar Plan
    </a>
  </div>
</div>

<?php if (isset($_SESSION['flash_ok'])): ?>
  <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $_SESSION['flash_ok']; unset($_SESSION['flash_ok']); ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['flash_error'])): ?>
  <div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?></div>
<?php endif; ?>

<!-- FILTROS LISTADO -->
<?php 
  $dateFilter = htmlspecialchars($_GET['date_filter'] ?? 'all');
  $searchQ = htmlspecialchars($_GET['search'] ?? '');
?>
<div class="bento-card" style="margin-bottom: 20px; padding: 16px 20px;">
  <form method="GET" action="index.php" class="row g-3 align-items-end">
    <div class="col-md-3">
      <label class="form-label" style="font-size: 13px; color: #555; font-weight: 600;">Fecha Creado</label>
      <select name="date_filter" class="form-select" onchange="this.form.submit()">
        <option value="all" <?= $dateFilter === 'all' ? 'selected' : '' ?>>Todas las fechas</option>
        <option value="today" <?= $dateFilter === 'today' ? 'selected' : '' ?>>Hoy</option>
        <option value="week" <?= $dateFilter === 'week' ? 'selected' : '' ?>>Esta Semana</option>
        <option value="month" <?= $dateFilter === 'month' ? 'selected' : '' ?>>Este Mes</option>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label" style="font-size: 13px; color: #555; font-weight: 600;">Buscar Cliente o ID</label>
      <input type="text" name="search" class="form-control" placeholder="Ej. Juan Perez, 15..." value="<?= $searchQ ?>">
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn-v3-primary" style="width: 100%; justify-content:center;"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
    </div>
  </form>
</div>

<div class="bento-card" style="padding: 24px;">
  <div class="table-responsive" style="overflow:auto; border-radius:12px; border:1px solid transparent;">
    <table class="table system-table align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th style="width:70px;">#</th>
          <th style="width:140px;">Fecha</th>
          <th>Cliente Beneficiario</th>
          <th style="width:120px;">Estado</th>
          <th style="width:180px;" class="text-end">Capital (ARS)</th>
          <th style="width:90px;" class="text-center">Cuotas</th>
          <th style="width:180px;" class="text-end">Valor Cuota (ARS)</th>
          <th class="text-center" style="width:140px;">Ver Cuotas</th>
        </tr>
      </thead>
      <tbody>
        <?php
        // Trae info de prestamos
        $sql = "
          SELECT 
            p.id_prestamo, p.fecha_creacion, p.monto_capital_usd, p.monto_capital_ars,
            p.cantidad_cuotas, p.valor_cuota_usd, p.estado,
            c.nombre_completo AS cliente,
            (SELECT cotizacion_dolar_venta FROM ventas WHERE 1 ORDER BY id_venta DESC LIMIT 1) AS fallback_cotiz
          FROM prestamos p
          LEFT JOIN clientes c ON c.id_cliente = p.id_cliente
          WHERE 1=1
        ";

        $params = [];
        $types = "";

        if (isset($_GET['date_filter'])) {
            $df = $_GET['date_filter'];
            if ($df === 'today') {
                $sql .= " AND p.fecha_creacion = CURDATE()";
            } elseif ($df === 'week') {
                $sql .= " AND YEARWEEK(p.fecha_creacion, 1) = YEARWEEK(CURDATE(), 1)";
            } elseif ($df === 'month') {
                $sql .= " AND MONTH(p.fecha_creacion) = MONTH(CURDATE()) AND YEAR(p.fecha_creacion) = YEAR(CURDATE())";
            }
        }

        if (!empty($_GET['search'])) {
            $sq = "%" . $_GET['search'] . "%";
            $sql .= " AND (c.nombre_completo LIKE ? OR p.id_prestamo LIKE ?)";
            $params = array_merge($params, [$sq, $sq]);
            $types .= "ss";
        }

        $sql .= " ORDER BY p.id_prestamo DESC LIMIT 500";

        if (!empty($params)) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($sql);
        }

        // Obtener ultima cotizacion blue de la db (o hardcode 1200 si no hay)
        $cotiz_global = (float) get_config_value($conn, 'dolar_blue');
        if($cotiz_global <= 0) $cotiz_global = 1200;

        if ($result && $result->num_rows > 0):
          while ($row = $result->fetch_assoc()):
            $fecha    = $row['fecha_creacion'] ? date('d/m/Y', strtotime($row['fecha_creacion'])) : '';
            $estado = $row['estado'];

            $badge = $estado === 'Finalizado'
              ? '<span class="v3-badge" style="background:rgba(16,185,129,0.1);color:#10b981;">Finalizado</span>'
              : '<span class="v3-badge" style="background:rgba(245,158,11,0.1);color:#f59e0b;">En Curso</span>';

            $cap_ars = (float)($row['monto_capital_ars'] ?? 0);
            $cap_usd = (float)($row['monto_capital_usd'] ?? 0);
            
            $vc_usd = (float)($row['valor_cuota_usd'] ?? 0);
            $vc_ars = 0;
            if ($vc_usd > 0) {
              $vc_ars = $vc_usd * $cotiz_global;
            }
        ?>
            <tr>
              <td><?php echo (int)$row['id_prestamo']; ?></td>
              <td><?php echo htmlspecialchars($fecha); ?></td>
              <td>
                <span style="font-weight: 600; color: #0f172a;"><i class="fa-solid fa-user text-emerald" style="margin-right:4px;"></i> <?php echo htmlspecialchars($row['cliente'] ?? '-'); ?></span>
              </td>
              <td><?php echo $badge; ?></td>
              <td class="text-end">
                <strong><?php echo $cap_ars>0 ? fmt_ars($cap_ars) : '—'; ?></strong>
                <?php if ($cap_usd > 0): ?>
                  <div class="text-muted small">≈ <?php echo fmt_usd($cap_usd); ?></div>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <?php echo (int)$row['cantidad_cuotas']; ?>
              </td>
              <td class="text-end">
                <?php if ($vc_ars>0): ?>
                  <strong><?php echo fmt_ars($vc_ars); ?></strong>
                  <?php if ($vc_usd > 0): ?>
                    <div class="text-muted small">≈ <?php echo fmt_usd($vc_usd); ?></div>
                  <?php endif; ?>
                <?php else: ?>
                  —
                <?php endif; ?>
              </td>
              <td class="text-center">
                <a class="btn-v3-primary" style="padding:6px 14px; font-size:13px; text-decoration:none;" href="../cuotas/index.php?tab=cuotas&origen=Prestamo&id=<?php echo (int)$row['id_prestamo']; ?>">
                  <i class="fa-solid fa-receipt"></i> Ver Cuotas
                </a>
              </td>
            </tr>
          <?php
          endwhile;
        else:
          ?>
          <tr>
            <td colspan="8" class="text-center text-muted" style="padding: 40px 0;">No hay préstamos ni planes de cuotas registrados aún.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../../includes/footer.php'; ?>
