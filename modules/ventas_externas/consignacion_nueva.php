<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }
include '../../includes/header.php';

?>
<div class="page-header">
    <h1><i class="fa-solid fa-plus"></i> Nueva Asignación de Consignación</h1>
</div>
<div class="form-container">
    <div class="section-header"><h2>1. Buscar Vehículo a Consignar</h2></div>
    <div class="search-container">
        <label for="buscar_vehiculo">Buscar Vehículo (Marca, Modelo, Patente)</label>
        <input type="text" id="buscar_vehiculo_consigna" placeholder="Solo se mostrarán vehículos 'Listos para Venta'..." autocomplete="off">
        <div id="vehiculo-results-consigna" class="search-results"></div>
    </div>
    <p class="mt-3">Selecciona un vehículo de la lista para ir a su ficha y completar la asignación.</p>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('buscar_vehiculo_consigna');
    const resultsContainer = document.getElementById('vehiculo-results-consigna');

    searchInput.addEventListener('input', () => {
        const term = searchInput.value;
        if (term.length < 2) {
            resultsContainer.style.display = 'none';
            return;
        }
        fetch(`../vehiculos/vehiculo_buscar.php?term=${term}`)
            .then(response => response.json())
            .then(data => {
                resultsContainer.innerHTML = '';
                if (data.length > 0) {
                    resultsContainer.style.display = 'block';
                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.classList.add('result-item');
                        div.innerHTML = `<strong>${item.marca} ${item.modelo}</strong><span>(${item.anio}) - ${item.patente}</span>`;
                        div.addEventListener('click', () => {
                            // Redirigir a la ficha del vehículo, a la pestaña de consignación
                            window.location.href = `vehiculo_editar.php?id=${item.id_vehiculo}#consignacion`;
                        });
                        resultsContainer.appendChild(div);
                    });
                } else {
                    resultsContainer.style.display = 'none';
                }
            });
    });
    document.addEventListener('click', (e) => { if (e.target !== searchInput) resultsContainer.style.display = 'none'; });
});
<?php 
include '../../includes/footer.php'; 
?>