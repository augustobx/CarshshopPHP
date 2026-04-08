<?php
require '../../config/db.php';
// Seguridad
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../login.php');
    exit();
}

include '../../includes/header.php';

?>

<div class="page-header" style="border-bottom: none; margin-bottom: 24px;">
    <h1 style="font-size: 2rem; font-weight: 800; color: #0f172a;"><i class="fa-solid fa-user-plus text-indigo"></i> Agregar Nuevo Cliente</h1>
</div>

<div class="bento-card" style="padding: 24px; max-width: 800px; margin: 0 auto;">
    <form action="cliente_guardar.php" method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label for="nombre_completo">Nombre Completo</label>
                <input type="text" id="nombre_completo" name="nombre_completo" required>
            </div>
            <div class="form-group">
                <label for="dni">DNI</label>
                <input type="text" id="dni" name="dni" value="0" required>
            </div>
            <div class="form-group">
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono">
            </div>
            <div class="form-group">
                <label for="fecha_nacimiento">Fecha de nacimiento</label>
                <input type="date" id="fecha_nacimiento" name="fecha_nacimiento">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email">
            </div>
        </div>
        <div class="form-group" style="grid-column: 1 / -1; margin-top: 16px;">
            <label for="domicilio">Domicilio</label>
            <textarea id="domicilio" name="domicilio" rows="3"></textarea>
        </div>
        <div class="form-group" style="grid-column: 1 / -1; margin-top: 16px;">
            <label for="comentarios">Comentarios</label>
            <textarea id="comentarios" name="comentarios" rows="3"></textarea>
        </div>
        <div class="form-actions" style="margin-top: 24px; display: flex; gap: 12px; align-items: center;">
            <button type="submit" class="btn-v3-primary"><i class="fa-solid fa-save"></i> Guardar Cliente</button>
            <a href="clientes.php" class="btn-v3-link">Cancelar</a>
        </div>
    </form>
</div>

<?php
$conn->close();
include '../../includes/footer.php';
?>