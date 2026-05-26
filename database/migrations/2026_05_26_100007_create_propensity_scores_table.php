<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('propensity_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            
            // Scoring data
            $table->integer('overall_score')->comment('0-100 score');
            $table->integer('recency_score')->nullable();
            $table->integer('frequency_score')->nullable();
            $table->integer('engagement_score')->nullable();
            
            // Explanation
            $table->text('explanation')->nullable();
            
            // Metadata for future enhancements
            $table->json('signal_breakdown')->nullable();
            
            $table->timestamp('calculated_at');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            
            // Unique per user-brand combination
            $table->unique(['user_id', 'brand_id']);
            
            $table->index('user_id');
            $table->index('brand_id');
            $table->index('overall_score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('propensity_scores');
    }
};
