{{-- Route: monitoring.index (MonitoringController). Isi halaman ada di partial. --}}
@extends('layouts.app')

@section('title', 'Peta ruangan')

@section('content')
    @include('monitoring.partials.map-page')
@endsection
