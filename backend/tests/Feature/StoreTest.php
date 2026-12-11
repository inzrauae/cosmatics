<?php

namespace Tests\Feature;

use App\Mail\NewOrderAdmin;
use App\Mail\OrderConfirmation;
use App\Mail\OrderStatusUpdated;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
    }

    private function orderPayload(array $over = []): array
    {
        return array_merge([
            'name' => 'Nimali Perera', 'phone' => '077 123 4567', 'email' => 'nimali@example.com',
            'address' => '12 Temple Rd', 'city' => 'Nugegoda', 'district' => 'Colombo', 'notes' => '',
            'payment' => 'Cash on Delivery', 'promo' => null,
            'items' => [['id' => 'ordinary-niacinamide', 'qty' => 2], ['id' => 'cerave-foaming-cleanser', 'qty' => 1]],
        ], $over);
    }

    public function test_data_js_exposes_catalogue_in_storefront_shape(): void
    {
        $res = $this->get('/js/data.js')->assertOk()->assertHeader('Content-Type', 'application/javascript; charset=UTF-8');
        $js = $res->getContent();
        foreach (['const STORE =', 'const CATEGORIES =', 'const PRODUCTS =', 'const TESTIMONIALS =', 'const DISTRICTS =', '"WELCOME10": 10', '"id": "cerave-moisturising-cream"'] as $needle) {
            $this->assertStringContainsString($needle, $js);
        }
        $this->assertStringNotContainsString('notifyEmail', $js);
    }

    public function test_hidden_products_are_not_in_data_js(): void
    {
        Product::where('slug', 'ordinary-lip-balm')->update(['is_active' => false]);
        $this->assertStringNotContainsString('ordinary-lip-balm', $this->get('/js/data.js')->getContent());
    }

    public function test_order_is_priced_on_server_and_stock_decremented(): void
    {
        $res = $this->postJson('/api/orders', $this->orderPayload(['items' => [
            ['id' => 'ordinary-niacinamide', 'qty' => 2, 'price' => 1], // client price must be ignored
        ]]))->assertCreated();

        $o = $res->json('order');
        $this->assertMatchesRegularExpression('/^AG\d{6}$/', $o['no']);
        $this->assertSame(7900, $o['totals']['subtotal']);
        $this->assertSame(400, $o['totals']['shipping']);
        $this->assertSame(8300, $o['totals']['total']);
        $this->assertSame('0771234567', $o['customer']['phone']);
        $this->assertSame(28, Product::where('slug', 'ordinary-niacinamide')->value('stock'));

        Mail::assertSent(NewOrderAdmin::class);
        Mail::assertSent(OrderConfirmation::class, fn ($m) => $m->hasTo('nimali@example.com'));
    }

    public function test_promo_and_free_shipping(): void
    {
        $o = $this->postJson('/api/orders', $this->orderPayload([
            'promo' => 'welcome10',
            'items' => [['id' => 'cerave-moisturising-cream', 'qty' => 2]], // 15900
        ]))->assertCreated()->json('order');

        $this->assertSame(1590, $o['totals']['discount']);
        $this->assertSame(0, $o['totals']['shipping']);
        $this->assertSame(14310, $o['totals']['total']);
        $this->assertSame(1, PromoCode::where('code', 'WELCOME10')->value('used_count'));
    }

    public function test_cannot_order_more_than_stock(): void
    {
        $this->postJson('/api/orders', $this->orderPayload(['items' => [['id' => 'dr-rashel-24k-gold-serum', 'qty' => 5]]]))
            ->assertStatus(422)->assertJsonValidationErrors('items');
        $this->assertSame(0, Order::count());
        $this->assertSame(4, Product::where('slug', 'dr-rashel-24k-gold-serum')->value('stock'));
    }

    public function test_order_validation(): void
    {
        $this->postJson('/api/orders', $this->orderPayload(['phone' => '12345', 'district' => 'Atlantis', 'items' => []]))
            ->assertStatus(422)->assertJsonValidationErrors(['phone', 'district', 'items']);
    }

    public function test_tracking_requires_matching_phone(): void
    {
        $no = $this->postJson('/api/orders', $this->orderPayload())->json('order.no');

        $this->getJson("/api/orders/$no?phone=0779999999")->assertNotFound();
        $this->getJson("/api/orders/$no?phone=%2B94771234567")->assertOk()
            ->assertJsonPath('order.status', 'placed')
            ->assertJsonPath('order.city', 'Nugegoda')
            ->assertJsonMissingPath('order.customer');
    }

    public function test_reviews_need_approval(): void
    {
        $this->postJson('/api/products/ordinary-niacinamide/reviews', ['name' => 'A', 'text' => 'Great', 'rating' => 5])->assertCreated();
        $this->getJson('/api/products/ordinary-niacinamide/reviews')->assertJsonCount(0, 'reviews');

        Review::query()->update(['is_approved' => true]);
        $this->getJson('/api/products/ordinary-niacinamide/reviews')->assertJsonCount(1, 'reviews');
    }

    public function test_contact_and_newsletter(): void
    {
        $this->postJson('/api/contact', ['name' => 'A', 'message' => 'Hello', 'topic' => 'My order'])->assertCreated();
        $this->postJson('/api/newsletter', ['email' => 'A@Example.com'])->assertCreated();
        $this->postJson('/api/newsletter', ['email' => 'a@example.com'])->assertCreated();
        $this->assertDatabaseCount('subscribers', 1);
        $this->assertDatabaseCount('contact_messages', 1);
    }

    public function test_admin_requires_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_admin_pages_render(): void
    {
        $this->postJson('/api/orders', $this->orderPayload());
        $this->postJson('/api/contact', ['name' => 'A', 'message' => 'Hello']);
        $admin = User::first();
        $order = Order::first();
        $product = Product::first();

        foreach (['/admin', '/admin/orders', "/admin/orders/{$order->id}", "/admin/orders/{$order->id}/print", '/admin/orders/export',
            '/admin/products', '/admin/products/create', "/admin/products/{$product->id}/edit", '/admin/categories',
            '/admin/categories/create', '/admin/promo-codes', '/admin/promo-codes/create', '/admin/testimonials',
            '/admin/reviews', '/admin/messages', '/admin/messages/'.\App\Models\ContactMessage::first()->id, '/admin/subscribers', '/admin/subscribers/export',
            '/admin/settings', '/admin/users'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_cancelling_order_restores_stock_and_emails_customer(): void
    {
        $this->postJson('/api/orders', $this->orderPayload(['items' => [['id' => 'ordinary-niacinamide', 'qty' => 3]]]));
        $order = Order::first();

        $this->actingAs(User::first())->put("/admin/orders/{$order->id}", [
            'status' => 'cancelled', 'payment_status' => 'unpaid', 'notify' => 1, 'status_note' => 'Customer asked',
        ])->assertRedirect();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(30, Product::where('slug', 'ordinary-niacinamide')->value('stock'));
        $this->assertSame(2, $order->history()->count());
        Mail::assertSent(OrderStatusUpdated::class);
    }

    public function test_admin_can_create_product_and_update_settings(): void
    {
        $admin = User::first();
        $this->actingAs($admin)->post('/admin/products', [
            'brand' => 'Test', 'name' => 'Serum', 'price' => 1000, 'stock' => 5, 'main_category' => 'serum',
            'extra_categories' => ['skincare'], 'benefits' => "One\nTwo", 'skin' => 'Oily, Dry', 'is_active' => 1,
        ])->assertRedirect();
        $p = Product::where('slug', 'test-serum')->firstOrFail();
        $this->assertSame(['skincare', 'serum'], $p->categories);
        $this->assertSame(['One', 'Two'], $p->benefits);

        $this->actingAs($admin)->put('/admin/settings', [
            'name' => 'AuraGlow', 'whatsapp' => '94771112222', 'phone' => '+94 77 111 2222', 'email' => 'a@b.lk',
            'online_days' => [1, 2], 'online_open' => 9, 'online_close' => 18, 'shippingFee' => 500,
            'freeShippingOver' => 8000, 'deliveryDays' => '1–3 days', 'confirmWithinHours' => 12,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $js = $this->get('/js/data.js')->getContent();
        $this->assertStringContainsString('"whatsapp": "94771112222"', $js);
        $this->assertStringContainsString('"shippingFee": 500', $js);
    }

    public function test_installer_is_disabled_without_key(): void
    {
        $this->get('/install?key=')->assertNotFound();
    }

    public function test_reseeding_does_not_restore_deleted_catalogue_items(): void
    {
        PromoCode::where('code', 'WELCOME10')->delete();
        Product::where('slug', 'ordinary-lip-balm')->delete();
        $this->seed(DatabaseSeeder::class);

        $this->assertFalse(PromoCode::where('code', 'WELCOME10')->exists());
        $this->assertFalse(Product::where('slug', 'ordinary-lip-balm')->exists());
        $this->assertStringNotContainsString('_catalog_seeded', $this->get('/js/data.js')->getContent());
    }
}
