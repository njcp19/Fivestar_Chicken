@extends('layouts.app')

@section('page_title', 'Products')

@section('content')
<div class="layout-with-panel">
    <div>
        <div class="filters">
            <form method="GET" action="{{ route('products.index') }}" style="display:flex; gap:12px; flex:1; flex-wrap:wrap;">
                <div class="input-icon grow">
                    <x-icon name="search"/>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search products..." class="input">
                </div>
                <select name="category" class="input" style="width:auto; min-width:160px;" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @php $categoryList = \App\Models\Category::orderBy('name')->get(); @endphp

        <div class="grid-3">
            <div class="stat pink">
                <div><div class="label">Total Products</div><div class="value">{{ $totalProducts }}</div></div>
                <div class="icon-box" style="background:var(--brand); color:#fff;"><x-icon name="box"/></div>
            </div>
            <div class="stat green">
                <div><div class="label">Active Products</div><div class="value">{{ $activeProducts }}</div></div>
                <div class="icon-box" style="background:var(--green); color:#fff;"><x-icon name="check"/></div>
            </div>
            <div class="stat yellow">
                <div><div class="label">Out of Stock</div><div class="value">{{ $outOfStock }}</div></div>
                <div class="icon-box" style="background:var(--orange); color:#fff;"><x-icon name="alert"/></div>
            </div>
        </div>

        <div class="product-grid">
            @forelse ($products as $p)
                <div class="product-card">
                    <div class="row">
                        <div class="thumb">
                            @if ($p->image)
                                <img src="{{ asset('storage/'.$p->image) }}" alt="{{ $p->name }}">
                            @endif
                        </div>
                        <div style="flex:1; min-width:0;">
                            <h3>{{ $p->name }}</h3>
                            <span class="tag tag-{{ strtolower($p->category) === 'chicken' ? 'purple' : (strtolower($p->category) === 'meal' ? 'blue' : (strtolower($p->category) === 'rice' ? 'yellow' : 'green')) }}">{{ $p->category }}</span>
                            <div class="price">₱{{ number_format($p->price, 2) }}</div>
                            <div class="stock">Stock: {{ $p->stock }}</div>
                        </div>
                    </div>
                    <div class="actions">
                        <form method="POST" action="{{ route('products.toggle', $p) }}">
                            @csrf
                            <button type="submit" class="icon-btn {{ $p->is_active ? 'on' : 'off' }}" title="{{ $p->is_active ? 'Deactivate' : 'Activate' }}">
                                <x-icon name="{{ $p->is_active ? 'check' : 'close' }}"/>
                            </button>
                        </form>
                        <button type="button" class="icon-btn edit edit-product"
                            data-id="{{ $p->id }}" data-name="{{ $p->name }}" data-category="{{ $p->category }}"
                            data-price="{{ $p->price }}" data-stock="{{ $p->stock }}" data-reorder="{{ $p->reorder_level }}"
                            title="Edit"><x-icon name="edit"/></button>
                        <form method="POST" action="{{ route('products.destroy', $p) }}" onsubmit="return confirm('Delete product \'{{ $p->name }}\'?');">
                            @csrf
                            @method('delete')
                            <button type="submit" class="icon-btn del" title="Delete"><x-icon name="trash"/></button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="card" style="grid-column:1/-1;"><p class="sub">No products found. Add your first product using the form.</p></div>
            @endforelse
        </div>

        <div>{{ $products->links('vendor.pagination.custom') }}</div>
    </div>

    <div class="card" id="product-form-card" style="position:sticky; top:20px;">
        <h2 id="form-title">Add / Edit Product</h2>
        <p class="sub">Fields marked * are required.</p>

        <form method="POST" id="product-form" action="{{ route('products.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" value="POST" id="form-method">

            <div class="form-row">
                <label class="field-label">Product Name <span class="req">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" placeholder="Enter product name" class="input" required>
                @error('name') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-row">
                <label class="field-label">Category <span class="req">*</span></label>
                <select name="category" class="input" required>
                    <option value="" disabled {{ old('category') ? '' : 'selected' }}>Select category</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
                @error('category') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div class="form-row form-cols">
                <div>
                    <label class="field-label">Price (₱) <span class="req">*</span></label>
                    <input type="number" name="price" step="0.01" min="0" value="{{ old('price') }}" placeholder="Enter price" class="input" required>
                    @error('price') <div class="error-text">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="field-label">Stock <span class="req">*</span></label>
                    <input type="number" name="stock" min="0" value="{{ old('stock') }}" placeholder="Enter stock quantity" class="input" required>
                    @error('stock') <div class="error-text">{{ $message }}</div> @enderror
                </div>
            </div>

            <p class="sub" style="margin:-4px 0 12px;">Low Stock is automatic: {{ \App\Models\Product::LOW_STOCK_LIMIT }} pcs or less.</p>

            <div class="form-row">
                <label class="field-label">Product Image <span style="color:var(--muted); font-weight:500;">(optional)</span></label>
                <label class="upload-box">
                    <x-icon name="upload"/>
                    <div class="t">Click to upload image</div>
                    <div class="s">PNG, JPG or JPEG (Max 5MB)</div>
                    <input type="file" name="image" accept=".png,.jpg,.jpeg" style="display:none;" onchange="this.closest('.upload-box').querySelector('.t').textContent = this.files[0] ? this.files[0].name : 'Click to upload image';">
                </label>
                @error('image') <div class="error-text">{{ $message }}</div> @enderror
            </div>

            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn btn-primary" style="flex:1;">Save</button>
                <a href="{{ route('products.index') }}" class="btn btn-ghost" style="flex:1;">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.querySelectorAll('.edit-product').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.getElementById('product-form');
            form.action = '{{ url("products") }}/' + btn.dataset.id;
            form.querySelector('[name=_method]').value = 'PUT';
            form.querySelector('[name=name]').value = btn.dataset.name;
            form.querySelector('[name=category]').value = btn.dataset.category;
            form.querySelector('[name=price]').value = btn.dataset.price;
            form.querySelector('[name=stock]').value = btn.dataset.stock;
            document.getElementById('form-title').textContent = 'Edit Product: ' + btn.dataset.name;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });
</script>
@endsection
