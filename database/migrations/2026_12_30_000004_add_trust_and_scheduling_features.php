<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->index();
            $table->string('suspension_reason', 1000)->nullable();
            $table->foreignId('suspended_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->timestamp('availability_confirmed_at')->nullable();
            $table->timestamp('availability_reminded_at')->nullable();
            $table->timestamp('paused_at')->nullable();
        });

        Schema::create('landlord_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 30);
            $table->string('document_path')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('rejection_reason', 1000)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('visiting_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();
            $table->unique(['listing_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visiting_hours');
        Schema::dropIfExists('landlord_verifications');

        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn(['availability_confirmed_at', 'availability_reminded_at', 'paused_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('suspended_by');
            $table->dropIndex(['suspended_at']);
            $table->dropColumn(['suspended_at', 'suspension_reason']);
        });
    }
};
