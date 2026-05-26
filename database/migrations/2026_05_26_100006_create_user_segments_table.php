<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('segment_id')->constrained()->cascadeOnDelete();
            
            // Score and reasoning for the segment qualification
            $table->decimal('score', 5, 2)->nullable();
            $table->text('reason')->nullable();
            
            // Lifecycle of segment membership
            $table->timestamp('qualified_at');
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            
            $table->timestamps();
            
            // A user can belong to each segment only once
            $table->unique(['user_id', 'segment_id']);
            
            // Indexes
            $table->index('user_id');
            $table->index('segment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_segments');
    }
};
