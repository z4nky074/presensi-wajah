@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
<div class="topbar">
    <div>
        <h1>Dashboard Admin</h1>
        <p class="muted">Presensi hari ini ({{ \Carbon\Carbon::parse($tanggal)->format('d-m-Y') }})</p>
    </div>
    <a class="btn sec" href="{{ route('rekap.index', ['q' => $q, 'peran' => $peran]) }}">@include('partials.ui-icon', ['name' => 'report']) Lihat rekap</a>
</div>
@include('rekap._ringkasan')
@endsection
