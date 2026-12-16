{{-- admin.rooms.edit (GET, $room) → admin.rooms.update (PUT) --}}
@extends('layouts.admin')
@section('title', 'Ubah ruangan')
@section('content')
<x-admin.page-header title="Ubah ruangan" :subtitle="$room->name" :back="route('admin.rooms.index')" back-label="Kembali ke daftar ruangan" />
<div class="max-w-3xl">@include('admin.rooms._form', ['action' => route('admin.rooms.update', $room), 'method' => 'PUT'])</div>
@endsection
