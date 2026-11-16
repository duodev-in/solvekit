@props([
    'title' => 'SolveKit',
    'description' => '',
    'showFooter' => true,
    'canonical' => null,
    'image' => null,
    'imageAlt' => null,
    'robots' => 'index, follow',
    'ogType' => 'website',
])

@php
    $canonicalUrl = $canonical ?: url()->current();
    $shareImage = $image ?: asset('images/og-image.jpg');
    $shareImageAlt = $imageAlt ?: 'SolveKit: free online calculators and converters';
    $isDefaultImage = ! $image;
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="author" content="SolveKit">
    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <meta name="theme-color" content="#020617">

    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="SolveKit">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ $shareImage }}">
    @if($isDefaultImage)
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
    @endif
    <meta property="og:image:alt" content="{{ $shareImageAlt }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ $canonicalUrl }}">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $isDefaultImage ? asset('images/twitter-image.jpg') : $shareImage }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @stack('head')

    {{ $styles ?? '' }}
</head>
<body class="min-h-screen bg-gray-50">
    <x-navbar />

    <main>
        {{ $slot }}
    </main>

    @if($showFooter)
        <x-footer />
    @endif

    <x-toast
        :message="session('toast.message', session('status'))"
        :type="session('toast.type', 'success')"
    />

    @stack('scripts')

    {{ $scripts ?? '' }}
</body>
</html>