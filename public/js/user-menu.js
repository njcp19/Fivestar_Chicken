(function () {
    var chip = document.querySelector('.topbar .user-chip');
    var logoutBtn = document.querySelector('.topbar .logout-btn') || document.querySelector('.logout-btn');
    if (!chip || !logoutBtn) return;

    var css = document.createElement('style');
    css.textContent =
        '.topbar .logout-form{display:none !important}' +
        '.user-chip{cursor:pointer}' +
        '.user-chip .chev{width:16px;height:16px;margin-left:4px;opacity:.6;transition:transform .15s}' +
        '.user-chip.open .chev{transform:rotate(180deg)}' +
        '.user-menu{position:fixed;z-index:1200;min-width:210px;background:#fff;color:#1f2430;border:1px solid #e5e7ee;border-radius:14px;box-shadow:0 12px 32px rgba(15,18,30,.18);padding:6px;display:none}' +
        '.user-menu.show{display:block}' +
        '.user-menu .um-head{padding:10px 12px 8px;border-bottom:1px solid #eef0f5;margin-bottom:4px}' +
        '.user-menu .um-head b{display:block;font-size:14px}' +
        '.user-menu .um-head span{font-size:12px;color:#8b93a7}' +
        '.user-menu a{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:10px;font-size:14px;font-weight:600;color:inherit;text-decoration:none}' +
        '.user-menu a:hover,.user-menu a:active{background:#f3f4f8}' +
        '.user-menu a.danger{color:#e11d48}' +
        '.user-menu svg{width:17px;height:17px;flex-shrink:0}';
    document.head.appendChild(css);

    var profileHref = chip.getAttribute('href') || '/profile';
    var nameEl = chip.querySelector('.name'), roleEl = chip.querySelector('.role');
    var settingsLink = document.querySelector('.sidebar a[href$="/settings"]');

    var ICON = {
        user: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        cog: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        out: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>'
    };

    var menu = document.createElement('div');
    menu.className = 'user-menu no-print';
    var head = document.createElement('div');
    head.className = 'um-head';
    head.innerHTML = '<b></b><span></span>';
    head.querySelector('b').textContent = nameEl ? nameEl.textContent.trim() : '';
    head.querySelector('span').textContent = roleEl ? roleEl.textContent.trim() : '';
    menu.appendChild(head);

    function item(html, href, cls, onclick) {
        var a = document.createElement('a');
        a.href = href || '#';
        if (cls) a.className = cls;
        a.innerHTML = html;
        if (onclick) a.addEventListener('click', onclick);
        menu.appendChild(a);
    }
    item(ICON.user + ' My Profile', profileHref);
    if (settingsLink) item(ICON.cog + ' Settings', settingsLink.getAttribute('href'));
    item(ICON.out + ' Log out', '#', 'danger', function (e) {
        e.preventDefault();
        hide();
        logoutBtn.click();   // opens the existing "Are you sure?" popup
    });
    document.body.appendChild(menu);

    chip.insertAdjacentHTML('beforeend', '<svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>');

    function place() {
        var r = chip.getBoundingClientRect();
        var w = menu.offsetWidth || 210;
        var left = Math.min(Math.max(8, r.left), window.innerWidth - w - 8);
        menu.style.left = left + 'px';
        menu.style.top = (r.bottom + 8) + 'px';
    }
    function show() { menu.classList.add('show'); chip.classList.add('open'); place(); }
    function hide() { menu.classList.remove('show'); chip.classList.remove('open'); }

    chip.addEventListener('click', function (e) {
        e.preventDefault();
        menu.classList.contains('show') ? hide() : show();
    });
    document.addEventListener('click', function (e) {
        if (!menu.contains(e.target) && !chip.contains(e.target)) hide();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hide(); });
    window.addEventListener('resize', hide);
    window.addEventListener('scroll', hide, true);
})();
