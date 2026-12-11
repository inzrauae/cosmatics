<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    public function check(Request $request)
    {
        $promo = PromoCode::findUsable($request->validate(['code' => ['required', 'string', 'max:40']])['code']);

        return $promo
            ? response()->json(['code' => $promo->code, 'percent' => $promo->percent])
            : response()->json(['message' => 'That code isn\'t valid.'], 404);
    }
}
