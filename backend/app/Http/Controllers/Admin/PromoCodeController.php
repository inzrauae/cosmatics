<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromoCodeController extends Controller
{
    public function index()
    {
        return view('admin.promo.index', ['codes' => PromoCode::latest()->get()]);
    }

    public function create()
    {
        return view('admin.promo.form', ['code' => new PromoCode(['is_active' => true, 'percent' => 10])]);
    }

    public function store(Request $request)
    {
        PromoCode::create($this->validated($request));

        return redirect()->route('admin.promo-codes.index')->with('ok', 'Promo code added.');
    }

    public function edit(PromoCode $promoCode)
    {
        return view('admin.promo.form', ['code' => $promoCode]);
    }

    public function update(Request $request, PromoCode $promoCode)
    {
        $promoCode->update($this->validated($request, $promoCode));

        return redirect()->route('admin.promo-codes.index')->with('ok', 'Promo code saved.');
    }

    public function destroy(PromoCode $promoCode)
    {
        $promoCode->delete();

        return back()->with('ok', 'Promo code deleted.');
    }

    private function validated(Request $request, ?PromoCode $code = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        return $request->validate([
            'code' => ['required', 'alpha_num', 'max:40', Rule::unique('promo_codes', 'code')->ignore($code?->id)],
            'percent' => ['required', 'integer', 'between:1,90'],
            'expires_at' => ['nullable', 'date'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
