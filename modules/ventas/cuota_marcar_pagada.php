<?php
require '../../config/db.php';
header('Content-Type: application/json; charset=utf-8');

// Seguridad
if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['status'=>'error','message'=>'No autorizado']);
    exit();
}

function fint($v){ return (int)$v; }

$id_cuota = isset($_POST['id_cuota']) ? fint($_POST['id_cuota']) : 0;
$pagada   = isset($_POST['pagada']) ? fint($_POST['pagada']) : 0;

if ($id_cuota <= 0) {
    echo json_encode(['status'=>'error','message'=>'id_cuota inválido']);
    exit();
}

try {
    // Traer la cuota para conocer id_venta (y validar existencia)
    $stmt = $conn->prepare("SELECT id_venta FROM venta_cuotas WHERE id_cuota = ?");
    $stmt->bind_param("i", $id_cuota);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if (!$row) {
        echo json_encode(['status'=>'error','message'=>'Cuota no encontrada']);
        exit();
    }
    $id_venta = (int)$row['id_venta'];

    $conn->begin_transaction();

    // Marcar / desmarcar
    if ($pagada) {
        $stmtU = $conn->prepare("UPDATE venta_cuotas SET estado='Pagada', fecha_pago=NOW() WHERE id_cuota=?");
    } else {
        $stmtU = $conn->prepare("UPDATE venta_cuotas SET estado='Pendiente', fecha_pago=NULL WHERE id_cuota=?");
    }
    $stmtU->bind_param("i", $id_cuota);
    if (!$stmtU->execute()) throw new Exception("No se pudo actualizar la cuota");
    $stmtU->close();

    // Recalcular estado global de la venta (¿todas pagadas?)
    $stmtC = $conn->prepare("SELECT COUNT(*) AS tot, SUM(estado='Pagada') AS pag FROM venta_cuotas WHERE id_venta=?");
    $stmtC->bind_param("i", $id_venta);
    $stmtC->execute();
    $rc = $stmtC->get_result()->fetch_assoc();
    $stmtC->close();

    $tot = (int)($rc['tot'] ?? 0);
    $pag = (int)($rc['pag'] ?? 0);
    $allPaid = ($tot > 0 && $pag === $tot);

    // Asegurar columna estado_venta si no existe (no rompe si ya existe)
    $colExists = false;
    $qryCol = $conn->prepare("
        SELECT 1 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
          AND TABLE_NAME = 'ventas' 
          AND COLUMN_NAME = 'estado_venta'
        LIMIT 1
    ");
    $qryCol->execute();
    $colExists = (bool)$qryCol->get_result()->fetch_row();
    $qryCol->close();

    if (!$colExists) {
        // Crear columna con default 'En Proceso'
        $conn->query("ALTER TABLE ventas ADD COLUMN estado_venta ENUM('En Proceso','Finalizada') NOT NULL DEFAULT 'En Proceso'");
        // ignoramos errores si ya existe por condición de carrera
    }

    // Actualizar estado de venta según cuotas
    $nuevoEstado = $allPaid ? 'Finalizada' : 'En Proceso';
    $stmtV = $conn->prepare("UPDATE ventas SET estado_venta=? WHERE id_venta=?");
    $stmtV->bind_param("si", $nuevoEstado, $id_venta);
    if (!$stmtV->execute()) throw new Exception("No se pudo actualizar estado de la venta");
    $stmtV->close();

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'id_venta' => $id_venta,
        'resumen' => [
            'total_cuotas' => $tot,
            'pagadas'      => $pag,
            'pendientes'   => max(0, $tot - $pag),
            'estado_venta' => $nuevoEstado
        ]
    ]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
