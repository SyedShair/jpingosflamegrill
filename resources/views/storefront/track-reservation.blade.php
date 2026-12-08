@extends('storefront.layouts.app')

@section('title', 'Track your reservation | ' . config('app.name', 'Restaurant'))

@push('styles')
    @include('storefront.partials.booking-styles')
@endpush

@section('content')
    @livewire(\App\Livewire\Booking\TrackReservation::class)
@endsection
