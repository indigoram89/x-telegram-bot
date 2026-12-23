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
        Schema::table('processed_posts', function (Blueprint $table) {
            $table->string('telegram_message_id')->nullable()->after('telegram_sent_at');
            $table->index('telegram_message_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('processed_posts', function (Blueprint $table) {
            $table->dropIndex(['telegram_message_id']);
            $table->dropColumn('telegram_message_id');
        });
    }
};
