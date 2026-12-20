    <footer class="app-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <strong>AGRI STORE</strong> — Hệ thống Quản lý Cửa hàng Vật tư Nông nghiệp (POS & Kho FEFO)
        </div>
        <div>
            Phiên bản 1.0 · <?= e(date('d/m/Y')) ?>
        </div>
    </footer>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= e(asset('assets/js/app.js') . '?v=' . filemtime(__DIR__ . '/../../../public/assets/js/app.js')) ?>"></script>
<?php if (!empty($pageScripts)): ?>
    <?= $pageScripts ?>
<?php endif; ?>
</body>
</html>
