<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Consumer demographics
            $table->string('phone')->nullable()->after('email');
            $table->string('country')->nullable()->after('phone');
            $table->string('city')->nullable()->after('country');
            $table->string('state')->nullable()->after('city');
            $table->string('postal_code')->nullable()->after('state');
            
            // Registration and lifecycle data
            $table->string('acquisition_source')->nullable()->after('postal_code'); // direct, organic, referral, paid_ads
            $table->string('lifecycle_stage')->default('prospect')->after('acquisition_source'); // prospect, customer, loyal, dormant
            $table->decimal('lifetime_value', 12, 2)->default(0)->after('lifecycle_stage');
            $table->timestamp('last_active_at')->nullable()->after('lifetime_value');
            $table->timestamp('last_purchase_at')->nullable()->after('last_active_at');
            
            // Additional consumer attributes
            $table->text('preferences')->nullable()->after('last_purchase_at'); // JSON field for preferences
            $table->boolean('is_active')->default(true)->after('preferences');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'country', 'city', 'state', 'postal_code',
                'acquisition_source', 'lifecycle_stage', 'lifetime_value',
                'last_active_at', 'last_purchase_at', 'preferences', 'is_active'
            ]);
        });
    }
};
