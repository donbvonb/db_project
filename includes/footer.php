<footer class="page-footer blue-grey darken-1" style="padding-top:0">
    <div class="footer-copyright">
        <div class="container" style="width:95%">
            <?= APP_NAME ?> v<?= APP_VERSION ?> &middot; Marketing Strategy Calendar Generator
        </div>
    </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js" defer></script>
<?php if ($currentPage === 'index'): ?>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js" defer></script>
<?php endif; ?>
<script src="assets/js/app.js" defer></script>
<?php if ($currentPage === 'generate'): ?>
<script src="assets/js/generate.js" defer></script>
<?php endif; ?>
</body>
</html>
