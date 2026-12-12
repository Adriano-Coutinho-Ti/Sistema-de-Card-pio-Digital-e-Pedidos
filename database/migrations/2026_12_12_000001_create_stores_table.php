<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('slug', 60)->unique();
            $table->string('legal_name')->nullable();
            $table->string('cnpj', 18)->nullable();
            $table->string('address')->nullable();
            $table->string('privacy_email')->nullable();
            $table->string('abuse_email')->nullable();
            $table->enum('status', ['active', 'suspended', 'cancelled', 'trial'])->default('trial');
            $table->decimal('marketplace_fee_percent', 5, 2)->default(1.00);
            $table->text('mp_access_token_encrypted')->nullable();
            $table->text('mp_refresh_token_encrypted')->nullable();
            $table->string('mp_user_id')->nullable();
            $table->timestamp('mp_token_expires_at')->nullable();
            $table->string('evolution_instance_name')->nullable();
            $table->string('evolution_status')->default('disconnected');
            $table->json('settings_json')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
