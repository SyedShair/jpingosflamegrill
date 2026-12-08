@extends('storefront.layouts.app')

@section('title', 'Book a table | ' . config('app.name', 'Restaurant'))

@push('styles')
    @include('storefront.partials.booking-styles')
@endpush

@section('content')
    @livewire(\App\Livewire\Booking\BookTable::class)
@endsection
