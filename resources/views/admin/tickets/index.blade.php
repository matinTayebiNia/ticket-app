@extends('tickets.layout')

@section('title', 'صف مدیر · سامانه تیکت')

@push('vite')
    @vite(['resources/js/ticketing/entries/admin-tickets-index.ts'])
@endpush

@section('app')
    <div id="app" data-step-name="{{ $stepName }}">در حال بارگذاری…</div>
@endsection
