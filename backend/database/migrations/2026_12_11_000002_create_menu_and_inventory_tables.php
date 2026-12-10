<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menu management and ingredient-based inventory (deliver more, not promised in Bab III).
 *
 * - categories: global menu categories, managed by the pengelola.
 * - ingredients: stock of one gerai, as a whole number in its own unit (gram, ml, pcs).
 * - product_ingredients / addon_ingredients: the recipe, ingredient use per portion.
 * - addons + addon_product: extras a gerai offers on some of its menu items.
 * - checkout_item_addons: name and price snapshot of the add-ons in an order.
 * - inventory_movements: ledger of every stock change (order, release, restock, correction).
 *
 * Nothing here cascades into orders: menu items, add-ons and gerai are archived, never deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('outlet_id')->constrained()->nullOnDelete();
            $table->string('description', 500)->nullable()->after('name');
            $table->boolean('is_available')->default(true)->after('is_active');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('role');
        });

        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->string('unit', 10);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('product_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['product_id', 'ingredient_id']);
        });

        Schema::create('addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->unsignedInteger('price');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('addon_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('addon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['addon_id', 'ingredient_id']);
        });

        Schema::create('addon_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['product_id', 'addon_id']);
        });

        Schema::table('checkout_items', function (Blueprint $table) {
            $table->unsignedInteger('addons_amount')->default(0)->after('unit_price');
        });

        Schema::create('checkout_item_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained()->restrictOnDelete();
            $table->string('addon_name', 80);
            $table->unsignedInteger('price');
            $table->timestamps();
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $table->foreignId('checkout_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('change');
            $table->unsignedInteger('stock_after');
            $table->string('reason', 20); // pesanan|batal|restok|koreksi
            $table->string('note', 200)->nullable();
            $table->timestamps();

            $table->index(['checkout_id', 'reason']);
            $table->index(['ingredient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('checkout_item_addons');

        Schema::table('checkout_items', function (Blueprint $table) {
            $table->dropColumn('addons_amount');
        });

        Schema::dropIfExists('addon_product');
        Schema::dropIfExists('addon_ingredients');
        Schema::dropIfExists('addons');
        Schema::dropIfExists('product_ingredients');
        Schema::dropIfExists('ingredients');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['description', 'is_available']);
        });

        Schema::dropIfExists('categories');
    }
};
