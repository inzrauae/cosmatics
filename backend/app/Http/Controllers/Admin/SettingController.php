<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['s' => Setting::store()]);
    }

    public function update(Request $request)
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'domain' => ['nullable', 'string', 'max:120'],
            'whatsapp' => ['required', 'regex:/^\d{9,15}$/'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email'],
            'notifyEmail' => ['nullable', 'email'],
            'hours' => ['nullable', 'string', 'max:120'],
            'online_days' => ['array'],
            'online_days.*' => ['integer', 'between:0,6'],
            'online_open' => ['required', 'integer', 'between:0,23'],
            'online_close' => ['required', 'integer', 'between:1,24'],
            'location' => ['nullable', 'string', 'max:120'],
            'shippingFee' => ['required', 'integer', 'min:0'],
            'freeShippingOver' => ['required', 'integer', 'min:0'],
            'deliveryDays' => ['required', 'string', 'max:60'],
            'confirmWithinHours' => ['required', 'integer', 'min:1', 'max:168'],
            'minShelfLifeMonths' => ['nullable', 'integer', 'min:1', 'max:60'],
            'dispatchCutoff' => ['nullable', 'string', 'max:20'],
            'bank.bank' => ['nullable', 'string', 'max:120'],
            'bank.branch' => ['nullable', 'string', 'max:120'],
            'bank.accountName' => ['nullable', 'string', 'max:120'],
            'bank.accountNo' => ['nullable', 'string', 'max:60'],
            'social.instagram' => ['nullable', 'string', 'max:255'],
            'social.facebook' => ['nullable', 'string', 'max:255'],
            'social.tiktok' => ['nullable', 'string', 'max:255'],
            'instagramHandle' => ['nullable', 'string', 'max:60'],
            'business.founder' => ['nullable', 'string', 'max:80'],
            'business.founderPhoto' => ['nullable', 'string', 'max:255'],
            'business.since' => ['nullable', 'string', 'max:10'],
            'business.brNumber' => ['nullable', 'string', 'max:60'],
            'business.address' => ['nullable', 'string', 'max:255'],
            'stats.happyCustomers' => ['nullable', 'integer', 'min:0'],
            'stats.ordersDelivered' => ['nullable', 'integer', 'min:0'],
            'stats.districtsServed' => ['nullable', 'integer', 'min:0', 'max:25'],
            'stats.averageRating' => ['nullable', 'numeric', 'between:0,5'],
        ]);

        $str = fn ($x) => (string) ($x ?? '');
        $num = fn ($x) => $x === null || $x === '' ? null : +$x;

        Setting::put([
            'name' => $v['name'],
            'domain' => $str($v['domain'] ?? ''),
            'whatsapp' => $v['whatsapp'],
            'phone' => $v['phone'],
            'email' => $v['email'],
            'notifyEmail' => $str($v['notifyEmail'] ?? ''),
            'hours' => $str($v['hours'] ?? ''),
            'onlineHours' => ['days' => array_map('intval', $v['online_days'] ?? []), 'open' => (int) $v['online_open'], 'close' => (int) $v['online_close']],
            'location' => $str($v['location'] ?? ''),
            'shippingFee' => (int) $v['shippingFee'],
            'freeShippingOver' => (int) $v['freeShippingOver'],
            'deliveryDays' => $v['deliveryDays'],
            'confirmWithinHours' => (int) $v['confirmWithinHours'],
            'minShelfLifeMonths' => $num($v['minShelfLifeMonths'] ?? null),
            'dispatchCutoff' => $str($v['dispatchCutoff'] ?? ''),
            'bank' => array_map($str, $v['bank'] ?? []) + ['bank' => '', 'branch' => '', 'accountName' => '', 'accountNo' => ''],
            'social' => array_map(fn ($x) => $x ?: '#', $v['social'] ?? []) + ['instagram' => '#', 'facebook' => '#', 'tiktok' => '#'],
            'instagramHandle' => $str($v['instagramHandle'] ?? ''),
            'business' => array_map($str, $v['business'] ?? []) + ['founder' => '', 'founderPhoto' => '', 'since' => '', 'brNumber' => '', 'address' => ''],
            'stats' => array_map($num, $v['stats'] ?? []) + ['happyCustomers' => null, 'ordersDelivered' => null, 'districtsServed' => null, 'averageRating' => null],
        ]);

        return back()->with('ok', 'Settings saved. The shop is updated straight away.');
    }
}
