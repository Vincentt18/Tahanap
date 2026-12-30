<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversation_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reported_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 30);
            $table->text('details')->nullable();
            $table->json('transcript');
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->unique(['inquiry_id', 'user_id']);
            $table->index(['status', 'updated_at']);
        });

        Schema::create('place_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20);
            $table->string('address');
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('move_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->date('moved_in_on');
            $table->boolean('changed_room')->default(false);
            $table->timestamps();

            $table->unique(['listing_id', 'user_id']);
        });

        DB::table('amenities')->insertOrIgnore(array_map(fn (array $amenity): array => [
            'name' => $amenity[0],
            'slug' => $amenity[1],
            'category' => 'amenity',
            'created_at' => now(),
            'updated_at' => now(),
        ], [
            ['Air conditioning', 'air-conditioning'],
            ['Own bathroom', 'own-bathroom'],
            ['Parking', 'parking'],
        ]));
    }

    /**
     * The new amenities stay, because landlords may already use them.
     */
    public function down(): void
    {
        Schema::dropIfExists('move_ins');
        Schema::dropIfExists('place_suggestions');
        Schema::dropIfExists('conversation_reports');
    }
};
