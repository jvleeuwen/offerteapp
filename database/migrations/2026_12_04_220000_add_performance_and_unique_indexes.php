<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->unique(['organisation_id', 'quote_number'], 'quotes_org_number_unique');
            $table->index(['organisation_id', 'status', 'quote_date'], 'quotes_org_status_date_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unique(['organisation_id', 'order_number'], 'orders_org_number_unique');
            $table->index(['organisation_id', 'payment_status', 'order_date'], 'orders_org_payment_date_idx');
        });

        Schema::table('mileage_logs', function (Blueprint $table) {
            $table->index(['organisation_id', 'trip_date'], 'mileage_org_trip_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropUnique('quotes_org_number_unique');
            $table->dropIndex('quotes_org_status_date_idx');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique('orders_org_number_unique');
            $table->dropIndex('orders_org_payment_date_idx');
        });

        Schema::table('mileage_logs', function (Blueprint $table) {
            $table->dropIndex('mileage_org_trip_date_idx');
        });
    }
};
