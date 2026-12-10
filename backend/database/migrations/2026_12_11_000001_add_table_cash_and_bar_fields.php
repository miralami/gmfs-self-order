<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fields the proposal needs beyond the October prototype:
 *
 * - checkouts.payment_method: QRIS through Midtrans, or cash confirmed by the cashier (Batasan 4, 5).
 * - checkouts.table_number: forwarded to every gerai with its order (RM1).
 * - checkouts.order_code: short code the customer shows at the cashier desk.
 * - tenants.revenue_share_applies: false for the manager-owned bar, which has no 80:20 (Batasan 1).
 * - payment_attempts.confirmed_by: which cashier confirmed a cash payment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkouts', function (Blueprint $table) {
            $table->string('payment_method', 10)->default('qris')->after('total_amount');
            $table->unsignedSmallInteger('table_number')->nullable()->after('payment_method');
            $table->string('order_code', 20)->nullable()->unique()->after('reference');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('revenue_share_applies')->default(true)->after('is_active');
        });

        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->foreignId('confirmed_by')->nullable()->after('settled_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payment_attempts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('confirmed_by');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('revenue_share_applies');
        });

        Schema::table('checkouts', function (Blueprint $table) {
            $table->dropUnique(['order_code']);
            $table->dropColumn(['payment_method', 'table_number', 'order_code']);
        });
    }
};
