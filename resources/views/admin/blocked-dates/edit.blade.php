{{-- admin.blocked-dates.edit (GET, $blockedDate, $rooms) → update (PUT) --}}
@extends('layouts.admin')
@section('title', 'Ubah tanggal blokir')
@section('content')
<x-admin.page-header title="Ubah tanggal blokir" :subtitle="$blockedDate->reason" :back="route('admin.blocked-dates.index')" back-label="Kembali ke daftar tanggal blokir" />
<div class="max-w-3xl">@include('admin.blocked-dates._form', ['action' => route('admin.blocked-dates.update', $blockedDate), 'method' => 'PUT'])</div>
@endsection
