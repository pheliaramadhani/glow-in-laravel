@extends('layouts.app')
@section('title', 'Admin Reports')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/CSS/admin-reports.css') }}">
@endpush
@section('content')
<x-top-header title="Reports" />

<div class="container">
    <div class="filter-tabs">
        <a href="{{ route('admin.reports', ['status' => 'all']) }}" class="tab {{ $status === 'all' ? 'active' : '' }}" data-status="all">All</a>
        <a href="{{ route('admin.reports', ['status' => 'menunggu']) }}" class="tab {{ $status === 'menunggu' ? 'active' : '' }}" data-status="menunggu">Pending</a>
        <a href="{{ route('admin.reports', ['status' => 'diproses']) }}" class="tab {{ $status === 'diproses' ? 'active' : '' }}" data-status="diproses">Processing</a>
        <a href="{{ route('admin.reports', ['status' => 'selesai']) }}" class="tab {{ $status === 'selesai' ? 'active' : '' }}" data-status="selesai">Resolved</a>
    </div>

    <div id="reports-container">
        @php
            $statusLabels = ['menunggu' => 'Pending', 'diproses' => 'Processing', 'selesai' => 'Resolved'];
        @endphp
        @forelse ($reports as $r)
            @php
                $typeClass = in_array($r->reported_type, ['user', 'post', 'comment']) ? $r->reported_type : 'post';
                $statusClass = in_array($r->status, ['menunggu', 'diproses', 'selesai']) ? $r->status : 'menunggu';
                $statusLabel = $statusLabels[$statusClass];
                $reporterName = $r->reporter?->username ?: 'Unknown user';
                $createdLabel = $r->created_at ? $r->created_at->locale('id')->translatedFormat('j M Y') : '-';
                $previewLabel = $typeClass === 'user' ? 'Reported User' : 'Reported Content';
            @endphp
            <div class="report-card">
                <div class="report-header">
                    <div class="report-badges">
                        <span class="report-type {{ $typeClass }}">{{ strtoupper($typeClass) }} #{{ $r->reported_id }}</span>
                        <span class="report-status {{ $statusClass }}">{{ $statusLabel }}</span>
                    </div>
                    <div class="report-meta">
                        Reported by <strong>{{ $reporterName }}</strong><span>{{ $createdLabel }}</span>
                    </div>
                </div>
                <div class="report-reason">
                    <strong>Reason</strong><p>{{ $r->reason }}</p>
                </div>
                @if ($r->reported_content)
                    <div class="report-content-preview"><strong>{{ $previewLabel }}</strong><p>{{ $r->reported_content }}</p></div>
                @endif
                <div class="report-actions">
                    @if ($statusClass === 'menunggu')
                        <form method="POST" action="{{ route('admin.reports.update', $r->id) }}" style="margin:0;" onsubmit="return confirm('Mark as diproses?')">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="diproses">
                            <button type="submit" class="btn btn-primary">Process</button>
                        </form>
                    @endif
                    @if ($statusClass === 'diproses')
                        <form method="POST" action="{{ route('admin.reports.update', $r->id) }}" style="margin:0;" onsubmit="return confirm('Mark as selesai?')">
                            @csrf @method('PUT')
                            <input type="hidden" name="status" value="selesai">
                            <button type="submit" class="btn btn-success">Resolve</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.reports.destroy', $r->id) }}" style="margin:0;" onsubmit="return confirm('Delete this report?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger">Delete Report</button>
                    </form>
                    @if ($typeClass === 'post')
                        <form method="POST" action="{{ route('admin.reports.destroy-content', $r->id) }}" style="margin:0;" onsubmit="return confirm('Delete this post?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-secondary">Delete Post</button>
                        </form>
                    @endif
                    @if ($typeClass === 'comment')
                        <form method="POST" action="{{ route('admin.reports.destroy-content', $r->id) }}" style="margin:0;" onsubmit="return confirm('Delete this comment?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-secondary">Delete Comment</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="empty-state">No reports found.</p>
        @endforelse
    </div>
</div>
@endsection
