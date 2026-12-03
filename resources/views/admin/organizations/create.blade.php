{{-- admin.organizations.create (GET, $advisors) → store (POST) --}}
@extends('layouts.admin')
@section('title', 'Tambah organisasi')
@section('content')
<x-admin.page-header title="Tambah organisasi" subtitle="Pengurus ditambahkan dari halaman detail setelah organisasi disimpan." :back="route('admin.organizations.index')" back-label="Kembali ke daftar organisasi" />
<div class="max-w-3xl">@include('admin.organizations._form', ['organization' => null, 'action' => route('admin.organizations.store'), 'method' => 'POST'])</div>
@endsection
