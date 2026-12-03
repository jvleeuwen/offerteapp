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
        Schema::table('organisations', function (Blueprint $table) {
            $table->string('logo')->nullable()->after('prefix');
            $table->string('primary_color', 20)->default('#1e293b')->after('logo');
            $table->string('secondary_color', 20)->default('#3b82f6')->after('primary_color');
            $table->text('quote_footer')->nullable()->after('phone');
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organisations', function (Blueprint $table) {
            //
        });
    }
};
