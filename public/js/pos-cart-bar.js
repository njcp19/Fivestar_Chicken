(function () {
    var cart = document.getElementById('cart-card'),
        count = document.getElementById('cart-count'),
        total = document.getElementById('cart-total');
    if (!cart || !count || !total) return;

    var bar = document.createElement('a');
    bar.href = '#cart-card';
    bar.className = 'pos-cartbar no-print';
    bar.innerHTML = '<span class="pcb-l"></span><span class="pcb-r">View order &darr;</span>';
    document.body.appendChild(bar);

    var items = 0, inView = false;
    function update() {
        items = parseInt(count.textContent, 10) || 0;
        bar.querySelector('.pcb-l').textContent = items + (items === 1 ? ' item' : ' items') + ' · ' + total.textContent;
        bar.classList.toggle('show', items > 0 && !inView);
    }
    new MutationObserver(update).observe(count, { childList: true, characterData: true, subtree: true });
    new MutationObserver(update).observe(total, { childList: true, characterData: true, subtree: true });
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (e) { inView = e[0].isIntersecting; update(); }, { threshold: 0.15 }).observe(cart);
    }
    bar.addEventListener('click', function (e) {
        e.preventDefault();
        cart.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    update();
})();
