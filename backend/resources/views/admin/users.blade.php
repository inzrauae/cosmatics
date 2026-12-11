@extends('admin.layout')
@section('title', 'Admin users')
@section('content')
<div class="grid g2">
  <div class="card">
    <h2>People who can log in</h2>
    <table class="t">
      @foreach ($users as $u)
        <tr><td><strong>{{ $u->name }}</strong><br><span class="muted small">{{ $u->email }}</span></td>
          <td class="num">@unless ($u->is(auth()->user()))
            <form class="inline" method="POST" action="{{ route('admin.users.destroy', $u) }}" data-confirm="Remove {{ $u->email }}?">@csrf @method('DELETE')<button class="btn btn-red btn-sm">Remove</button></form>
          @else<span class="muted small">You</span>@endunless</td></tr>
      @endforeach
    </table>
    <h3 style="margin-top:20px">Add an admin</h3>
    <form method="POST" action="{{ route('admin.users.store') }}">@csrf
      <div class="field"><label>Name</label><input name="name" required></div>
      <div class="field"><label>Email</label><input type="email" name="email" required></div>
      <div class="field"><label>Password <span class="hint">(min. 8 characters)</span></label><input type="password" name="password" required minlength="8" autocomplete="new-password"></div>
      <button class="btn">Add admin</button>
    </form>
  </div>
  <form class="card" method="POST" action="{{ route('admin.users.password') }}">@csrf @method('PUT')
    <h2>Change your password</h2>
    <div class="field"><label>Current password</label><input type="password" name="current_password" required autocomplete="current-password"></div>
    <div class="field"><label>New password</label><input type="password" name="password" required minlength="8" autocomplete="new-password"></div>
    <div class="field"><label>Repeat new password</label><input type="password" name="password_confirmation" required autocomplete="new-password"></div>
    <button class="btn">Change password</button>
  </form>
</div>
@endsection
