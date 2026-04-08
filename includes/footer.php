</main>
</div>

<!-- Scripts JS -->
<?php $base = rtrim(BASE_URL,'/'); $jsDir = __DIR__ . '/../assets/js'; ?>
<script src="<?= $base ?>/assets/js/dolar-realtime.js?v=<?= @filemtime("$jsDir/dolar-realtime.js") ?>"></script>
<script src="<?= $base ?>/assets/js/ars-live-recalc.js?v=<?= @filemtime("$jsDir/ars-live-recalc.js") ?>"></script>
<script src="<?= $base ?>/assets/js/main.js?v=<?= @filemtime("$jsDir/main.js") ?>"></script>
<script src="<?= $base ?>/assets/js/autoconversion_tareas.js?v=<?= @filemtime("$jsDir/autoconversion_tareas.js") ?>"></script>
<script src="<?= $base ?>/assets/js/dolar-shim.min.js?v=<?= @filemtime("$jsDir/dolar-shim.min.js") ?>"></script>

</body>

</html>
