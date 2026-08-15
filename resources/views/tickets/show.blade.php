@extends('tickets.layout')

@section('title', 'جزئیات تیکت · سامانه تیکت')

@push('vite')
    @vite(['resources/js/ticketing/entries/tickets-detail.ts'])
@endpush

@section('app')
    <div id="app" data-ticket-id="{{ $ticketId }}" data-back-href="{{ $backHref }}" data-back-label="{{ $backLabel }}">در حال بارگذاری…</div>
@endsection
