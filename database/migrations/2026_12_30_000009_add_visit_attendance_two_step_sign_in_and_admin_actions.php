<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visit_requests', function (Blueprint $table) {
            $table->dateTime('reminded_for')->nullable();
            $table->boolean('tenant_attended')->nullable();
            $table->boolean('landlord_attended')->nullable();
            $table->boolean('attendance_decision')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_step')->default(0);
        });

        Schema::create('admin_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('admin_name');
            $table->string('action', 40);
            $table->string('subject');
            $table->text('details')->nullable();
            $table->timestamps();
            $table->index('created_at');
            $table->index(['action', 'created_at']);
        });

        // Tenants who already reviewed a place have told us that they visited it.
        DB::table('visit_requests')
            ->where('status', 'confirmed')
            ->where('requested_at', '<=', now())
            ->whereExists(fn (Builder $query) => $query->select(DB::raw(1))
                ->from('reviews')
                ->whereColumn('reviews.user_id', 'visit_requests.user_id')
                ->whereColumn('reviews.listing_id', 'visit_requests.listing_id'))
            ->update(['tenant_attended' => true]);
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_actions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_last_step']);
        });

        Schema::table('visit_requests', function (Blueprint $table) {
            $table->dropColumn(['reminded_for', 'tenant_attended', 'landlord_attended', 'attendance_decision']);
        });
    }
};
