@extends('layouts.app')
@section('title', 'Lapor')
@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/CSS/report.css') }}">
@endpush
@section('content')
<x-top-header title="Report" />

<div class="report-container">
    <article class="report-card">
        <h1 class="report-title"><i class="fa-solid fa-flag" aria-hidden="true"></i> {{ $type === 'user' ? 'Lapor Pengguna' : 'Lapor Konten' }}</h1>

        @if ($type === 'user' && $reportedContent)
            <p class="report-desc">Laporkan akun <strong>{{ '@' . $reportedContent->username }}</strong> dengan alasan di bawah ini.</p>
        @endif

        @if ($errors->any())
            <p class="field-error">{{ $errors->first() }}</p>
        @endif

        <form class="report-form" method="POST" action="{{ route('report.store') }}">
            @csrf
            <input type="hidden" name="reported_type" value="{{ $type }}">
            <input type="hidden" name="reported_id" value="{{ $id }}">

            <div class="form-group">
                <label for="report-reason">Alasan Laporan</label>
                <select id="report-reason" name="reason" required>
                    <option value="">-- Pilih Alasan --</option>
                    <option value="Konten tidak pantas">Konten tidak pantas</option>
                    <option value="Spam">Spam</option>
                    <option value="Pencurian konten">Pencurian konten</option>
                    <option value="Pelanggaran privasi">Pelanggaran privasi</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>

            <div class="report-actions">
                <button type="submit" class="btn btn-primary">Kirim Laporan</button>
                <a href="javascript:history.back()" class="btn btn-cancel">Batal</a>
            </div>
        </form>
    </article>
</div>
@endsection
