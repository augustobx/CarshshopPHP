<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }
include '../../includes/header.php';
?>
<div class="page-header"><h1>Agregar Nuevo Vendedor Externo</h1></div>
<div class="form-container">
    <form action="vendedor_externo_guardar.php" method="POST">
        <div class="form-grid">
            <div class="form-group"><label for="nombre_completo">Nombre del Contacto</label><input type="text" id="nombre_completo" name="nombre_completo" required></div>
            <div class="form-group"><label for="nombre_concesionaria">Nombre de la Concesionaria</label><input type="text" id="nombre_concesionaria" name="nombre_concesionaria"></div>
            <div class="form-group"><label for="dni">DNI del Contacto</label><input type="text" id="dni" name="dni"></div>
            <div class="form-group"><label for="telefono">Teléfono</label><input type="tel" id="telefono" name="telefono"></div>
            <div class="form-group"><label for="email_contacto">Email de Contacto</label><input type="email" id="email_contacto" name="email_contacto"></div>
        </div>
        <div class="form-group"><label for="direccion">Dirección</label><textarea id="direccion" name="direccion" rows="3"></textarea></div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Guardar Vendedor</button>
            <a href="vendedores_externos.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>
<?php 
include '../../includes/footer.php'; 
?>