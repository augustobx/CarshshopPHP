<?php
// Helper para marcar activo según la URL actual (si no existe ya)
if (!function_exists('is_active')) {
  function is_active($path)
  {
    $cur = strtok($_SERVER['REQUEST_URI'], '?');
    return strpos($cur, $path) !== false ? ' active' : '';
  }
}
?>
<aside class="sidebar">
  <div class="sidebar-header" style="<?= (!empty($__bg_image) && file_exists(__DIR__ . '/../' . $__bg_image)) ? 'justify-content: center;' : '' ?>">
    <?php if (!empty($__bg_image) && file_exists(__DIR__ . '/../' . $__bg_image)): ?>
      <img src="<?= rtrim(BASE_URL,'/') . '/' . $__bg_image ?>" alt="Logo" style="max-width: 100%; max-height: 55px; object-fit: contain;">
    <?php else: ?>
      <span class="brand-icon"><i class="fa-solid fa-car-side"></i></span>
      <h3 class="brand-name">CarsShop</h3>
    <?php endif; ?>
  </div>

  <!-- Buscador de navegación REAL -->

  <nav class="sidebar-nav">
    <ul id="sidebar-menu">
      <li data-label="dashboard inicio home">
        <a class="nav-link<?= is_active('/index.php'); ?>" href="<?php echo BASE_URL; ?>index.php">
          <span class="icon"><i class="fa-solid fa-chart-pie"></i></span>
          <span class="label">Dashboard</span>
        </a>
      </li>
      <li data-label="vehiculos autos flota">
        <a class="nav-link<?= is_active('/modules/vehiculos/'); ?>" href="<?php echo BASE_URL; ?>modules/vehiculos/vehiculos.php?tab=listos">
          <span class="icon"><i class="fa-solid fa-car"></i></span>
          <span class="label">Vehículos</span>
        </a>
      </li>
      <li data-label="clientes personas compradores">
        <a class="nav-link<?= is_active('/modules/clientes/'); ?>" href="<?php echo BASE_URL; ?>modules/clientes/clientes.php">
          <span class="icon"><i class="fa-solid fa-users"></i></span>
          <span class="label">Clientes</span>
        </a>
      </li>
      <li data-label="ventas operaciones">
        <a class="nav-link<?= is_active('/modules/ventas/'); ?>" href="<?php echo BASE_URL; ?>modules/ventas/index.php">
          <span class="icon"><i class="fa-solid fa-handshake"></i></span>
          <span class="label">Ventas</span>
        </a>
      </li>
      <li data-label="prestamos creditos financiacion">
        <a class="nav-link<?= is_active('/modules/prestamos/'); ?>" href="<?php echo BASE_URL; ?>modules/prestamos/index.php">
          <span class="icon"><i class="fa-solid fa-hand-holding-dollar"></i></span>
          <span class="label">Préstamos</span>
        </a>
      </li>
      <li data-label="cuotas cobros pagos sistema">
        <a class="nav-link<?= is_active('/modules/cuotas/'); ?>" href="<?php echo BASE_URL; ?>modules/cuotas/index.php">
          <span class="icon"><i class="fa-solid fa-calendar-check text-emerald"></i></span>
          <span class="label">Sistema de Cuotas</span>
        </a>
      </li>
      <li data-label="consignacion venta externa vendedores externos">
        <a class="nav-link<?= is_active('/modules/consignaciones/'); ?>" href="<?php echo BASE_URL; ?>modules/consignaciones/consignaciones.php">
          <span class="icon"><i class="fa-solid fa-truck-ramp-box"></i></span>
          <span class="label">Consignación</span>
        </a>
      </li>
      <li data-label="vendedores externos">
        <a class="nav-link<?= is_active('/modules/vendedores_externos/'); ?>" href="<?php echo BASE_URL; ?>modules/vendedores_externos/vendedores_externos.php">
          <span class="icon"><i class="fa-solid fa-users-line"></i></span>
          <span class="label">Vendedores Externos</span>
        </a>
      </li>
      <li data-label="caja reportes informes">
        <a class="nav-link<?= is_active('/modules/caja/'); ?>" href="<?php echo BASE_URL; ?>modules/caja/index.php">
          <span class="icon"><i class="fa-solid fa-file-invoice-dollar"></i></span>
          <span class="label">Caja</span>
        </a>
      </li>
    </ul>
  </nav>

  <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Admin'): ?>
    <div class="sidebar-section-title">Administración</div>
    <nav class="sidebar-nav sidebar-admin-nav">
      <ul id="sidebar-admin">
        <li data-label="usuarios administracion">
          <a class="nav-link<?= is_active('/modules/usuarios/'); ?>" href="<?php echo BASE_URL; ?>modules/usuarios/usuarios.php">
            <span class="icon"><i class="fa-solid fa-user-gear"></i></span>
            <span class="label">Usuarios</span>
          </a>
        </li>
        <li data-label="configuracion ajustes">
          <a class="nav-link<?= is_active('/configuracion.php'); ?>" href="<?php echo BASE_URL; ?>configuracion.php">
            <span class="icon"><i class="fa-solid fa-gear"></i></span>
            <span class="label">Configuración</span>
          </a>
        </li>
        <!-- NUEVO: Tutoriales debajo de Configuración -->
        <li data-label="tutoriales videos capacitacion ayuda">
          <a class="nav-link<?= is_active('/modules/tutoriales/'); ?>" href="<?php echo BASE_URL; ?>modules/tutoriales/tutoriales.php">
            <span class="icon"><i class="fa-solid fa-graduation-cap"></i></span>
            <span class="label">Tutoriales</span>
          </a>
        </li>
      </ul>
    </nav>
  <?php endif; ?>

  <div class="logout-section">
    <a class="nav-link logout" href="<?php echo BASE_URL; ?>logout.php">
      <span class="icon"><i class="fa-solid fa-right-from-bracket"></i></span>
      <span class="label">Cerrar Sesión</span>
    </a>
  </div>
</aside>

<script>
  (function() {
    // --- Toggle colapso sidebar (persistente)
    const btn = document.getElementById('btnNavToggle');
    const wrapper = document.getElementById('layoutWrapper');
    if (btn && wrapper) {
      const key = 'sidebarCollapsed';
      if (localStorage.getItem(key) === '1') wrapper.classList.add('collapsed');
      btn.addEventListener('click', () => {
        wrapper.classList.toggle('collapsed');
        localStorage.setItem(key, wrapper.classList.contains('collapsed') ? '1' : '0');
      });
    }
  })();
</script>
