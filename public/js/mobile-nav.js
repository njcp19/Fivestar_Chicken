(function () {
    var sidebar = document.querySelector('.sidebar');
    var topbar = document.querySelector('.topbar');
    if (!sidebar || !topbar) return;

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'menu-btn no-print';
    btn.setAttribute('aria-label', 'Open menu');
    btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>';
    topbar.insertBefore(btn, topbar.firstChild);

    var backdrop = document.createElement('div');
    backdrop.className = 'nav-backdrop no-print';
    document.body.appendChild(backdrop);

    // Log out lives at the bottom of the menu on phones
    var out = document.createElement('a');
    out.href = '#';
    out.className = 'logout-link';
    out.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg> Log out';
    out.addEventListener('click', function (e) {
        e.preventDefault();
        document.body.classList.remove('nav-open');
        var real = document.querySelector('.topbar .logout-btn') || document.querySelector('.logout-btn');
        if (real) real.click();
    });
    sidebar.appendChild(out);

    function open() { document.body.classList.add('nav-open'); }
    function close() { document.body.classList.remove('nav-open'); }

    btn.addEventListener('click', function () {
        document.body.classList.contains('nav-open') ? close() : open();
    });
    backdrop.addEventListener('click', close);
    sidebar.addEventListener('click', function (e) { if (e.target.closest('a:not(.logout-link)')) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    window.addEventListener('resize', function () { if (window.innerWidth > 820) close(); });
})();

/* hide-userbar: Profile and Settings pages */
(function () {
    var p = location.pathname.replace(/\/+$/, '');
    if (/\/(profile|settings)$/.test(p)) document.body.classList.add('hide-userbar');
})();
