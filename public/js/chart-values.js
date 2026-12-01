(function () {
    var charts = document.querySelectorAll('.chart');
    if (!charts.length) return;

    var css = document.createElement('style');
    css.textContent =
        '.chart{padding-top:44px !important;height:250px !important}' +
        '.chart .val{text-align:center;line-height:1.25;margin-bottom:2px;white-space:nowrap}' +
        '.chart .val b{display:block;font-size:12px;color:var(--text,#1f2430)}' +
        '.chart .val span{display:block;font-size:10.5px;color:var(--orange,#f59e0b);font-weight:600}' +
        '.chart.many .val b{font-size:9.5px}' +
        '.chart.many .val span{display:none}';
    document.head.appendChild(css);

    function money(t) {
        var n = parseFloat(String(t).replace(/[^0-9.]/g, '')) || 0;
        if (n >= 10000) return '₱' + (n / 1000).toFixed(1).replace(/\.0$/, '') + 'k';
        return '₱' + n.toLocaleString('en-PH', { maximumFractionDigits: 0 });
    }

    charts.forEach(function (chart) {
        var wraps = chart.querySelectorAll('.col-wrap');
        if (wraps.length > 10) chart.classList.add('many');
        wraps.forEach(function (w) {
            var bar = w.querySelector('.bar-sales'), dot = w.querySelector('.orders-dot'), col = w.querySelector('.col');
            if (!bar || !col) return;
            var amount = money(bar.getAttribute('title') || '0');
            var orders = dot ? (parseInt(dot.getAttribute('title'), 10) || 0) : 0;
            var v = document.createElement('div');
            v.className = 'val';
            v.innerHTML = '<b>' + amount + '</b>' + (orders ? '<span>' + orders + (orders === 1 ? ' order' : ' orders') + '</span>' : '');
            col.insertBefore(v, col.firstChild);
        });
    });

    // Monthly total, always visible above the chart (month, week and day views)
    var m = document.getElementById('chartMonth');
    if (m) {
        var mb = m.querySelector('.bar-sales'), md = m.querySelector('.orders-dot');
        var total = mb ? (mb.getAttribute('title') || '') : '';
        var n = md ? (parseInt(md.getAttribute('title'), 10) || 0) : 0;
        var sum = document.createElement('div');
        sum.className = 'chart-total';
        sum.style.cssText = 'display:flex;gap:18px;flex-wrap:wrap;align-items:baseline;margin:2px 0 4px;font-size:13px;color:var(--muted,#8b93a7)';
        sum.innerHTML = '<span>Total this month: <b style="color:var(--text,#1f2430);font-size:16px">' + total + '</b></span>' +
                        '<span><b style="color:var(--orange,#f59e0b);font-size:16px">' + n + '</b> ' + (n === 1 ? 'order' : 'orders') + '</span>';
        m.parentNode.insertBefore(sum, m);
    }
})();
