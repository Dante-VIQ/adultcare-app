@extends('layouts.app')

@section('title', 'Amazing Palace – A Comfortable Home-Based Care Experience')

@section('description', 'Amazing Palace is a home-styled adult family home in Auburn, WA offering personalized care, comfort and support in a safe, welcoming setting. Book a tour online.')

@section('keywords', 'home care, home based care, assisted living home, family care home, comfortable care environment')

@section('content')
    @include('home')
@endsection

@push('schema')
    <script type="application/ld+json">
{!! \App\Support\Schema::json(\App\Support\Schema::localBusiness()) !!}
</script>
    <script type="application/ld+json">
{!! \App\Support\Schema::json(\App\Support\Schema::webSite()) !!}
</script>
    @if ($servicesSchema = \App\Support\Schema::servicesList())
    <script type="application/ld+json">
{!! \App\Support\Schema::json($servicesSchema) !!}
</script>
    @endif
@endpush
