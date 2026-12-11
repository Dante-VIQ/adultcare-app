@php
    use App\Support\Schema;
@endphp
<script type="application/ld+json">
{!! Schema::json(Schema::localBusiness()) !!}
</script>
<script type="application/ld+json">
{!! Schema::json(Schema::breadcrumbs([['Home', url('/')], ['Book a Tour', url('/booking')]])) !!}
</script>
