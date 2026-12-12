<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('description', 500)->nullable();
            $table->decimal('price_monthly', 10, 2);
            $table->unsignedSmallInteger('billing_cycle_days')->default(30);
            $table->unsignedSmallInteger('trial_days')->default(7);
            $table->unsignedInteger('max_products')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value_encrypted')->nullable();
            $table->boolean('is_secret')->default(true);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // Auditoria no banco: os arquivos de log do servidor se perdem a cada implantação.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('action', 60);
            $table->unsignedBigInteger('store_id')->nullable()->index();
            $table->json('details')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('saas_plans');
    }
};
