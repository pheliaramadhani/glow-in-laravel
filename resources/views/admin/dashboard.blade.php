@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
<x-top-header title="Admin Dashboard" />

<div class="container">
    <div class="dashboard-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
            <div>
                <h3>Total Users</h3>
                <div class="value" id="user-count">{{ $stats['total_users'] ?? 0 }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon is-red"><i class="fa-solid fa-flag"></i></div>
            <div>
                <h3>Pending Reports</h3>
                <div class="value" id="pending-reports">{{ $stats['pending_reports'] ?? 0 }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon is-blue"><i class="fa-solid fa-user-doctor"></i></div>
            <div>
                <h3>Total Specialists</h3>
                <div class="value" id="spesialis-count">{{ $stats['total_spesialis'] ?? 0 }}</div>
            </div>
        </div>
    </div>

    <h2 class="section-title">Quick Actions</h2>
    <div class="quick-actions">
        <a href="{{ route('admin.reports') }}" class="action-card">
            <i class="fa-solid fa-flag"></i>
            <div>
                <h4>Manage Reports</h4>
                <p>View and process user reports</p>
            </div>
        </a>
        <a href="{{ route('admin.categories.index') }}" class="action-card">
            <i class="fa-solid fa-tags"></i>
            <div>
                <h4>Manage Categories</h4>
                <p>Create, edit, and delete topic categories</p>
            </div>
        </a>
    </div>
</div>
@endsection