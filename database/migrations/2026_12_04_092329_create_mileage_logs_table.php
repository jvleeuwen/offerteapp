<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mileage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->date('trip_date');
            $table->string('from_address');
            $table->string('to_address');
            $table->boolean('is_round_trip')->default(true); // heen en terug
            $table->decimal('distance_km', 8, 2);            // totaal gereden km (incl. retour indien aangevinkt)
            $table->decimal('rate_per_km', 6, 3);            // vergoeding per km op moment van rit
            $table->decimal('total_deduction', 10, 2);       // afstand * tarief (aftrekbaar van winst)
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mileage_logs');
    }
};
