<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable(); // JSON-encoded
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('label');
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();          // used as the product "id" on the storefront
            $table->string('brand');
            $table->string('name');
            $table->string('size', 50)->nullable();
            $table->string('short', 500)->nullable();
            $table->unsignedInteger('price');           // whole LKR
            $table->unsignedInteger('compare_at')->nullable();
            $table->integer('stock')->default(0);
            $table->string('tag', 40)->nullable();
            $table->json('images')->nullable();
            $table->json('categories')->nullable();     // ordered list of category slugs; last = main
            $table->json('skin')->nullable();
            $table->json('benefits')->nullable();
            $table->text('description')->nullable();
            $table->text('how_to')->nullable();
            $table->json('ingredients')->nullable();
            $table->string('expiry', 20)->nullable();
            $table->string('origin', 80)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedTinyInteger('percent');
            $table->boolean('is_active')->default(true);
            $table->date('expires_at')->nullable();
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 20)->unique();
            $table->string('customer_name');
            $table->string('phone', 20)->index();
            $table->string('email')->nullable();
            $table->string('address');
            $table->string('city', 100);
            $table->string('district', 50);
            $table->text('notes')->nullable();
            $table->string('payment_method', 30);
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('status', 20)->default('placed')->index();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('discount')->default(0);
            $table->string('promo_code', 40)->nullable();
            $table->unsignedTinyInteger('promo_percent')->default(0);
            $table->unsignedInteger('shipping')->default(0);
            $table->unsignedInteger('total');
            $table->string('courier', 80)->nullable();
            $table->string('tracking_no', 80)->nullable();
            $table->text('admin_note')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_slug');
            $table->string('name');
            $table->string('size', 50)->nullable();
            $table->unsignedInteger('price');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('line_total');
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('title', 120)->nullable();
            $table->text('text');
            $table->unsignedTinyInteger('rating');
            $table->boolean('is_approved')->default(false);
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('city', 80)->nullable();
            $table->text('text');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('topic', 60)->nullable();
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['contact_messages', 'subscribers', 'testimonials', 'reviews', 'order_status_histories',
            'order_items', 'orders', 'promo_codes', 'products', 'categories', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
