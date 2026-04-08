<?php
require '../../config/db.php';

if (!isset($_SESSION['id_usuario'])) {
    die("Acceso denegado.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_consignacion = (int)($_POST['id_consignacion'] ?? 0);

    if ($id_consignacion > 0) {
        $conn->begin_transaction();
        try {
            // Obtener el id_vehiculo antes de actualizar
            $sql_get_vehiculo = "SELECT id_vehiculo FROM consignaciones WHERE id_consignacion = ?";
            $stmt_get = $conn->prepare($sql_get_vehiculo);
            $stmt_get->bind_param("i", $id_consignacion);
            $stmt_get->execute();
            $id_vehiculo = $stmt_get->get_result()->fetch_assoc()['id_vehiculo'];
            $stmt_get->close();

            if ($id_vehiculo) {
                // 1. FINALIZAR LA CONSIGNACIÓN
                $sql_consignacion = "UPDATE consignaciones SET estado_consignacion = 'Finalizada', fecha_devolucion = NOW() WHERE id_consignacion = ?";
                $stmt_consignacion = $conn->prepare($sql_consignacion);
                $stmt_consignacion->bind_param("i", $id_consignacion);
                $stmt_consignacion->execute();
                $stmt_consignacion->close();

                // 2. DEVOLVER EL VEHÍCULO A "LISTO PARA VENTA"
                $sql_vehiculo = "UPDATE vehiculos SET estado = 'Listo para Venta' WHERE id_vehiculo = ?";
                $stmt_vehiculo = $conn->prepare($sql_vehiculo);
                $stmt_vehiculo->bind_param("i", $id_vehiculo);
                $stmt_vehiculo->execute();
                $stmt_vehiculo->close();

                $conn->commit();
                header('Location: consignaciones.php?status=returned');
            } else {
                throw new Exception("No se encontró el vehículo asociado a la consignación.");
            }
        } catch (Exception $e) {
            $conn->rollback();
            die("Error al finalizar la consignación: " . $e->getMessage());
        }
    }
    $conn->close();
}
?>