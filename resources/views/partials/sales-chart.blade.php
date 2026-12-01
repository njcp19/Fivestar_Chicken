@php
    $sc = \App\Support\SalesChart::build();
    $scId = 'sc'.substr(md5(uniqid('', true)), 0, 6);
@endphp
<div class="card" id="{{ $scId }}" style="min-width:0;">
    <div class="card-head">
        <div>
            <h2>Sales Overview</h2>
            <p class="sub" style="margin:0;" data-role="subtitle"></p>
        </div>
        <div class="sc-controls">
            <select class="input sc-select" data-role="view" aria-label="Chart view">
                <option value="daily">Daily</option>
                <option value="weekly">Weekly</option>
                <option value="monthly" selected>Monthly</option>
                <option value="yearly">Yearly</option>
            </select>
            <select class="input sc-select" data-role="month" aria-label="Month">
                @foreach (['January','February','March','April','May','June','July','August','September','October','November','December'] as $i => $mn)
                    <option value="{{ $i + 1 }}" {{ ($i + 1) === $sc['currentMonth'] ? 'selected' : '' }}>{{ $mn }}</option>
                @endforeach
            </select>
            <select class="input sc-select" data-role="year" aria-label="Year">
                @foreach ($sc['years'] as $y)
                    <option value="{{ $y }}" {{ $y === $sc['currentYear'] ? 'selected' : '' }}>{{ $y }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="sc-legend">
        <span><span class="dot"></span>Sales (&#8369;)</span>
        <span><span class="ring"></span>Orders</span>
    </div>

    <div class="sc-scroll" data-role="scroll">
        <div class="sc-chart" data-role="chart"></div>
    </div>
    <p class="sub" style="margin:8px 0 0; text-align:center;" data-role="hint"></p>
</div>

<style>
    .sc-controls { display:flex; gap:8px; flex-wrap:wrap; }
    .sc-select { width:auto !important; min-width:96px; padding:8px 12px !important; font-weight:600; }
    .sc-legend { display:flex; gap:18px; font-size:12px; color:var(--muted); margin-bottom:6px; }
    .sc-legend .dot { width:10px; height:10px; border-radius:50%; background:var(--brand); display:inline-block; margin-right:6px; }
    .sc-legend .ring { width:10px; height:10px; border-radius:50%; border:2.5px solid var(--orange); background:#fff; display:inline-block; margin-right:6px; }
    .sc-scroll { overflow-x:auto; overflow-y:hidden; padding-bottom:8px; -webkit-overflow-scrolling:touch; }
    .sc-chart { display:flex; align-items:flex-end; gap:8px; height:250px; padding-top:8px; min-width:100%; width:max-content; }
    .sc-col { flex:0 0 64px; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; height:100%; }
    .sc-chart.daily { gap:4px; }
    .sc-chart.daily .sc-col { flex:0 0 46px; }
    .sc-chart.monthly, .sc-chart.yearly { width:100%; }
    .sc-chart.monthly .sc-col, .sc-chart.yearly .sc-col { flex:1 1 0; min-width:44px; }
    .sc-val { text-align:center; line-height:1.2; margin-bottom:4px; white-space:nowrap; }
    .sc-val b { display:block; font-size:11px; color:var(--text); }
    .sc-dot { width:10px; height:10px; border-radius:50%; border:2.5px solid var(--orange); background:#fff; margin-bottom:4px; }
    .sc-bar { width:60%; max-width:34px; background:var(--brand); border-radius:6px 6px 0 0; min-height:4px; }
    .sc-bar.zero { background:#EDEFF3; }
    .sc-col.current .sc-bar { background:var(--orange); }
    .sc-x { margin-top:6px; font-size:10.5px; color:var(--muted); text-align:center; line-height:1.3; white-space:nowrap; }
    .sc-x b { display:block; color:var(--text); font-size:10.5px; }
    .sc-empty { margin:auto; padding:60px 0; color:var(--muted); font-size:13px; }
</style>

<script>
(function () {
    var root = document.getElementById(@json($scId));
    var payload = @json($sc);
    var chart = root.querySelector('[data-role=chart]');
    var scroll = root.querySelector('[data-role=scroll]');
    var viewSel = root.querySelector('[data-role=view]');
    var monthSel = root.querySelector('[data-role=month]');
    var yearSel = root.querySelector('[data-role=year]');
    var subtitle = root.querySelector('[data-role=subtitle]');
    var hint = root.querySelector('[data-role=hint]');
    var MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
    var PESO = '\u20B1';

    function money(n) { return PESO + Number(n).toLocaleString('en-PH', { maximumFractionDigits: 0 }); }
    function moneyShort(n) { return n >= 10000 ? PESO + (n / 1000).toFixed(1).replace(/\.0$/, '') + 'k' : money(n); }
    function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

    function render() {
        var year = yearSel.value, view = viewSel.value, month = monthSel.value;
        monthSel.style.display = view === 'daily' ? '' : 'none';
        yearSel.style.display = view === 'yearly' ? 'none' : '';

        var rows;
        if (view === 'daily') rows = payload.data[year].days[month];
        else if (view === 'weekly') rows = payload.data[year].weeks;
        else if (view === 'monthly') rows = payload.data[year].months;
        else rows = payload.yearly;

        var max = Math.max.apply(null, rows.map(function (r) { return r.sales; }).concat([1]));
        var total = rows.reduce(function (s, r) { return s + r.sales; }, 0);

        chart.className = 'sc-chart ' + view;
        chart.innerHTML = rows.map(function (r) {
            var h = r.sales > 0 ? Math.max(4, Math.round((r.sales / max) * 100)) : 2;
            var label;
            if (view === 'weekly') label = esc(r.label) + '<b>' + esc(r.range) + '</b>';
            else if (view === 'daily') label = '<b>' + esc(r.short) + '</b>' + esc(r.dow);
            else if (view === 'monthly') label = '<b>' + esc(r.short) + '</b>' + year;
            else label = '<b>' + esc(r.short) + '</b>';
            return '<div class="sc-col' + (r.current ? ' current' : '') + '" title="' + esc(r.label) + ': ' + money(r.sales) + ' \u00B7 ' + r.orders + ' orders">' +
                '<div class="sc-val"><b>' + (r.sales > 0 ? moneyShort(r.sales) : '') + '</b></div>' +
                '<div class="sc-dot" title="' + r.orders + ' orders"' + (r.orders ? '' : ' style="visibility:hidden"') + '></div>' +
                '<div class="sc-bar' + (r.sales > 0 ? '' : ' zero') + '" style="height:calc((100% - 70px) * ' + (h / 100) + ')"></div>' +
                '<div class="sc-x">' + label + '</div></div>';
        }).join('');

        var title;
        if (view === 'daily') title = 'Sales per day, ' + MONTHS[month - 1] + ' ' + year;
        else if (view === 'weekly') title = 'Sales per week, ' + year;
        else if (view === 'monthly') title = 'Sales per month, ' + year;
        else title = 'Sales per year';
        subtitle.textContent = title + ' \u00B7 Total ' + money(total);
        hint.textContent = (view === 'weekly' || view === 'daily') ? 'Swipe / scroll sideways to see more' : '';

        var cur = chart.querySelector('.sc-col.current');
        if (view === 'weekly') {
            cur = cur || chart.lastElementChild;
            if (cur) { scroll.scrollLeft = Math.max(0, cur.offsetLeft - scroll.clientWidth + cur.offsetWidth + 24); }
        } else if (view === 'daily' && cur) {
            scroll.scrollLeft = Math.max(0, cur.offsetLeft - scroll.clientWidth + cur.offsetWidth + 24);
        } else {
            scroll.scrollLeft = 0;
        }
    }

    viewSel.addEventListener('change', render);
    monthSel.addEventListener('change', render);
    yearSel.addEventListener('change', render);
    render();
})();
</script>