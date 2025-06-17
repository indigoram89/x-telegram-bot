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
        Schema::create('processed_posts', function (Blueprint $table) {
            $table->id();
            $table->string('x_post_id')->unique();
            $table->string('author_username');
            $table->string('author_name');
            $table->text('content');
            $table->json('media_urls')->nullable();
            $table->dateTime('x_created_at');
            $table->dateTime('telegram_sent_at')->nullable();
            $table->timestamps();
            
            $table->index('x_created_at');
            $table->index('telegram_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('processed_posts');
    }
};
