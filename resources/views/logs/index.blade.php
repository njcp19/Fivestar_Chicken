@extends('layouts.app')

@section('page_title', 'Activity Log')

@section('content')
<div class="filters">
    <form method="GET" action="{{ route('logs.index') }}" style="display:flex; gap:12px; flex:1; flex-wrap:wrap;">
        <div class="input-icon grow">
            <x-icon name="search"/>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search activity..." class="input">
        </div>
        <select name="type" class="input" style="width:auto;" onchange="this.form.submit()">
            <option value="">All Types</option>
            @foreach ($types as $key => $label)
                <option value="{{ $key }}" {{ request('type') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="card">
    <div class="card-head">
        <div>
            <h2>System Activity</h2>
            <p class="sub" style="margin:0;">Newest first · {{ $logs->total() }} events</p>
        </div>
        <a href="{{ route('logs.index') }}" class="link-brand" style="font-size:12.5px;"><x-icon name="refresh" style="width:12px; height:12px;"/> Refresh</a>
    </div>

    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Date &amp; Time</th><th>Type</th><th>Details</th><th>User</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('M j, Y, g:i A') }}</td>
                        <td>
                            <span class="badge {{ in_array($log->type, ['sale', 'refund']) ? 'badge-pink' : ($log->type === 'in_stock' ? 'badge-blue' : ($log->type === 'out_stock' ? 'badge-purple' : ($log->type === 'auth' ? 'badge-orange' : 'badge-gray'))) }}">
                                {{ ucfirst(str_replace('_', ' ', $log->type)) }}
                            </span>
                        </td>
                        <td>{{ $log->details }}<div class="sub" style="margin:2px 0 0; font-size:11px;">{{ $log->actorLine() }}</div></td>
                        <td>{{ $log->user?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="sub">No activity recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links('vendor.pagination.custom') }}
</div>
@endsection
