@extends('layouts.app')
@section('title', 'Chat')
@section('content')
<x-top-header title="Chat" />
<div class="container page-stack">
    @if(session('success'))<div class="empty-state">{{ session('success') }}</div>@endif
    <div class="schedule-form-card">
        <h2 class="section-title">Kirim pesan</h2>
        <form method="POST" action="{{ route('jaki.messages.store') }}" class="schedule-form">@csrf
            <div class="form-group"><label for="receiver_id">Kirim ke</label><select id="receiver_id" name="receiver_id" required><option value="">Pilih user</option>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name ?: $user->username }}</option>@endforeach</select></div>
            <div class="form-group"><label for="message">Pesan</label><textarea id="message" name="message" required maxlength="5000"></textarea></div>
            <button class="btn btn-primary">Kirim</button>
        </form>
    </div>
    <h2 class="section-title">Pesan</h2>
    @forelse($messages as $item)
    <article class="booking-item"><div class="booking-item-head"><strong>{{ $item->sender_id === auth()->id() ? 'Saya' : ($item->sender?->name ?: $item->sender?->username) }} ? {{ $item->receiver?->name ?: $item->receiver?->username }}</strong><span class="booking-meta">{{ $item->created_at }}</span></div>
        @if($item->sender_id === auth()->id())<form method="POST" action="{{ route('jaki.messages.update', $item->id) }}">@csrf @method('PUT')<textarea name="message" required maxlength="5000">{{ $item->message }}</textarea><button class="btn btn-primary">Simpan edit</button></form><form method="POST" action="{{ route('jaki.messages.destroy', $item->id) }}" onsubmit="return confirm('Hapus pesan ini?')">@csrf @method('DELETE')<button class="btn btn-cancel">Hapus</button></form>@else<p>{{ $item->message }}</p>@endif
    </article>
    @empty<p class="empty-state">Belum ada pesan.</p>@endforelse
</div>
@endsection
