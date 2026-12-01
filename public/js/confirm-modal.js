(function () {
  const css = `
  .cm-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.55);backdrop-filter:blur(2px);display:none;align-items:center;justify-content:center;z-index:99999;padding:16px}
  .cm-backdrop.show{display:flex}
  .cm-box{background:#fff;color:#1f2937;width:100%;max-width:400px;border-radius:16px;padding:24px;box-shadow:0 20px 50px rgba(0,0,0,.35);font-family:inherit;animation:cm-pop .15s ease-out}
  .cm-icon{width:44px;height:44px;border-radius:50%;background:#fde8ec;color:#8b1e3f;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700;margin-bottom:12px}
  .cm-title{font-size:18px;font-weight:700;margin:0 0 6px}
  .cm-msg{font-size:14px;line-height:1.5;color:#4b5563;margin:0 0 20px}
  .cm-actions{display:flex;gap:10px;justify-content:flex-end}
  .cm-btn{border:0;border-radius:10px;padding:10px 18px;font-weight:600;font-size:14px;cursor:pointer}
  .cm-cancel{background:#f3f4f6;color:#374151}.cm-cancel:hover{background:#e5e7eb}
  .cm-ok{background:#8b1e3f;color:#fff}.cm-ok:hover{background:#6f1832}
  @keyframes cm-pop{from{transform:scale(.95);opacity:0}to{transform:scale(1);opacity:1}}`;
  const style = document.createElement('style');
  style.textContent = css;
  document.head.appendChild(style);

  const backdrop = document.createElement('div');
  backdrop.className = 'cm-backdrop';
  backdrop.innerHTML = '<div class="cm-box" role="dialog" aria-modal="true"><div class="cm-icon">!</div><h3 class="cm-title"></h3><p class="cm-msg"></p><div class="cm-actions"><button type="button" class="cm-btn cm-cancel">Cancel</button><button type="button" class="cm-btn cm-ok">Confirm</button></div></div>';

  function ready(fn){ document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn); }
  ready(function () {
    document.body.appendChild(backdrop);
    const title = backdrop.querySelector('.cm-title');
    const msg = backdrop.querySelector('.cm-msg');
    const okBtn = backdrop.querySelector('.cm-ok');
    const cancelBtn = backdrop.querySelector('.cm-cancel');
    let resolver = null;
    function close(r){ backdrop.classList.remove('show'); if (resolver){ resolver(r); resolver = null; } }
    okBtn.addEventListener('click', () => close(true));
    cancelBtn.addEventListener('click', () => close(false));
    backdrop.addEventListener('click', e => { if (e.target === backdrop) close(false); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && backdrop.classList.contains('show')) close(false); });
    window.confirmDialog = function (o) {
      title.textContent = o.title || 'Are you sure?';
      msg.textContent = o.message || '';
      okBtn.textContent = o.ok || 'Confirm';
      backdrop.classList.add('show');
      okBtn.focus();
      return new Promise(r => (resolver = r));
    };
  });
})();