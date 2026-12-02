<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });

        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->timestamps();
        });

        // Log of AI assistant conversations (useful for analytics / improving prompts)
        Schema::create('ai_chat_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('feature', 30)->default('chat'); // chat | finder | doctor | description
            $table->text('prompt');
            $table->text('response')->nullable();
            $table->string('source', 20)->default('offline'); // llm | offline
            $table->timestamps();
        });

        // Remove duplicate reviews (keep latest) before enforcing one review per user per product
        $dupes = DB::table('reviews')
            ->select('product_id', 'user_id', DB::raw('MAX(id) as keep_id'))
            ->groupBy('product_id', 'user_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();
        foreach ($dupes as $d) {
            DB::table('reviews')->where('product_id', $d->product_id)->where('user_id', $d->user_id)
                ->where('id', '!=', $d->keep_id)->delete();
        }

        Schema::table('reviews', function (Blueprint $table) {
            $table->unique(['product_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'user_id']);
        });
        Schema::dropIfExists('ai_chat_logs');
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('wishlists');
    }
};
