{{-- admin.class-schedules.edit (GET, $classSchedule, $rooms) → update (PUT) --}}
@extends('layouts.admin')
@section('title', 'Ubah jadwal')
@section('content')
<x-admin.page-header title="Ubah jadwal pelajaran" :subtitle="$classSchedule->subject . ' · ' . $classSchedule->class_name" :back="route('admin.class-schedules.index')" back-label="Kembali ke daftar jadwal" />
<div class="max-w-3xl">@include('admin.class-schedules._form', ['action' => route('admin.class-schedules.update', $classSchedule), 'method' => 'PUT'])</div>
@endsection
