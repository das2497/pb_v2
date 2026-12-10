{{-- One button per order time (order_times table), except the report
     being viewed. $current is that report's order time name. --}}
@foreach (\App\Models\OrderTime::orderBy('id')->get() as $navTime)
    @continue($navTime->name === $current)
    <div class="col-12 col-lg-3 d-grid">
        <a class="btn btn-outline-primary mb-4" href="{{ \App\Http\Controllers\OrderAdmin\ShopReport::reportUrl($navTime) }}">{{ $navTime->name }} Report</a>
    </div>
@endforeach
