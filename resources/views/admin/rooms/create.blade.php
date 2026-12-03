{{-- admin.rooms.create (GET) → admin.rooms.store (POST) --}}
@extends('layouts.admin')
@section('title', 'Tambah ruangan')
@section('content')
<x-admin.page-header title="Tambah ruangan" :back="route('admin.rooms.index')" back-label="Kembali ke daftar ruangan" />
<div class="max-w-3xl">@include('admin.rooms._form', ['room' => null, 'action' => route('admin.rooms.store'), 'method' => 'POST'])</div>
@endsection
