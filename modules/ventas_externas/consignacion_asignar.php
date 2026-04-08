<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { die("Acceso denegado."); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_vehiculo = (int)($_POST['id_vehiculo'] ?? 0);
    $id_vendedor_ext = (int)($_POST['id_vendedor_ext'] ?? 0);
    $precio_consignacion_usd = (float)($_POST['precio_consignacion_usd'] ?? 0);
    $primer_pago_usd = (float)($_POST['primer_pago_usd'] ?? 0);

    if ($id_vehiculo > 0 && $id_vendedor_ext > 0 && $precio_consignacion_usd > 0) {
        $conn->begin_transaction();
        try {
            // 1. CREAR LA CONSIGNACIÓN
            $sql_consignacion = "INSERT INTO consignaciones (id_vehiculo, id_vendedor_ext, precio_consignacion_usd) VALUES (?, ?, ?)";
            $stmt_consignacion = $conn->prepare($sql_consignacion);
            $stmt_consignacion->bind_param("iid", $id_vehiculo, $id_vendedor_ext, $precio_consignacion_usd);
            $stmt_consignacion->execute();
            $id_consignacion = $stmt_consignacion->insert_id; // Obtenemos el ID de la nueva consignación
            $stmt_consignacion->close();

            // 2. REGISTRAR EL PRIMER PAGO (SI LO HUBIERA)
            if ($primer_pago_usd > 0) {
                $sql_pago = "INSERT INTO consignacion_pagos (id_consignacion, monto_pago_usd, comentario) VALUES (?, ?, 'Pago inicial')";
                $stmt_pago = $conn->prepare($sql_pago);
                $stmt_pago->bind_param("id", $id_consignacion, $primer_pago_usd);
                $stmt_pago->execute();
                $stmt_pago->close();
            }

            // 3. ACTUALIZAR EL ESTADO DEL VEHÍCULO
            $sql_vehiculo = "UPDATE vehiculos SET estado = 'En Consignación' WHERE id_vehiculo = ?";
            $stmt_vehiculo = $conn->prepare($sql_vehiculo);
            $stmt_vehiculo->bind_param("i", $id_vehiculo);
            $stmt_vehiculo->execute();
            $stmt_vehiculo->close();
            
            $conn->commit();
            header('Location: ../vehiculos/vehiculo_editar.php?id=' . $id_vehiculo . '#consignacion');
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            die("Error al asignar el vehículo: " . $e->getMessage());
        }
    } else { die("Datos incompletos."); }
    $conn->close();
}
?>