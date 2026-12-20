@extends('layouts.app')
@section('title', 'Leaderboard')
@section('no_rightbar', true)
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/CSS/leaderboard.css') }}">
@endpush
@section('content')
@php
    $me = auth()->user();
    $displayName = $me->name ?: $me->username;
    $profilePic = $me->profile_pic ?: 'https://ui-avatars.com/api/?name=' . urlencode($displayName) . '&background=ff6b00&color=ffffff';
@endphp
<x-top-header title="Global Leaderboard" />

<div class="container">
    <div class="rank-card">
        <div class="rank-left">
            <span class="rank-number" id="my-rank-number">#{{ $myRank }}</span>
            <div>
                <p class="rank-label">Your Rank</p>
                <p class="rank-name">
                    <img src="{{ $profilePic }}" alt="Profile" class="rank-avatar">
                    {{ $displayName }}
                </p>
            </div>
        </div>
        <div class="rank-points" id="my-rank-points">{{ $myPoints }} points</div>
    </div>

    <div class="table">
        <div class="table-head">
            <span>Rank</span>
            <span>User</span>
            <span class="right">Points</span>
        </div>

        <div id="leaderboard-table-body">
            @forelse ($leaders as $leader)
                @php $dispName = $leader->name ?: $leader->username; @endphp
                <div class="row">
                    <span class="rank-badge">{{ $loop->iteration }}</span>
                    <span class="user">
                        <img src="{{ $leader->profile_pic }}" alt="{{ $dispName }}">
                        {{ $dispName }}
                    </span>
                    <span class="right">{{ $leader->points }}</span>
                </div>
            @empty
                <p class="empty-state">Belum ada data pengguna</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
