<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seoName  = $profile->name ?? 'My Profile';
        $seoTitle = $seoName . ($profile?->headline ? ' | ' . \Illuminate\Support\Str::limit($profile->headline, 70, '') : '');
        $seoDesc  = \Illuminate\Support\Str::limit(trim(($profile->headline ?? '') . '. ' . ($profile->bio ?? ''), ' .'), 160);
        $seoUrl   = url('/');
        $seoImage = $profile?->photo_url ? url($profile->photo_url) : null;
        $ld = array_filter([
            '@context' => 'https://schema.org',
            '@type'    => 'Person',
            'name'     => $seoName,
            'url'      => $seoUrl,
            'jobTitle' => $profile->headline ?? null,
            'description' => $profile->bio ?? null,
            'image'    => $seoImage,
            'email'    => $profile?->email ? 'mailto:' . $profile->email : null,
            'address'  => $profile?->location ? ['@type' => 'PostalAddress', 'streetAddress' => $profile->location] : null,
            'sameAs'   => array_values(array_filter(array_merge(
                [$profile?->youtube_channel_url],
                $socials->pluck('url')->all()
            ))),
        ]);
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ $seoUrl }}">
    @if(env('GOOGLE_SITE_VERIFICATION'))<meta name="google-site-verification" content="{{ env('GOOGLE_SITE_VERIFICATION') }}">@endif
    <meta property="og:type" content="profile">
    <meta property="og:site_name" content="{{ $seoName }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $seoUrl }}">
    @if($seoImage)<meta property="og:image" content="{{ $seoImage }}">@endif
    <meta name="twitter:card" content="{{ $seoImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    @if($seoImage)<meta name="twitter:image" content="{{ $seoImage }}">@endif
    <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700&family=Source+Sans+3:wght@400;600&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11.1.14/swiper-bundle.min.css">
    <style nonce="{{ $cspNonce ?? '' }}">
        :root{--ink:#14213d;--teal:#0f766e;--sun:#f2b134;--bs-body-font-family:'Source Sans 3',sans-serif;--bs-body-bg:#f5f7f8;--bs-body-font-size:1.075rem}
        h1,h2,h3,.navbar-brand{font-family:Sora,sans-serif;color:var(--ink)}
        section{scroll-margin-top:4rem;padding:2.5rem 0}
        .hero{background:var(--ink);color:#dbe3ee;padding:4rem 0}
        .hero h1{color:#fff;font-size:clamp(2.2rem,6vw,3.8rem)}
        .portrait{width:min(260px,70vw);aspect-ratio:1;object-fit:cover;border-radius:50% 50% 12px 50%;border:6px solid var(--sun)}
        a{color:var(--teal)}
        .btn-sun{background:var(--sun);color:var(--ink);font-weight:600}
        .pill{background:#fff;border:1px solid #cdd8d7;border-radius:99px;padding:.5rem 1.1rem;text-decoration:none}
        .pill:hover{background:var(--teal);color:#fff}
        .line{border-left:3px solid var(--teal);padding-left:1.25rem}
        .swiper{height:clamp(220px,40vw,400px);border-radius:12px}
        .swiper img,.thumb{width:100%;height:100%;object-fit:cover}
    </style>
</head>
<body>
@php
    $navLinks = [];
    $navLinks['#documents'] = 'Documents';
    if ($documentaries->count()) $navLinks['#documentaries'] = 'Documentaries';
    if ($education->count())     $navLinks['#education'] = 'Education';
    if ($gallery->count())       $navLinks['#gallery'] = 'Gallery';
    $navLinks['#contact'] = 'Contact';
@endphp
<nav class="navbar navbar-expand-lg bg-white sticky-top border-bottom"><div class="container">
    <a class="navbar-brand" href="#top">{{ $profile->name ?? 'My Profile' }}</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menu"><div class="navbar-nav ms-auto">
        @foreach($navLinks as $href => $label)<a class="nav-link" href="{{ $href }}">{{ $label }}</a>@endforeach
        @auth<a class="nav-link" href="{{ route('admin.xdr') }}">Request activity</a>@endauth
        <a class="nav-link" href="{{ auth()->check() ? route('admin.dashboard') : route('login') }}">{{ auth()->check() ? 'Admin' : 'Login' }}</a>
    </div></div>
</div></nav>
<main id="top">
<header class="hero"><div class="container d-flex flex-column-reverse flex-md-row align-items-center justify-content-between gap-5">
    <div class="col-md-7">
        <h1>{{ $profile->name ?? 'Your Name' }}</h1>
        @if($profile?->headline)<p class="fs-4">{{ $profile->headline }}</p>@endif
        @if($profile?->bio)<p style="white-space:pre-line">{{ $profile->bio }}</p>@endif
        <a class="btn btn-sun me-2" href="#contact">Contact me</a>
        @if($profile?->youtube_channel_url)<a class="btn btn-outline-light" href="{{ $profile->youtube_channel_url }}" target="_blank" rel="noopener">YouTube channel</a>@endif
    </div>
    @if($profile?->photo_url)<img class="portrait" src="{{ $profile->photo_url }}" alt="{{ $profile->name }}">@endif
</div></header>
<div class="container">
@if($slides->count())
<section><div class="swiper"><div class="swiper-wrapper">
    @foreach($slides as $slide)<figure class="swiper-slide position-relative m-0"><img src="{{ $slide->url }}" alt="{{ $slide->title ?? 'Slide' }}">
        @if($slide->title || $slide->caption)<figcaption class="position-absolute bottom-0 start-0 end-0 p-3 text-white bg-dark bg-opacity-75"><strong>{{ $slide->title }}</strong> <div>{{ $slide->caption }}</div></figcaption>@endif
    </figure>@endforeach
</div><div class="swiper-pagination"></div></div></section>
@endif
<section id="documents"><h2 class="h3 mb-3">Social media and documents</h2><div class="d-flex flex-wrap gap-2">
    @foreach($socials as $s)<a class="pill" href="{{ $s->url }}" target="_blank" rel="noopener">{{ $s->platform }}</a>@endforeach
</div></section>
@if($documentaries->count())
<section id="documentaries"><h2 class="h3 mb-3">Documentaries</h2><div class="row g-4">
    @foreach($documentaries as $d)<article class="col-md-6">
        @if($d->embed_url)<div class="ratio ratio-16x9 mb-2"><iframe src="{{ $d->embed_url }}" title="{{ $d->title }}" loading="lazy" allow="encrypted-media; picture-in-picture" allowfullscreen></iframe></div>@endif
        <h3 class="h5">{{ $d->title }}</h3><p class="mb-1">{{ $d->description }}</p>
        <a href="{{ $d->youtube_url }}" target="_blank" rel="noopener">Watch on YouTube</a>
    </article>@endforeach
</div></section>
@endif
@if($education->count())
<section id="education"><h2 class="h3 mb-3">Education</h2>
    @foreach($education as $e)<div class="line mb-4">
        <div class="text-secondary">{{ $e->start_year }}@if($e->start_year && $e->end_year) – @endif{{ $e->end_year }}</div>
        <h3 class="h5 mb-1">{{ $e->institution }}</h3>
        <div>{{ collect([$e->degree, $e->field])->filter()->implode(', ') }}</div>
        <p class="mb-0">{{ $e->description }}</p>
    </div>@endforeach
</section>
@endif
@if($gallery->count())
<section id="gallery"><h2 class="h3 mb-3">Gallery</h2><div class="row row-cols-2 row-cols-md-3 g-3">
    @foreach($gallery as $g)<a class="col ratio ratio-1x1" href="{{ $g->url }}" target="_blank"><img class="thumb rounded p-1" src="{{ $g->url }}" alt="{{ $g->title ?? 'Photo' }}" loading="lazy"></a>@endforeach
</div></section>
@endif
<section id="contact"><h2 class="h3 mb-3">Contact</h2>
    @if($profile?->email)<p>Email: <a href="mailto:{{ $profile->email }}">{{ $profile->email }}</a></p>@endif
    @if($profile?->phone)<p>Phone: {{ $profile->phone }}</p>@endif
    @if($profile?->location)<p>Location: {{ $profile->location }}</p>@endif
</section>
</div></main>
<footer class="border-top bg-white py-4 text-center">&copy; {{ date('Y') }} {{ $profile->name ?? '' }}</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11.1.14/swiper-bundle.min.js"></script>
<script nonce="{{ $cspNonce ?? '' }}">
    if (document.querySelector('.swiper')) new Swiper('.swiper', { rewind: true, autoplay: { delay: 4000 }, pagination: { el: '.swiper-pagination', clickable: true } });
</script>
</body>
</html>
