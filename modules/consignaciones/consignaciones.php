<?php
require '../../config/db.php';
require_once '../../includes/CurrencyManager.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }
include '../../includes/header.php';

$currency = new CurrencyManager($conn);
$dolar_blue = $currency->getCotizacion();

/* Filtro rápido opcional por cliente */
$filtro_cliente = $_GET['cliente'] ?? '';

$sql = "
SELECT 
  ca.id_consignacion_agencia,
  ca.fecha_inicio,
  ca.estado,
  ca.precio_minimo_usd,
  ca.comision_porcentaje,
  c.id_cliente,
  c.nombre_completo,
  v.id_vehiculo,
  v.marca, v.modelo, v.anio, v.patente,
  COALESCE(SUM(p.monto_pago_usd),0) AS pagado_usd
FROM consignaciones_agencia ca
JOIN clientes c   ON c.id_cliente = ca.id_cliente
JOIN vehiculos v  ON v.id_vehiculo = ca.id_vehiculo
LEFT JOIN consignacion_agencia_pagos p ON p.id_consignacion_agencia = ca.id_consignacion_agencia
WHERE 1=1
";

$params = []; $types = '';
if ($filtro_cliente !== '') {
  $sql .= " AND c.id_cliente = ? ";
  $params[] = (int)$filtro_cliente; $types .= 'i';
}
$sql .= " GROUP BY ca.id_consignacion_agencia ORDER BY ca.fecha_inicio DESC";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

/* clientes para filtro */
$clients = $conn->query("SELECT id_cliente, nombre_completo FROM clientes ORDER BY nombre_completo ASC");
?>
<div class="page-header">
  <h1><i class="fa-solid fa-clipboard-list"></i> Consignación (propietarios → agencia)</h1>
  <div style="display: flex; gap: 10px;">
    <a href="consignacion_vehiculo_nuevo.php" class="btn btn-success"><i class="fa-solid fa-car-side"></i> Alta Vehículo Consignado</a>
    <a href="consignacion_nueva.php" class="btn btn-primary"><i class="fa-solid fa-link"></i> Vincular Vehículo Existente</a>
  </div>
</div>

<div class="filters-container">
  <form class="filter-form" method="GET" action="consignaciones.php">
    <div class="filter-group">
      <label for="cliente">Cliente</label>
      <select name="cliente" id="cliente">
        <option value="">— Todos —</option>
        <?php while($row = $clients->fetch_assoc()): ?>
          <option value="<?= (int)$row['id_cliente'] ?>" <?= ($filtro_cliente==$row['id_cliente']?'selected':'') ?>>
            <?= htmlspecialchars($row['nombre_completo']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="filter-actions">
      <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter"></i> Filtrar</button>
      <a class="btn" href="consignaciones.php">Limpiar</a>
    </div>
  </form>
</div>

<div class="data-container">
  <table class="system-table striped align-middle">
    <thead>
      <tr>
        <th>Vehículo</th>
        <th>Patente</th>
        <th>Propietario</th>
        <th>Inicio</th>
        <th>Precio Mín. (USD)</th>
        <th>Ganancia (Est.)</th>
        <th>A Saldar (Dueño)</th>
        <th>Pagado al Dueño</th>
        <th>Estado</th>
        <th style="width:220px">Acciones</th>
      </tr>
    </thead>
    <tbody>
    <?php if ($result->num_rows): ?>
      <?php while($r = $result->fetch_assoc()): 
        $precio = (float)$r['precio_minimo_usd'];
        $comision = (float)$r['comision_porcentaje'];
        $ganancia = ($precio * $comision) / 100;
        $aSaldar = $precio - $ganancia;
        $pagado = (float)$r['pagado_usd'];
        $restante = max(0, $aSaldar - $pagado);
      ?>
      <tr>
        <td><?= htmlspecialchars($r['marca'].' '.$r['modelo'].' ('.$r['anio'].')') ?></td>
        <td><?= htmlspecialchars($r['patente']) ?></td>
        <td><?= htmlspecialchars($r['nombre_completo']) ?></td>
        <td><?= date('d/m/Y', strtotime($r['fecha_inicio'])) ?></td>
        <td class="text-right">
          <strong class="text-dark">U$S <?= number_format($precio,2,',','.') ?></strong><br>
          <small class="text-muted">$ <?= number_format($precio * $dolar_blue, 0, ',', '.') ?> ARS</small>
        </td>
        <td class="text-right">
          <strong class="text-success">U$S <?= number_format($ganancia,2,',','.') ?></strong><br>
          <small class="text-success">$ <?= number_format($ganancia * $dolar_blue, 0, ',', '.') ?> ARS</small>
        </td>
        <td class="text-right">
          <strong class="text-warning">U$S <?= number_format($aSaldar,2,',','.') ?></strong><br>
          <small class="text-warning">$ <?= number_format($aSaldar * $dolar_blue, 0, ',', '.') ?> ARS</small>
        </td>
        <td class="text-right">
          <strong class="text-primary">U$S <?= number_format($pagado,2,',','.') ?></strong><br>
          <?php if($restante > 0 && $r['estado'] !== 'Finalizada'): ?>
            <small class="text-danger">Resta: U$S <?= number_format($restante,2,',','.') ?> ($ <?= number_format($restante * $dolar_blue, 0, ',', '.') ?> ARS)</small>
          <?php elseif($r['estado'] === 'Finalizada'): ?>
            <small class="text-muted">Finalizada</small>
          <?php else: ?>
            <small class="text-success">Saldado</small>
          <?php endif; ?>
        </td>
        <td><?= htmlspecialchars($r['estado']) ?></td>
        <td class="action-buttons">
          <a class="btn btn-sm btn-primary" href="consignacion_agencia_pagos_listar.php?id=<?= (int)$r['id_consignacion_agencia'] ?>">
            <i class="fa-solid fa-money-bill-wave"></i> Pagos
          </a>
          <?php if($r['estado'] !== 'Finalizada'): ?>
          <form method="POST" action="consignacion_agencia_finalizar.php" style="display:inline"
                onsubmit="return confirm('¿Finalizar esta consignación?');">
            <input type="hidden" name="id_consignacion_agencia" value="<?= (int)$r['id_consignacion_agencia'] ?>">
            <button class="btn btn-sm">Finalizar</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="9">No hay consignaciones activas.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include '../../includes/footer.php'; ?>
