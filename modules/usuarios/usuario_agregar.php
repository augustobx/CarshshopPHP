<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'Admin') { header('Location: index.php'); exit(); }
include '../../includes/header.php';

?>

<div class="page-header">
    <h1>Agregar Nuevo Usuario</h1>
</div>

<div class="form-container">
    <form action="usuario_guardar.php" method="POST">
        <div class="form-grid">
            <div class="form-group"><label for="nombre">Nombre Completo</label><input type="text" id="nombre" name="nombre" required></div>
            <div class="form-group"><label for="email">Email</label><input type="email" id="email" name="email" required></div>
            <div class="form-group"><label for="password">Contraseña</label><input type="password" id="password" name="password" required></div>
            <div class="form-group"><label for="rol">Rol</label>
                <select id="rol" name="rol" required>
                    <option value="Vendedor">Vendedor</option>
                    <option value="Admin">Admin</option>
                    <option value="RRHH">RRHH</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Guardar Usuario</button>
            <a href="usuarios.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php 
include '../../includes/footer.php'; 
?>