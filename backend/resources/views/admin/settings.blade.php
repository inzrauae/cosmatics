@extends('admin.layout')
@section('title', 'Store settings')
@section('content')
@php
  $f = fn ($key) => old(str_replace(['[', ']'], ['.', ''], $key), data_get($s, str_replace(['[', ']'], ['.', ''], $key)));
  $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
@endphp
<form method="POST" action="{{ route('admin.settings.update') }}">
  @csrf @method('PUT')
  <div class="grid g2">
    <div class="card">
      <h2>Store & contact</h2>
      <div class="field"><label>Store name *</label><input name="name" value="{{ $f('name') }}" required></div>
      <div class="row">
        <div class="field"><label>Domain</label><input name="domain" value="{{ $f('domain') }}"></div>
        <div class="field"><label>Based in</label><input name="location" value="{{ $f('location') }}"></div>
      </div>
      <div class="row">
        <div class="field"><label>WhatsApp number * <span class="hint">(digits only, with 94)</span></label><input name="whatsapp" value="{{ $f('whatsapp') }}" required pattern="\d{9,15}" placeholder="94771234567"></div>
        <div class="field"><label>Phone (as displayed) *</label><input name="phone" value="{{ $f('phone') }}" required></div>
      </div>
      <div class="row">
        <div class="field"><label>Public email *</label><input type="email" name="email" value="{{ $f('email') }}" required></div>
        <div class="field"><label>Send order alerts to <span class="hint">(blank = public email)</span></label><input type="email" name="notifyEmail" value="{{ $f('notifyEmail') }}"></div>
      </div>
      <div class="field"><label>Opening hours (text)</label><input name="hours" value="{{ $f('hours') }}"></div>
      <label>WhatsApp "online" indicator — days and hours (Sri Lanka time)</label>
      <div style="margin:6px 0 8px">
        @foreach ($days as $i => $d)
          <label class="check"><input type="checkbox" name="online_days[]" value="{{ $i }}" @checked(in_array($i, old('online_days', $s['onlineHours']['days'] ?? [])))> {{ $d }}</label>
        @endforeach
      </div>
      <div class="row">
        <div class="field"><label>Opens (hour, 0–23)</label><input type="number" min="0" max="23" name="online_open" value="{{ old('online_open', $s['onlineHours']['open'] ?? 9) }}"></div>
        <div class="field"><label>Closes (hour, 1–24)</label><input type="number" min="1" max="24" name="online_close" value="{{ old('online_close', $s['onlineHours']['close'] ?? 19) }}"></div>
      </div>
    </div>

    <div class="card">
      <h2>Delivery & orders</h2>
      <div class="row">
        <div class="field"><label>Delivery fee (LKR) *</label><input type="number" min="0" name="shippingFee" value="{{ $f('shippingFee') }}" required></div>
        <div class="field"><label>Free delivery over (LKR) *</label><input type="number" min="0" name="freeShippingOver" value="{{ $f('freeShippingOver') }}" required></div>
      </div>
      <div class="row">
        <div class="field"><label>Delivery time *</label><input name="deliveryDays" value="{{ $f('deliveryDays') }}" required></div>
        <div class="field"><label>Confirm orders within (hours) *</label><input type="number" min="1" name="confirmWithinHours" value="{{ $f('confirmWithinHours') }}" required></div>
      </div>
      <div class="row">
        <div class="field"><label>Min. shelf life (months) <span class="hint">(blank hides it)</span></label><input type="number" min="1" name="minShelfLifeMonths" value="{{ $f('minShelfLifeMonths') }}"></div>
        <div class="field"><label>Same-day dispatch cut-off <span class="hint">(blank hides it)</span></label><input name="dispatchCutoff" value="{{ $f('dispatchCutoff') }}"></div>
      </div>
      <h3 style="margin-top:10px">Bank transfer details</h3>
      <div class="row">
        <div class="field"><label>Bank</label><input name="bank[bank]" value="{{ $f('bank[bank]') }}"></div>
        <div class="field"><label>Branch</label><input name="bank[branch]" value="{{ $f('bank[branch]') }}"></div>
      </div>
      <div class="row">
        <div class="field"><label>Account name</label><input name="bank[accountName]" value="{{ $f('bank[accountName]') }}"></div>
        <div class="field"><label>Account number</label><input name="bank[accountNo]" value="{{ $f('bank[accountNo]') }}"></div>
      </div>
    </div>

    <div class="card">
      <h2>Trust details</h2>
      <p class="hint">Anything left empty is simply hidden on the site — only fill in what's true.</p>
      <div class="row">
        <div class="field"><label>Founder</label><input name="business[founder]" value="{{ $f('business[founder]') }}"></div>
        <div class="field"><label>Serving since (year)</label><input name="business[since]" value="{{ $f('business[since]') }}"></div>
      </div>
      <div class="row">
        <div class="field"><label>Business reg. no.</label><input name="business[brNumber]" value="{{ $f('business[brNumber]') }}"></div>
        <div class="field"><label>Founder photo path</label><input name="business[founderPhoto]" value="{{ $f('business[founderPhoto]') }}" placeholder="images/founder.jpg"></div>
      </div>
      <div class="field"><label>Address</label><input name="business[address]" value="{{ $f('business[address]') }}"></div>
      <h3>Stats bar <span class="hint">(real numbers only; needs at least two filled)</span></h3>
      <div class="row">
        <div class="field"><label>Happy customers</label><input type="number" min="0" name="stats[happyCustomers]" value="{{ $f('stats[happyCustomers]') }}"></div>
        <div class="field"><label>Orders delivered</label><input type="number" min="0" name="stats[ordersDelivered]" value="{{ $f('stats[ordersDelivered]') }}"></div>
        <div class="field"><label>Districts served</label><input type="number" min="0" max="25" name="stats[districtsServed]" value="{{ $f('stats[districtsServed]') }}"></div>
        <div class="field"><label>Average rating</label><input type="number" step="0.1" min="0" max="5" name="stats[averageRating]" value="{{ $f('stats[averageRating]') }}"></div>
      </div>
    </div>

    <div class="card">
      <h2>Social</h2>
      <div class="field"><label>Instagram URL</label><input name="social[instagram]" value="{{ $f('social[instagram]') }}"></div>
      <div class="field"><label>Facebook URL</label><input name="social[facebook]" value="{{ $f('social[facebook]') }}"></div>
      <div class="field"><label>TikTok URL</label><input name="social[tiktok]" value="{{ $f('social[tiktok]') }}"></div>
      <div class="field"><label>Instagram handle</label><input name="instagramHandle" value="{{ $f('instagramHandle') }}"></div>
    </div>
  </div>
  <button class="btn">Save settings</button>
</form>
@endsection
