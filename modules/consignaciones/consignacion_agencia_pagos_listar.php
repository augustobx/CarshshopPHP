<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { die('Consignación inválida'); }

$head = $conn->prepare("
  SELECT ca.id_consignacion_agencia, ca.precio_minimo_usd, ca.comision_porcentaje, ca.estado, ca.fecha_inicio,
         v.marca, v.modelo, v.anio, v.patente,
         c.nombre_completo
  FROM consignaciones_agencia ca
  JOIN vehiculos v ON v.id_vehiculo = ca.id_vehiculo
  JOIN clientes  c ON c.id_cliente  = ca.id_cliente
  WHERE ca.id_consignacion_agencia=?
");
$head->bind_param('i', $id); $head->execute(); $hres = $head->get_result();
if (!$hres->num_rows) { die('No encontrada'); }
$h = $hres->fetch_assoc();

$pag = $conn->prepare("SELECT * FROM consignacion_agencia_pagos WHERE id_consignacion_agencia=? ORDER BY fecha_pago DESC");
$pag->bind_param('i', $id); $pag->execute(); $pres = $pag->get_result();

$sum = 0; foreach($pres as $_r) { $sum += (float)$_r['monto_pago_usd']; }
$pres->data_seek(0);

$precio = (float)$h['precio_minimo_usd'];
$comision = (float)$h['comision_porcentaje'];
$ganancia = ($precio * $comision) / 100;
$aSaldar = $precio - $ganancia;
$restante = max(0, $aSaldar - $sum);

require_once '../../includes/CurrencyManager.php';
$currency = new CurrencyManager($conn);
$dolar_blue = $currency->getCotizacion();

include '../../includes/header.php';
?>
<div class="page-header">
  <h1><i class="fa-solid fa-receipt"></i> Pagos al propietario</h1>
  <a class="btn btn-primary" href="consignacion_agencia_agregar_pago.php?id=<?= $id ?>"><i class="fa-solid fa-plus"></i> Nuevo pago</a>
</div>

<div class="card">
  <div class="card-header"><strong>Consignación</strong></div>
  <div class="card-body">
    <div><strong>Vehículo:</strong> <?= htmlspecialchars($h['marca'].' '.$h['modelo'].' ('.$h['anio'].') — '.$h['patente']) ?></div>
    <div><strong>Propietario:</strong> <?= htmlspecialchars($h['nombre_completo']) ?></div>
    <div><strong>Inicio:</strong> <?= date('d/m/Y', strtotime($h['fecha_inicio'])) ?></div>
    
    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px dashed #ccc;">
        <div>
            <strong>Precio de Venta/Mínimo:</strong> 
            U$S <?= number_format($precio,2,',','.') ?> <small class="text-muted">($ <?= number_format($precio * $dolar_blue, 0, ',', '.') ?> ARS)</small>
        </div>
        <div>
            <strong>Comisión Agencia:</strong> <?= number_format($comision,2,',','.') ?>% 
            <strong class="text-success">(+ U$S <?= number_format($ganancia,2,',','.') ?> | $ <?= number_format($ganancia * $dolar_blue, 0, ',', '.') ?> ARS)</strong>
        </div>
        <div style="margin-top: 6px;">
            <strong>A Saldar al Dueño:</strong> 
            <span class="text-warning fw-bold">U$S <?= number_format($aSaldar,2,',','.') ?></span>
            <small class="text-warning">($ <?= number_format($aSaldar * $dolar_blue, 0, ',', '.') ?> ARS)</small>
        </div>
        <div>
            <strong>Monto Pagado:</strong> 
            <span class="text-primary fw-bold">U$S <?= number_format($sum,2,',','.') ?></span>
            <small class="text-primary">($ <?= number_format($sum * $dolar_blue, 0, ',', '.') ?> ARS)</small>
        </div>
        <div style="margin-top: 6px; font-size: 1.1em;">
            <strong>Deuda Restante:</strong> 
            <span class="<?= $restante > 0 ? 'text-danger' : 'text-success' ?> fw-bold">U$S <?= number_format($restante,2,',','.') ?></span>
            <small class="<?= $restante > 0 ? 'text-danger' : 'text-success' ?>">($ <?= number_format($restante * $dolar_blue, 0, ',', '.') ?> ARS)</small>
        </div>
    </div>
    
    <div style="margin-top: 12px; padding-top: 12px; border-top: 1px dashed #ccc;">
        <strong>Estado:</strong> <?= htmlspecialchars($h['estado']) ?>
    </div>
  </div>
</div>

<div class="table-wrapper" style="margin-top:12px">
  <table class="system-table striped">
    <thead>
      <tr><th>Fecha</th><th>Monto</th><th>Comentario</th></tr>
    </thead>
    <tbody>
    <?php if ($pres->num_rows): ?>
      <?php while($p = $pres->fetch_assoc()): ?>
        <tr>
          <td><?= date('d/m/Y H:i', strtotime($p['fecha_pago'])) ?></td>
          <td class="text-right">
            <strong>U$S <?= number_format($p['monto_pago_usd'],2,',','.') ?></strong><br>
            <small class="text-muted">$ <?= number_format($p['monto_pago_usd'] * $dolar_blue, 0, ',', '.') ?> ARS</small>
          </td>
          <td><?= htmlspecialchars($p['comentario'] ?? '') ?></td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="3">Sin pagos registrados.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include '../../includes/footer.php'; ?>
