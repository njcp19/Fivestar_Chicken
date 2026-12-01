(function () {
    var css = document.createElement('style');
    css.textContent =
        '.up-back{position:fixed;inset:0;background:rgba(15,18,30,.55);z-index:1300;display:none;align-items:center;justify-content:center;padding:16px}' +
        '.up-back.show{display:flex}' +
        '.up-card{background:#fff;color:#1f2430;border-radius:18px;width:100%;max-width:440px;max-height:90vh;overflow:auto;box-shadow:0 20px 50px rgba(0,0,0,.3)}' +
        '.up-top{display:flex;flex-direction:column;align-items:center;padding:24px 20px 14px;text-align:center;position:relative}' +
        '.up-x{position:absolute;top:10px;right:12px;border:0;background:#f3f4f8;width:34px;height:34px;border-radius:50%;font-size:18px;cursor:pointer;color:#555}' +
        '.up-photo{width:96px;height:96px;border-radius:50%;object-fit:cover;background:#df3556;color:#fff;display:flex;align-items:center;justify-content:center;font-size:38px;font-weight:800;margin-bottom:10px}' +
        '.up-name{font-size:20px;font-weight:800}' +
        '.up-tags{display:flex;gap:6px;justify-content:center;margin-top:8px;flex-wrap:wrap}' +
        '.up-tag{font-size:12px;font-weight:700;padding:4px 10px;border-radius:999px;background:#eef0f5}' +
        '.up-tag.warn{background:#fde8ec;color:#c81e45}' +
        '.up-rows{padding:4px 20px 20px}' +
        '.up-row{display:flex;justify-content:space-between;gap:14px;padding:11px 0;border-bottom:1px solid #eef0f5;font-size:14px}' +
        '.up-row:last-child{border-bottom:0}' +
        '.up-row span{color:#8b93a7;flex-shrink:0}' +
        '.up-row b{text-align:right;font-weight:600;overflow-wrap:anywhere}' +
        'tbody tr td:first-child{cursor:pointer}';
    document.head.appendChild(css);

    var back = document.createElement('div');
    back.className = 'up-back no-print';
    back.innerHTML = '<div class="up-card"><div class="up-top"><button type="button" class="up-x" aria-label="Close">&times;</button><div class="up-photo-wrap"></div><div class="up-name"></div><div class="up-tags"></div></div><div class="up-rows"></div></div>';
    document.body.appendChild(back);

    function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
    function row(k, v) { return '<div class="up-row"><span>' + k + '</span><b>' + (v ? esc(v) : '—') + '</b></div>'; }
    function close() { back.classList.remove('show'); }

    function open(d) {
        var wrap = back.querySelector('.up-photo-wrap');
        wrap.innerHTML = d.photo
            ? '<img class="up-photo" src="' + esc(d.photo) + '" alt="">'
            : '<div class="up-photo">' + esc((d.name || '?').charAt(0).toUpperCase()) + '</div>';
        back.querySelector('.up-name').textContent = d.name;
        back.querySelector('.up-tags').innerHTML = '<span class="up-tag">' + esc(d.role) + '</span><span class="up-tag">' + esc(d.status) + '</span>' +
            (d.reset ? '<span class="up-tag warn">Password reset requested</span>' : '');
        back.querySelector('.up-rows').innerHTML =
            row('First name', d.first) + row('Middle name', d.middle) + row('Last name', d.last) +
            row('Birthday', d.birthday) + row('Address', d.address) + row('Email', d.email) +
            row('Phone', d.phone) + row('Joined', d.joined);
        back.classList.add('show');
    }

    document.querySelectorAll('.u-view').forEach(function (btn) {
        btn.addEventListener('click', function () { open(btn.dataset); });
    });
    // tapping the name cell opens the profile too (handy on phones)
    document.querySelectorAll('tbody tr').forEach(function (tr) {
        var b = tr.querySelector('.u-view'), c = tr.querySelector('td:first-child');
        if (b && c) c.addEventListener('click', function () { b.click(); });
    });
    back.addEventListener('click', function (e) { if (e.target === back) close(); });
    back.querySelector('.up-x').addEventListener('click', close);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();
