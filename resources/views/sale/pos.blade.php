@extends('layouts.app')

@section('page_title', 'New Sale · POS')

@section('content')
<div class="pos-grid">
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Products</h2>
                <p class="sub" style="margin:0;">Click a product to add it to the cart</p>
            </div>
            <a href="{{ route('sales.index') }}" class="btn btn-ghost btn-sm">← Back to Sales</a>
        </div>

        @php $posCategories = $products->pluck('category')->filter()->unique()->sort()->values(); @endphp
        @if ($posCategories->count() > 0)
            <style>
                .cat-tabs { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px; }
                .cat-tab { border:1px solid #E5E7EB; background:#fff; color:#374151; padding:7px 16px; border-radius:999px; font-size:13px; font-weight:700; cursor:pointer; font-family:inherit; }
                .cat-tab:hover { border-color:var(--brand); color:var(--brand); }
                .cat-tab.active { background:var(--brand); border-color:var(--brand); color:#fff; }
            </style>
            <div class="cat-tabs" id="cat-tabs">
                <button type="button" class="cat-tab active" data-cat="">All</button>
                @foreach ($posCategories as $cat)
                    <button type="button" class="cat-tab" data-cat="{{ $cat }}">{{ $cat }}</button>
                @endforeach
            </div>
        @endif

        <div class="pos-products">
            @forelse ($products as $p)
                <button type="button" class="pos-item add-to-cart" data-id="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ $p->price }}" data-stock="{{ $p->stock }}" data-category="{{ $p->category }}" {{ $p->stock <= 0 ? 'disabled' : '' }}>
                    <div class="thumb">
                        @if ($p->image)
                            <img src="{{ asset('storage/'.$p->image) }}" alt="{{ $p->name }}">
                        @else
                            🍗
                        @endif
                    </div>
                    <div class="n">{{ $p->name }}</div>
                    <div class="p">₱{{ number_format($p->price, 2) }}</div>
                    <div class="s">{{ $p->stock > 0 ? $p->stock.' in stock' : 'Out of stock' }}</div>
                </button>
            @empty
                <p class="sub">No active products. Ask an administrator to add products.</p>
            @endforelse
        </div>
    </div>

    <form method="POST" action="{{ route('sale.store') }}" id="pos-form">
        @csrf
        <div class="card" id="cart-card" style="position:sticky; top:20px;">
            <div class="card-head"><h2>Current Order</h2><span class="badge badge-pink" id="cart-count">0 items</span></div>

            <div class="form-row">
                <label class="field-label" for="customer_name">Customer name <span style="color:var(--muted); font-weight:500;">(optional)</span></label>
                <input id="customer_name" type="text" name="customer_name" placeholder="Enter customer name" maxlength="100" autocomplete="off" class="input" value="{{ old('customer_name') }}">
            </div>

            <div id="stock-msg" class="alert alert-error" style="text-align:left; display:none; margin-bottom:12px;"></div>

            <div id="cart-list" class="cart-list">
                <div class="cart-empty" id="cart-empty">
                    <div class="big">🛒</div>
                    Cart is empty.<br>Click products to add them.
                </div>
            </div>

            <div id="cart-entries"></div>

            <div style="margin-top:14px;">
                <label class="field-label">Payment method</label>
                <div class="pay-methods" id="pay-methods">
                    @php $pm = old('payment_method', 'cash'); @endphp
                    <label class="{{ $pm === 'cash' ? 'checked' : '' }}"><input type="radio" name="payment_method" value="cash" {{ $pm === 'cash' ? 'checked' : '' }}>💵 Cash</label>
                    <label class="{{ $pm === 'gcash' ? 'checked' : '' }}"><input type="radio" name="payment_method" value="gcash" {{ $pm === 'gcash' ? 'checked' : '' }}>📱 GCash</label>
                    <label class="{{ $pm === 'card' ? 'checked' : '' }}"><input type="radio" name="payment_method" value="card" {{ $pm === 'card' ? 'checked' : '' }}>💳 Card</label>
                </div>
            </div>

            {{-- Shown only for GCash (Reference No.) and Card (Transaction No.) --}}
            <div class="form-row" id="ref-row" style="margin-top:12px; display:none;">
                <label class="field-label" for="ref_no" id="ref-label">Reference No. <span class="req">*</span></label>
                <input id="ref_no" type="text" name="ref_no" class="input" maxlength="50" autocomplete="off" value="{{ old('ref_no') }}" disabled>
                <div class="sub" id="ref-hint" style="margin:4px 0 0;"></div>
            </div>

            <div class="form-row" style="margin-top:12px;">
                <label class="field-label" for="discount">Discount (%)</label>
                <input id="discount" type="number" name="discount" min="0" max="100" step="0.5" value="0" class="input">
            </div>

            <div class="cart-total-row"><span>Subtotal</span><span id="cart-subtotal">₱0.00</span></div>
            <div class="cart-total-row"><span>Discount</span><span id="cart-discount">₱0.00</span></div>
            <div class="cart-total-row grand"><span>Total</span><span id="cart-total">₱0.00</span></div>

            <button type="submit" class="btn btn-primary" id="checkout-btn" style="width:100%; padding:14px; margin-top:16px;" disabled>
                Complete Sale
            </button>
        </div>

        <input type="hidden" name="items_json" id="items-json">
    </form>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        var cart = {};
        var list = document.getElementById('cart-list');
        var entries = document.getElementById('cart-entries');
        var empty = document.getElementById('cart-empty');
        var stockMsgTimer;

        function money(n) { return '₱' + Number(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); }

        function showStockMsg(name, stock) {
            var msg = document.getElementById('stock-msg');
            if (!msg) {
                msg = document.createElement('div');
                msg.id = 'stock-msg';
                msg.className = 'alert alert-error';
                msg.style.textAlign = 'left';
                msg.style.marginBottom = '12px';
                list.parentNode.insertBefore(msg, list);
            }
            msg.textContent = 'Only ' + stock + ' in stock for ' + name + '.';
            msg.style.display = '';
            clearTimeout(stockMsgTimer);
            stockMsgTimer = setTimeout(function () {
                msg.style.display = 'none';
            }, 3000);
        }

        function render() {
            var ids = Object.keys(cart);
            var count = ids.reduce(function (s, id) { return s + cart[id].qty; }, 0);
            var subtotal = ids.reduce(function (s, id) { return s + cart[id].qty * cart[id].price; }, 0);
            var discPct = parseFloat(document.getElementById('discount').value) || 0;
            var discount = subtotal * discPct / 100;
            var total = subtotal - discount;

            document.getElementById('cart-count').textContent = count + (count === 1 ? ' item' : ' items');
            document.getElementById('cart-subtotal').textContent = money(subtotal);
            document.getElementById('cart-discount').textContent = '-' + money(discount);
            document.getElementById('cart-total').textContent = money(total);
            document.getElementById('checkout-btn').disabled = count === 0;

            if (ids.length === 0) {
                list.innerHTML = '';
                entries.innerHTML = '';
                list.appendChild(empty);
                return;
            }

            var html = '';
            ids.forEach(function (id) {
                var line = cart[id];
                html += '<div class="cart-line">' +
                    '<span class="n">' + line.name + '<br><small style="color:var(--muted); font-weight:500;">' + money(line.price) + ' each' +
                    (line.qty >= line.stock ? ' · Max: ' + line.stock : '') + '</small></span>' +
                    '<span class="qty-ctrl">' +
                    '<button type="button" onclick="changeQty(' + id + ',-1)">−</button>' +
                    '<span class="q">' + line.qty + '</span>' +
                    '<button type="button" onclick="changeQty(' + id + ',1)"' +
                    (line.qty >= line.stock ? ' disabled style="opacity:.4; cursor:not-allowed;"' : '') + '>+</button>' +
                    '</span>' +
                    '<span class="p">' + money(line.price * line.qty) + '</span>' +
                    '</div>';
            });
            list.innerHTML = html;

            var json = ids.map(function (id) {
                return '<input type="hidden" name="items[' + id + '][product_id]" value="' + id + '">' +
                       '<input type="hidden" name="items[' + id + '][qty]" value="' + cart[id].qty + '">';
            }).join('');
            entries.innerHTML = json;
        }

        window.changeQty = function (id, delta) {
            if (!cart[id]) return;
            if (delta > 0 && cart[id].qty + delta > cart[id].stock) {
                showStockMsg(cart[id].name, cart[id].stock);
                return;
            }
            cart[id].qty += delta;
            if (cart[id].qty <= 0) delete cart[id];
            render();
        };

        document.querySelectorAll('.add-to-cart').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.dataset.id;
                if (!cart[id]) cart[id] = { name: btn.dataset.name, price: parseFloat(btn.dataset.price), qty: 0, stock: parseInt(btn.dataset.stock, 10) };
                if (cart[id].qty >= cart[id].stock) {
                    showStockMsg(cart[id].name, cart[id].stock);
                    return;
                }
                cart[id].qty += 1;
                render();
            });
        });

        document.querySelectorAll('.cat-tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                document.querySelectorAll('.cat-tab').forEach(function (t) { t.classList.remove('active'); });
                tab.classList.add('active');
                var cat = tab.dataset.cat;
                document.querySelectorAll('.add-to-cart').forEach(function (btn) {
                    btn.style.display = (!cat || btn.dataset.category === cat) ? '' : 'none';
                });
            });
        });

        document.getElementById('discount').addEventListener('input', render);

        var refRow = document.getElementById('ref-row');
        var refInput = document.getElementById('ref_no');
        var refLabel = document.getElementById('ref-label');
        var refHint = document.getElementById('ref-hint');

        // GCash -> Reference No. (from the customer's GCash receipt)
        // Card  -> Transaction No. (from the card terminal slip)
        // Cash  -> no reference field
        function syncRef() {
            var checked = document.querySelector('#pay-methods input:checked');
            var method = checked ? checked.value : 'cash';
            if (method === 'cash') {
                refRow.style.display = 'none';
                refInput.disabled = true;
                refInput.required = false;
                refInput.value = '';
                return;
            }
            refRow.style.display = '';
            refInput.disabled = false;
            refInput.required = true;
            if (method === 'gcash') {
                refLabel.innerHTML = 'GCash Reference No. <span class="req">*</span>';
                refHint.textContent = 'Copy from the GCash receipt.';
                refInput.placeholder = 'e.g. 1234 567 890123';
            } else {
                refLabel.innerHTML = 'Card Transaction No. <span class="req">*</span>';
                refHint.textContent = 'Copy from the card terminal slip.';
                refInput.placeholder = 'e.g. 004582';
            }
        }

        document.querySelectorAll('#pay-methods input').forEach(function (input) {
            input.addEventListener('change', function () {
                document.querySelectorAll('#pay-methods label').forEach(function (l) { l.classList.remove('checked'); });
                input.closest('label').classList.add('checked');
                syncRef();
                if (!refInput.disabled) { refInput.focus(); }
            });
        });
        syncRef();

        document.getElementById('pos-form').addEventListener('submit', function () {
            if (Object.keys(cart).length === 0) {
                alert('Cart is empty.');
                return false;
            }
        });

        render();
    })();
</script>
@endsection
