{{-- admin.users.edit (GET, $user) → update (PUT) --}}
@extends('layouts.admin')
@section('title', 'Ubah pengguna')
@section('content')
<x-admin.page-header title="Ubah pengguna" :subtitle="$user->name" :back="route('admin.users.index')" back-label="Kembali ke daftar pengguna" />
@if ($user->is(auth()->user()))
    <div class="flash flash-error mb-5 max-w-3xl" role="note">
        <x-ui.icon name="warning" class="mt-0.5 text-rose-600" />
        <p class="flex-1"><span class="font-semibold">Ini akunmu sendiri.</span> Jika peran diganti atau akun dinonaktifkan, kamu kehilangan akses ke halaman admin.</p>
    </div>
@endif
<div class="max-w-3xl">@include('admin.users._form', ['action' => route('admin.users.update', $user), 'method' => 'PUT'])</div>
@endsection
