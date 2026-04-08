<?php
require '../../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['status'=>'error','message'=>'No autorizado']); exit();
}

$id_cuota = isset($_POST['id_cuota']) ? (int)$_POST['id_cuota'] : 0;
$action   = isset($_POST['action']) ? strtolower(trim($_POST['action'])) : '';
$tipo     = isset($_POST['tipo']) ? trim($_POST['tipo']) : 'Venta';

if ($id_cuota <= 0 || ($action !== 'pagar' && $action !== 'pendiente')) {
    echo json_encode(['status'=>'error','message'=>'Parámetros inválidos']); exit();
}

if ($tipo === 'Prestamo') {
    // ======== LÓGICA PARA PRÉSTAMOS ========
    $stmtQ = $conn->prepare("SELECT id_prestamo FROM prestamo_cuotas WHERE id_cuota = ?");
    $stmtQ->bind_param("i", $id_cuota);
    $stmtQ->execute();
    $row = $stmtQ->get_result()->fetch_assoc();
    $stmtQ->close();

    if (!$row) {
        echo json_encode(['status'=>'error','message'=>'Cuota de préstamo no encontrada']); exit();
    }
    $id_origen = (int)$row['id_prestamo'];

    try {
        $conn->begin_transaction();

        if ($action === 'pagar') {
            $sql = "UPDATE prestamo_cuotas SET estado='Pagada', fecha_pago=NOW() WHERE id_cuota=?";
        } else {
            $sql = "UPDATE prestamo_cuotas SET estado='Pendiente', fecha_pago=NULL WHERE id_cuota=?";
        }
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_cuota);
        if (!$stmt->execute()) throw new Exception("No se pudo actualizar la cuota de préstamo");
        $stmt->close();

        // Recalcular estado global del préstamo
        $stmtC = $conn->prepare("SELECT COUNT(*) AS tot, SUM(estado='Pagada') AS pag FROM prestamo_cuotas WHERE id_prestamo=?");
        $stmtC->bind_param("i", $id_origen);
        $stmtC->execute();
        $rc = $stmtC->get_result()->fetch_assoc();
        $stmtC->close();

        $tot = (int)($rc['tot'] ?? 0);
        $pag = (int)($rc['pag'] ?? 0);
        $allPaid = ($tot > 0 && $pag === $tot);

        $nuevoEstado = $allPaid ? 'Finalizado' : 'En curso';
        $stmtV = $conn->prepare("UPDATE prestamos SET estado=? WHERE id_prestamo=?");
        $stmtV->bind_param("si", $nuevoEstado, $id_origen);
        if (!$stmtV->execute()) throw new Exception("No se pudo actualizar estado del préstamo");
        $stmtV->close();

        $conn->commit();
        echo json_encode(['status'=>'success']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['status'=>'error','message'=> $e->getMessage()]);
    }

} else {
    // ======== LÓGICA PARA VENTAS ========
    $stmtQ = $conn->prepare("SELECT id_venta FROM venta_cuotas WHERE id_cuota = ?");
    $stmtQ->bind_param("i", $id_cuota);
    $stmtQ->execute();
    $row = $stmtQ->get_result()->fetch_assoc();
    $stmtQ->close();

    if (!$row) {
        echo json_encode(['status'=>'error','message'=>'Cuota de venta no encontrada']); exit();
    }
    $id_origen = (int)$row['id_venta'];

    try {
        $conn->begin_transaction();

        if ($action === 'pagar') {
            $sql = "UPDATE venta_cuotas SET estado='Pagada', fecha_pago=NOW() WHERE id_cuota=?";
        } else {
            $sql = "UPDATE venta_cuotas SET estado='Pendiente', fecha_pago=NULL WHERE id_cuota=?";
        }
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_cuota);
        if (!$stmt->execute()) throw new Exception("No se pudo actualizar la cuota");
        $stmt->close();

        $stmtC = $conn->prepare("SELECT COUNT(*) AS tot, SUM(estado='Pagada') AS pag FROM venta_cuotas WHERE id_venta=?");
        $stmtC->bind_param("i", $id_origen);
        $stmtC->execute();
        $rc = $stmtC->get_result()->fetch_assoc();
        $stmtC->close();

        $tot = (int)($rc['tot'] ?? 0);
        $pag = (int)($rc['pag'] ?? 0);
        $allPaid = ($tot > 0 && $pag === $tot);

        $nuevoEstado = $allPaid ? 'Finalizada' : 'En curso';
        $stmtV = $conn->prepare("UPDATE ventas SET estado_venta=? WHERE id_venta=?");
        $stmtV->bind_param("si", $nuevoEstado, $id_origen);
        if (!$stmtV->execute()) throw new Exception("No se pudo actualizar estado de la venta");
        $stmtV->close();

        $conn->commit();
        echo json_encode(['status'=>'success']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['status'=>'error','message'=> $e->getMessage()]);
    }
}
