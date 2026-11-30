</div><!-- /.main-content -->
</div><!-- /.main-wrapper -->
</div><!-- /.wrapper -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<?php if (!empty($detalleVista)): ?>
<script src="<?= BASE_URL ?>assets/js/detalles.js?v=<?= filemtime(__DIR__ . '/../assets/js/detalles.js') ?>"></script>
<script src="<?= BASE_URL ?>assets/js/detalle-evidencias.js?v=<?= filemtime(__DIR__ . '/../assets/js/detalle-evidencias.js') ?>"></script>
<?php endif; ?>
<?php if (!empty($scriptExtra)) echo $scriptExtra; ?>
</body>
</html>
