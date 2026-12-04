@props(['locale'])

<svg {{ $attributes }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 30">
    @if ($locale === 'nl')
        <rect width="60" height="10" fill="#ae1c28" />
        <rect y="10" width="60" height="10" fill="#fff" />
        <rect y="20" width="60" height="10" fill="#21468b" />
    @else
        <rect width="60" height="30" fill="#012169" />
        <path d="M0 0 60 30M60 0 0 30" stroke="#fff" stroke-width="6" />
        <path d="M0 0 60 30M60 0 0 30" stroke="#c8102e" stroke-width="2.5" />
        <path d="M30 0v30M0 15h60" stroke="#fff" stroke-width="10" />
        <path d="M30 0v30M0 15h60" stroke="#c8102e" stroke-width="6" />
    @endif
</svg>
