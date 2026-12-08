    </main><!-- /.admin-content -->

    <!-- Footer -->
    <footer class="admin-footer">
        <div>
            &copy; <?= date('Y') ?> <strong>NØVA Fashion Wear</strong> &mdash; Admin Panel
        </div>
        <div>
            Powered by PHP &bull; Bootstrap 5 &bull; Chart.js
        </div>
    </footer>

</div><!-- /.admin-main -->
</div><!-- /.admin-wrapper -->

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<!-- Admin JS -->
<script src="<?= (defined('BASE_URL') ? BASE_URL : '') ?>/admin/assets/js/admin.js"></script>
</body>
</html>
