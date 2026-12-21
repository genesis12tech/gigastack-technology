{{-- `bare`: the page brings its own <main class="cms-body"> (editors put their sticky head above it). --}}
@props(['title' => 'Gigastack Technology CMS', 'bare' => false])
@php($theme = auth()->user()?->theme?->value)
<!doctype html>
<html lang="en"@if ($theme) data-theme="{{ $theme }}"@endif>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-endpoint" content="{{ route('preferences.theme') }}">
<title>{{ $title }}</title>
@if ($theme)
<meta name="theme-saved" content="{{ $theme }}">
@else
{{-- No saved choice: the reference's own start-up script (the device setting, or this browser's last choice). --}}
<script>(function(){var r=document.documentElement,t;try{t=localStorage.getItem("gigastack-technology-theme")}catch(e){}if(t!=="light"&&t!=="dark"){t=window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light"}r.setAttribute("data-theme",t)})();</script>
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
</head>
<body>
<div class="cms">
  <x-admin.sidebar />

  <div class="cms-main">
    <header class="topbar">
      <span class="muted">Gigastack Technology CMS</span>
      <span class="header-actions">
        <button class="btn btn-icon theme-toggle" type="button" data-theme-toggle aria-pressed="{{ $theme === 'dark' ? 'true' : 'false' }}" aria-label="{{ $theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode' }}"><x-icon name="moon" class="icon theme-moon" /><x-icon name="sun" class="icon theme-sun" /></button>
        <a class="link" href="{{ config('cms.website_url') }}"><x-icon name="eye" class="icon-sm" /> View website</a>
        <form class="topbar-form" method="post" action="{{ route('sign-out') }}">@csrf<button class="link" type="submit"><x-icon name="log-out" class="icon-sm" /> Sign out</button></form>
      </span>
    </header>

@if ($bare)
    {{ $slot }}
@else
    <main class="cms-body">
      {{ $slot }}
    </main>
@endif
  </div>
</div>
<x-ui.toast />
@livewireScripts
</body>
</html>
