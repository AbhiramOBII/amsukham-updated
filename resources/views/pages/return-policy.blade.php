@extends('layouts.app')

@section('title', 'Return & Refund Policy - Amsukham by Ram')

@push('styles')
@include('pages.policies.styles')
@endpush

@section('content')
    <!-- Page Header -->
    <section class="relative bg-soft-cream py-16">
        <div class="absolute inset-0 brand-pattern-header opacity-10 pointer-events-none"></div>
        <div class="container mx-auto px-6 relative z-10">
            <div class="max-w-3xl mx-auto text-center">
                <h1 class="font-serif text-4xl md:text-5xl text-deep-maroon mb-4">Return & Refund Policy</h1>
                <p class="text-deep-maroon/70">Last updated: {{ date('F Y') }}</p>
            </div>
        </div>
    </section>

    <!-- Content Section -->
    <section class="py-16 bg-heritage-white">
        <div class="container mx-auto px-6">
            <div class="max-w-4xl mx-auto">
                @if($policyHtml)
                    <div class="bg-soft-cream p-8 md:p-12 shadow-lg policy-content">
                        {!! $policyHtml !!}
                    </div>
                @else
                    @include('pages.policies.refund')
                @endif

            </div>
        </div>
    </section>
@endsection
