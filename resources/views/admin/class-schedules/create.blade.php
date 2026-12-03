{{-- admin.class-schedules.create (GET, $rooms) → store (POST) --}}
@extends('layouts.admin')
@section('title', 'Tambah jadwal')
@section('content')
<x-admin.page-header title="Tambah jadwal pelajaran" :back="route('admin.class-schedules.index')" back-label="Kembali ke daftar jadwal" />
<div class="max-w-3xl">@include('admin.class-schedules._form', ['classSchedule' => null, 'action' => route('admin.class-schedules.store'), 'method' => 'POST'])</div>
@endsection
