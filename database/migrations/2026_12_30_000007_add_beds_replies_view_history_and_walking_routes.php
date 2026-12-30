<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->unsignedSmallInteger('occupied_beds')->default(0);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->text('landlord_reply')->nullable();
            $table->timestamp('landlord_replied_at')->nullable();
        });

        Schema::create('listing_view_days', function (Blueprint $table) {
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->date('viewed_on');
            $table->unsignedInteger('views')->default(0);
            $table->primary(['listing_id', 'viewed_on']);
            $table->index('viewed_on');
        });

        Schema::create('walking_routes', function (Blueprint $table) {
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reference_point_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('meters')->nullable();
            $table->primary(['listing_id', 'reference_point_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('walking_routes');
        Schema::dropIfExists('listing_view_days');
        Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn(['landlord_reply', 'landlord_replied_at']));
        Schema::table('rooms', fn (Blueprint $table) => $table->dropColumn('occupied_beds'));
    }
};
