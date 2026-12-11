<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title', 'Admin') · {{ $store['name'] }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Jost:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v=1">
</head>
<body>
@php($on = fn ($p) => request()->routeIs($p) ? 'on' : '')
<div class="shell">
  <aside class="side">
    <a class="brand" href="{{ route('admin.dashboard') }}">AuraGlow <small>Store admin</small></a>
    <nav>
      <a class="{{ $on('admin.dashboard') }}" href="{{ route('admin.dashboard') }}">Dashboard</a>
      <a class="{{ $on('admin.orders.*') }}" href="{{ route('admin.orders.index') }}">Orders @if($badges['orders'])<span class="count">{{ $badges['orders'] }}</span>@endif</a>
      <a class="{{ $on('admin.products.*') }}" href="{{ route('admin.products.index') }}">Products</a>
      <a class="{{ $on('admin.categories.*') }}" href="{{ route('admin.categories.index') }}">Categories</a>
      <a class="{{ $on('admin.promo-codes.*') }}" href="{{ route('admin.promo-codes.index') }}">Promo codes</a>
      <div class="sep"></div>
      <a class="{{ $on('admin.reviews.*') }}" href="{{ route('admin.reviews.index') }}">Reviews @if($badges['reviews'])<span class="count">{{ $badges['reviews'] }}</span>@endif</a>
      <a class="{{ $on('admin.testimonials.*') }}" href="{{ route('admin.testimonials.index') }}">Testimonials</a>
      <a class="{{ $on('admin.messages.*') }}" href="{{ route('admin.messages.index') }}">Messages @if($badges['messages'])<span class="count">{{ $badges['messages'] }}</span>@endif</a>
      <a class="{{ $on('admin.subscribers.*') }}" href="{{ route('admin.subscribers.index') }}">Subscribers</a>
      <div class="sep"></div>
      <a class="{{ $on('admin.settings.*') }}" href="{{ route('admin.settings.edit') }}">Store settings</a>
      <a class="{{ $on('admin.users.*') }}" href="{{ route('admin.users.index') }}">Admin users</a>
      <a href="{{ url('/') }}" target="_blank" rel="noopener">View shop ↗</a>
      <form method="POST" action="{{ route('admin.logout') }}">@csrf
        <button class="link-btn" style="color:#e9eedf;padding:9px 12px">Log out ({{ auth()->user()->name }})</button>
      </form>
    </nav>
  </aside>
  <main class="main">
    <div class="topline">
      <div class="actions"><button class="btn btn-o btn-sm menu-btn no-print" onclick="document.body.classList.toggle('nav-open')">☰ Menu</button><h1>@yield('title')</h1></div>
      <div class="actions">@yield('actions')</div>
    </div>
    @if (session('ok'))<div class="ok-box">{{ session('ok') }}</div>@endif
    @if ($errors->any())
      <div class="err-box">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    @yield('content')
  </main>
</div>
<script>
  document.addEventListener('submit', (e) => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); });
  document.addEventListener('click', (e) => { if (document.body.classList.contains('nav-open') && !e.target.closest('.side, .menu-btn')) document.body.classList.remove('nav-open'); });
</script>
</body>
</html>
