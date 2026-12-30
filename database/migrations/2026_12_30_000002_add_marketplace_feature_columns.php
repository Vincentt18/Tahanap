<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 5)->nullable();
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->unsignedInteger('view_count')->default(0);
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->unsignedInteger('monthly_utilities')->nullable();
        });

        Schema::table('photos', function (Blueprint $table) {
            $table->string('thumbnail_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('photos', fn (Blueprint $table) => $table->dropColumn('thumbnail_path'));
        Schema::table('rooms', fn (Blueprint $table) => $table->dropColumn('monthly_utilities'));
        Schema::table('listings', fn (Blueprint $table) => $table->dropColumn('view_count'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('locale'));
    }
};
