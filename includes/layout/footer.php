            </main>
            <footer class="footer">
                <div class="container-fluid">
                    <div class="copyright ml-auto mr-auto">
                        Aplikasi Pengelolaan Laundry &middot; Template Atlantis Lite oleh <a href="https://www.themekita.com" target="_blank" rel="noopener noreferrer">ThemeKita</a>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <script src="../assets/js/core/jquery.3.2.1.min.js"></script>
    <script src="../assets/js/core/popper.min.js"></script>
    <script src="../assets/js/core/bootstrap.min.js"></script>
    <script src="../assets/js/plugin/jquery-ui-1.12.1.custom/jquery-ui.min.js"></script>
    <script src="../assets/js/plugin/jquery-ui-touch-punch/jquery.ui.touch-punch.min.js"></script>
    <script src="../assets/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js"></script>
    <script src="../assets/js/plugin/datatables/datatables.min.js"></script>
    <script src="../assets/js/atlantis.min.js"></script>
    <script>
        $(document).ready(function() {
            if ($('#basic-datatables').length) {
                $('#basic-datatables').DataTable({
                    language: {
                        emptyTable: 'Belum ada data untuk ditampilkan.'
                    }
                });
            }

            if ($('#msg').length) {
                setTimeout(function() {
                    $('#msg').fadeOut('slow');
                }, 4000);
            }
        });
    </script>
</body>

</html>
