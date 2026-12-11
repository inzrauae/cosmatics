<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(string $slug)
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();

        return response()->json([
            'reviews' => $product->reviews()->where('is_approved', true)->latest()->get()
                ->map(fn ($r) => [
                    'name' => $r->name, 'title' => $r->title, 'text' => $r->text,
                    'rating' => $r->rating, 'date' => $r->created_at->getTimestampMs(),
                ]),
        ]);
    }

    public function store(Request $request, string $slug)
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();
        if (filled($request->input('website'))) abort(422);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'title' => ['nullable', 'string', 'max:120'],
            'text' => ['required', 'string', 'max:2000'],
            'rating' => ['required', 'integer', 'between:1,5'],
        ]);

        $product->reviews()->create($data + ['ip' => $request->ip(), 'is_approved' => false]);

        return response()->json(['message' => 'Thank you! Your review will appear once it has been checked.'], 201);
    }
}
