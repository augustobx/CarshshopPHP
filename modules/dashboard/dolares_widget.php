<?php
// modules/dashboard/dolares_widget.php
// Render minimalista que respeta el estilo del sistema (form-container, section-header, info-grid)
?>
<div id="dolares-box" class="bento-card" style="padding: 16px 20px;">
  <div class="b-header" style="margin-bottom: 12px;">
    <span><i class="fa-solid fa-dollar-sign text-emerald"></i> Cotizaciones USD</span>
  </div>
  <div id="dolares-grid" class="bento-grid-4" style="gap: 12px;"></div>
</div>
<script>
  window.BASE_URL = window.BASE_URL || '/';
</script>
<script src="<?php echo isset($BASE_URL) ? $BASE_URL : ''; ?>assets/js/dolares_widget.js?v=20251009-min"></script>
