<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_seen_reply_id')->default(0);
            $table->unsignedBigInteger('landlord_seen_reply_id')->default(0);
        });

        $latestReplyId = DB::raw('(select coalesce(max(inquiry_replies.id), 0) from inquiry_replies where inquiry_replies.inquiry_id = inquiries.id)');
        DB::table('inquiries')->update([
            'tenant_seen_reply_id' => $latestReplyId,
            'landlord_seen_reply_id' => $latestReplyId,
        ]);
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropColumn(['tenant_seen_reply_id', 'landlord_seen_reply_id']);
        });
    }
};
