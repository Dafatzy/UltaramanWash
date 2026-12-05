        </main>
        <footer class="uw-app-footer">
            <span>© <?= date('Y') ?> <strong>ULTRAMANWASH</strong></span>
            <span>PREMIUM CAR WASH MANAGEMENT</span>
        </footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const body = document.body;
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const close = document.querySelector('[data-sidebar-close]');
    const setMenu = (open) => {
        body.classList.toggle('uw-sidebar-open', open);
        if (toggle) toggle.setAttribute('aria-expanded', String(open));
    };
    toggle?.addEventListener('click', () => setMenu(!body.classList.contains('uw-sidebar-open')));
    close?.addEventListener('click', () => setMenu(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setMenu(false);
    });
})();
</script>
</body>
</html>
