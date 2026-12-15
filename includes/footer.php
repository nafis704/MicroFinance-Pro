        </main>
        <footer class="bg-white border-top py-3 px-4 text-muted small d-flex flex-wrap justify-content-between align-items-center">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &mdash; CSE 315 Group 08</span>
            <span>Offline-First PWA &bull; RAD Process Model</span>
        </footer>
    </div>
</div>

<!-- Global Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index: 1090;"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/indexeddb.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/offline-sync.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
