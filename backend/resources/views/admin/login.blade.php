<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
  <title>Admin login · {{ $store['name'] }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Jost:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('admin-assets/admin.css') }}?v=1">
</head>
<body>
<div class="login-wrap">
  <form class="login-card" method="POST" action="{{ url('/admin/login') }}">
    @csrf
    <h1>AuraGlow Admin</h1>
    @if ($errors->any())<div class="err-box">{{ $errors->first() }}</div>@endif
    <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
    <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
    <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
    <button class="btn" style="width:100%;justify-content:center;margin-top:10px">Sign in</button>
  </form>
</div>
</body>
</html>
