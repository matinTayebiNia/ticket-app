@extends('tickets.layout')

@section('title', 'تیکت‌های من · سامانه تیکت')

@push('vite')
    @vite(['resources/js/ticketing/entries/tickets-index.ts'])
@endpush

@section('app')
    <div id="app">در حال بارگذاری…</div>
@endsection
