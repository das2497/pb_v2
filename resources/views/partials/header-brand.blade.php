{{-- Brand block for the top bar: logo, name + tagline, then the area name. --}}
<a class="navbar-brand pb-brand" href="{{ $href }}">
    <img src="{{ asset('assets/images/logo.png') }}" alt="Peoples Bakers" class="pb-brand-logo">
    <span class="pb-brand-text">
        <strong>Peoples Bakers</strong>
        <small>Baking Happiness Together&hellip;</small>
    </span>
</a>
<span class="pb-area d-none d-md-inline-flex"><i class="fas fa-home"></i>{{ $area }}</span>
