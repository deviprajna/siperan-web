{{-- admin.organizations.edit (GET, $organization, $advisors) → update (PUT) --}}
@extends('layouts.admin')
@section('title', 'Ubah organisasi')
@section('content')
<x-admin.page-header title="Ubah organisasi" :subtitle="$organization->name" :back="route('admin.organizations.index')" back-label="Kembali ke daftar organisasi" />
<div class="max-w-3xl">@include('admin.organizations._form', ['action' => route('admin.organizations.update', $organization), 'method' => 'PUT'])</div>
@endsection
