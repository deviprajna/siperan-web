{{-- admin.users.create (GET) → store (POST) --}}
@extends('layouts.admin')
@section('title', 'Tambah pengguna')
@section('content')
<x-admin.page-header title="Tambah pengguna" :back="route('admin.users.index')" back-label="Kembali ke daftar pengguna" />
<div class="max-w-3xl">@include('admin.users._form', ['user' => null, 'action' => route('admin.users.store'), 'method' => 'POST'])</div>
@endsection
