<script>
// Sidebar mobile drawer + desktop minimize/expand (persisted in localStorage)
(function () {
    const sidebar     = document.getElementById('sidebar');
    const overlay     = document.getElementById('sidebarOverlay');
    const mobileBtn   = document.getElementById('sidebarToggle');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    const STORAGE_KEY = 'menuqr-sidebar-collapsed';

    function openSidebar() {
        if (!sidebar || !overlay) return;
        sidebar.classList.add('open');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (!sidebar || !overlay) return;
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    function syncCollapseBtn() {
        if (!collapseBtn) return;
        const collapsed = document.body.classList.contains('sidebar-collapsed');
        collapseBtn.title = collapsed ? 'Expand sidebar' : 'Minimize sidebar';
        collapseBtn.setAttribute('aria-label', collapseBtn.title);
        collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    }

    if (mobileBtn) mobileBtn.addEventListener('click', openSidebar);
    if (overlay)   overlay.addEventListener('click', closeSidebar);

    if (collapseBtn) {
        syncCollapseBtn();
        collapseBtn.addEventListener('click', function () {
            const collapsed = document.body.classList.toggle('sidebar-collapsed');
            try {
                localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
            } catch (e) {}
            syncCollapseBtn();
        });
    }
})();
</script>
