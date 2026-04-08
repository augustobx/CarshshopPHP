<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

$id = (int)($_GET['id'] ?? $_POST['id_consignacion_agencia'] ?? 0);
if ($id <= 0) { die('Consignación inválida'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_once '../../includes/CurrencyManager.php';
  $currency = new CurrencyManager($conn);
  
  $raw_ars = $_POST['monto_ars'] ?? '';
  $raw_usd = $_POST['monto_usd'] ?? '';
  $coment  = trim($_POST['comentario'] ?? '');
  
  $norm = $currency->normalizeInput($raw_ars, $raw_usd);
  $monto = $norm['usd'];
  
  if ($monto <= 0) { header('Location: consignacion_agencia_agregar_pago.php?id='.$id.'&err=monto'); exit; }

  $stmt = $conn->prepare("INSERT INTO consignacion_agencia_pagos (id_consignacion_agencia,monto_pago_usd,comentario) VALUES (?,?,?)");
  $stmt->bind_param('ids', $id, $monto, $coment);
  if ($stmt->execute()) {
    header('Location: consignacion_agencia_pagos_listar.php?id='.$id.'&ok=1'); exit;
  }
  header('Location: consignacion_agencia_agregar_pago.php?id='.$id.'&err=db'); exit;
}

require_once '../../includes/CurrencyManager.php';
$currency = new CurrencyManager($conn);
$dolar_blue = $currency->getCotizacion();

include '../../includes/header.php';
?>
<div class="page-header"><h1><i class="fa-solid fa-money-bill-wave"></i> Pago al propietario</h1></div>
<div class="form-container">
  <form method="POST">
    <input type="hidden" name="id_consignacion_agencia" value="<?= $id ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>Monto a pagar en Dólares (USD)</label>
        <input type="number" name="monto_usd" id="monto_usd" step="0.01">
      </div>
      <div class="form-group">
        <label>Monto a pagar en Pesos (ARS)</label>
        <input type="number" name="monto_ars" id="monto_ars" step="0.01">
        <small class="text-muted">Cotización actual: $<?= number_format($dolar_blue, 0, ',', '.') ?></small>
      </div>
      <div class="form-group">
        <label>Comentario</label>
        <input type="text" name="comentario" placeholder="Ej: Adelanto, liquidación, etc.">
      </div>
    </div>
    <div class="form-actions" style="margin-top:12px">
      <button class="btn btn-primary" type="submit" id="btn_submit"><i class="fa-solid fa-save"></i> Guardar</button>
      <a class="btn" href="consignacion_agencia_pagos_listar.php?id=<?= $id ?>">Cancelar</a>
    </div>
  </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const iUsd = document.getElementById('monto_usd');
    const iArs = document.getElementById('monto_ars');
    const rBlue = <?= (float)$dolar_blue ?>;

    iUsd.addEventListener('input', () => {
        if (!iUsd.value) { iArs.value = ''; return; }
        iArs.value = (parseFloat(iUsd.value) * rBlue).toFixed(2);
    });
    iArs.addEventListener('input', () => {
        if (!iArs.value) { iUsd.value = ''; return; }
        iUsd.value = (parseFloat(iArs.value) / rBlue).toFixed(2);
    });

    // Validar en submit que haya al menos un monto válido
    document.querySelector('form').addEventListener('submit', (e) => {
        const u = parseFloat(iUsd.value||0);
        const a = parseFloat(iArs.value||0);
        if (u <= 0 && a <= 0) {
            e.preventDefault();
            alert('Debes ingresar un monto mayor a 0 en al menos una de las monedas.');
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
