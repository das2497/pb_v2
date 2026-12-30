{{--
    Dashboard welcome banner. With the seasonal theme on, the right half shows
    the "Happy New Year" art; otherwise just the title and subtitle.
    @include('partials.new-year-hero', ['title' => ..., 'subtitle' => ..., 'actionUrl' => ?, 'actionLabel' => ?, 'actionIcon' => ?])
--}}
<div class="ny-hero">
    <div class="ny-hero-text">
        <h2>{{ $title }}</h2>
        @isset($subtitle)<p>{{ $subtitle }}</p>@endisset
        @isset($actionUrl)
            <a href="{{ $actionUrl }}" class="btn btn-primary btn-sm">@isset($actionIcon)<i class="{{ $actionIcon }}"></i>@endisset{{ $actionLabel }}</a>
        @endisset
    </div>
    @if (config('app.christmas_theme'))
        <div class="ny-hero-art" aria-hidden="true">
            <div class="ny-hero-greeting">
                <span class="ny-script ny-script-1">Happy</span>
                <span class="ny-script ny-script-2">New Year</span>
                <small>Wishing you success and prosperity!</small>
            </div>
        </div>
    @endif
</div>
