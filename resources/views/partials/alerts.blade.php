@if (session('success'))
    <div class="alert alert-success" style="text-align:left;"><x-icon name="check-circle"/> <div style="min-width:0;">{{ session('success') }}</div></div>
@endif
@if (session('error'))
    <div class="alert alert-error" style="text-align:left;"><x-icon name="alert"/> <div style="min-width:0;">{{ session('error') }}</div></div>
@endif
@if ($errors->any())
    <div class="alert alert-error" style="text-align:left; align-items:flex-start;">
        <x-icon name="alert"/>
        <div style="min-width:0;">
            @if ($errors->count() === 1)
                <div>{{ $errors->first() }}</div>
            @else
                <div style="font-weight:800; margin-bottom:4px;">Please fix the following:</div>
                <ul style="margin:0; padding-left:18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif
