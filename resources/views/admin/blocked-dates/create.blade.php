{{-- admin.blocked-dates.create (GET, $rooms) → store (POST) --}}
@extends('layouts.admin')
@section('title', 'Tambah tanggal blokir')
@section('content')
<x-admin.page-header title="Tambah tanggal blokir" :back="route('admin.blocked-dates.index')" back-label="Kembali ke daftar tanggal blokir" />
<div class="max-w-3xl">@include('admin.blocked-dates._form', ['blockedDate' => null, 'action' => route('admin.blocked-dates.store'), 'method' => 'POST'])</div>
@endsection
