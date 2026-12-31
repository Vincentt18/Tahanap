<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Empty means the landlord has not said, so old rooms never show a rule nobody chose.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->string('visitor_rule', 20)->nullable();
            $table->boolean('pets_allowed')->nullable();
            $table->boolean('smoking_allowed')->nullable();
            $table->unsignedSmallInteger('minimum_stay_months')->nullable();
            $table->unsignedSmallInteger('advance_months')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('rooms', fn (Blueprint $table) => $table->dropColumn([
            'visitor_rule', 'pets_allowed', 'smoking_allowed', 'minimum_stay_months', 'advance_months',
        ]));
    }
};
