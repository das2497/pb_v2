{{--
    Seasonal "Happy New Year" theme (red & gold). Include just before </head>,
    after the page's own styles. Turn it off everywhere with CHRISTMAS_THEME=false in .env.

    $scene: 'day'   (default) light app screens: red header/sidebar, hero, footer
            'night' login / password screens: deep red sky + snow
            'snow'  pages that keep their own dark colours: light snow only
            'calm'  full-screen reports: a few faint flakes behind the tables
--}}
@if (config('app.christmas_theme'))
@php($nyYear = now()->month === 12 ? now()->year + 1 : now()->year)
<script>
    document.documentElement.dataset.xmas = @json($scene ?? 'day');
    document.documentElement.style.setProperty('--ny-year', '"{{ $nyYear }}"');
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Great+Vibes&display=swap">
<link rel="stylesheet" href="{{ asset('assets/css/christmas-theme.css') }}?v={{ filemtime(public_path('assets/css/christmas-theme.css')) }}">
<script src="{{ asset('assets/js/christmas-snow.js') }}?v={{ filemtime(public_path('assets/js/christmas-snow.js')) }}" defer></script>
@endif
