<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            
            // Event classification
            $table->string('event_type'); // purchase, app_opened, content_viewed, wish_list_added, review_submitted, etc.
            $table->string('event_category'); // transactions, engagement nd content_interaction
            
            // Event details
            $table->decimal('value', 12, 2)->nullable(); // transaction amount
            $table->string('product_id')->nullable();
            $table->string('product_name')->nullable();
            $table->text('metadata')->nullable(); 
            
            $table->timestamp('event_timestamp');
            $table->timestamps();
            
   
            $table->index('user_id');
            $table->index('brand_id');
            $table->index('event_type');
            $table->index('event_timestamp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_events');
    }
};
