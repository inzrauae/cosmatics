<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds the catalogue from the original website (data/catalog.json) and
     * creates the first admin from ADMIN_EMAIL / ADMIN_PASSWORD in .env.
     * The catalogue is loaded only once (first install), so products, promo codes or
     * testimonials deleted in the admin are never brought back by a later deploy.
     */
    public function run(): void
    {
        if (! Setting::where('key', '_catalog_seeded')->exists()) {
            $this->seedCatalogue();
            Setting::updateOrCreate(['key' => '_catalog_seeded'], ['value' => json_encode(now()->toIso8601String())]);
        }

        $email = config('store.admin_email');
        $password = config('store.admin_password');
        if ($email && $password && ! User::where('email', $email)->exists()) {
            User::create(['name' => 'Admin', 'email' => $email, 'password' => Hash::make($password)]);
        }
    }

    private function seedCatalogue(): void
    {
        $data = json_decode(file_get_contents(__DIR__ . '/data/catalog.json'), true);

        $i = 0;
        foreach ($data['categories'] as $slug => $c) {
            Category::firstOrCreate(['slug' => $slug], [
                'label' => $c['label'], 'description' => $c['desc'] ?? null, 'sort_order' => $i++,
            ]);
        }

        foreach ($data['products'] as $i => $p) {
            Product::firstOrCreate(['slug' => $p['id']], [
                'brand' => $p['brand'],
                'name' => $p['name'],
                'size' => $p['size'] ?? null,
                'short' => $p['short'] ?? null,
                'price' => $p['price'],
                'compare_at' => $p['compareAt'] ?? null,
                'stock' => $p['stock'] ?? 0,
                'tag' => $p['tag'] ?? null,
                'images' => $p['images'] ?? [],
                'categories' => $p['cat'] ?? [],
                'skin' => $p['skin'] ?? [],
                'benefits' => $p['benefits'] ?? [],
                'description' => $p['description'] ?? null,
                'how_to' => $p['howTo'] ?? null,
                'ingredients' => $p['ingredients'] ?? [],
                'expiry' => $p['expiry'] ?? null,
                'origin' => $p['origin'] ?? null,
                'is_active' => true,
                'sort_order' => $i,
            ]);
        }

        foreach ($data['promoCodes'] as $code => $pct) {
            PromoCode::firstOrCreate(['code' => $code], ['percent' => $pct, 'is_active' => true]);
        }

        if (Testimonial::count() === 0) {
            foreach ($data['testimonials'] as $i => $t) {
                // Placeholder reviews from the template: seeded hidden so they never go live by accident.
                Testimonial::create($t + ['is_active' => false, 'sort_order' => $i]);
            }
        }

    }
}
