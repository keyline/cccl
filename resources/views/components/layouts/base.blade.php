@props(['title', 'private' => false, 'description' => null, 'shareImage' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1D1B40">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($private)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:type" content="website">
        <meta property="og:image" content="{{ $shareImage ?? asset('images/share.jpg') }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <script nonce="{{ Vite::cspNonce() }}">
        // Before the page shows: allow "appear" effects, and remember "Stop motion".
        document.documentElement.classList.add('js');
        try { if (localStorage.getItem('motion') === 'off') document.documentElement.classList.add('still'); } catch {}
    </script>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes }}>
{{ $slot }}
</body>
</html>
