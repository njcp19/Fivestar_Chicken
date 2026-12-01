<div id="logout-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.55);align-items:center;justify-content:center;padding:16px">
    <div style="background:#fff;color:#111;border-radius:14px;padding:22px;max-width:320px;width:100%;box-shadow:0 10px 30px rgba(0,0,0,.3);text-align:center">
        <div style="font-size:18px;font-weight:700;margin-bottom:6px">Log out?</div>
        <div style="font-size:14px;color:#555;margin-bottom:18px">Are you sure you want to log out?</div>
        <div style="display:flex;gap:10px">
            <button type="button" id="logout-no" style="flex:1;padding:10px;border-radius:10px;border:1px solid #ddd;background:#f3f4f6;font-weight:600">No</button>
            <button type="button" id="logout-yes" style="flex:1;padding:10px;border-radius:10px;border:0;background:#e11d48;color:#fff;font-weight:600">Yes</button>
        </div>
    </div>
</div>
<script>
(function () {
    var modal = document.getElementById('logout-modal'), pending = null;
    document.querySelectorAll('form.logout-form').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            pending = f;
            modal.style.display = 'flex';
        });
    });
    function close() { modal.style.display = 'none'; pending = null; }
    document.getElementById('logout-no').onclick = close;
    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
    document.getElementById('logout-yes').onclick = function () { if (pending) pending.submit(); };
})();
</script>
