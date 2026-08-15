@extends('tickets.layout')

@section('title', 'ثبت تیکت جدید · سامانه تیکت')

@push('vite')
    @vite(['resources/js/ticketing/entries/tickets-create.ts'])
@endpush

@section('app')
    <div id="app">در حال بارگذاری…</div>
@endsection
