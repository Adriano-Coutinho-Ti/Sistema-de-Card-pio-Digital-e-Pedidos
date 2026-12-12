<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('email');
            $table->date('birth_date')->nullable()->after('phone');
            $table->boolean('is_platform_dev')->default(false)->after('password');
            $table->boolean('marketing_opt_in')->default(false);
            $table->timestamp('marketing_opt_in_at')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('privacy_accepted_at')->nullable();
            $table->string('parental_consent_name')->nullable();
            $table->string('parental_consent_document_hash')->nullable();
            $table->timestamp('parental_consent_at')->nullable();
        });

        Schema::create('store_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['owner', 'staff', 'courier']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['store_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_users');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'birth_date', 'is_platform_dev', 'marketing_opt_in', 'marketing_opt_in_at',
                'terms_accepted_at', 'privacy_accepted_at', 'parental_consent_name',
                'parental_consent_document_hash', 'parental_consent_at']);
        });
    }
};
