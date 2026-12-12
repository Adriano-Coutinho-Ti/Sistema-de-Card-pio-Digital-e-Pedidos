<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consent_logs', function (Blueprint $table) {
            $table->id();
            // Sem chave estrangeira: excluir o usuário não pode alterar a trilha.
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('session_token', 64)->nullable()->index();
            $table->char('ip_hash', 64);
            $table->string('user_agent', 512)->nullable();
            $table->enum('consent_type', ['terms_privacy', 'marketing_email', 'analytics_cookies',
                'marketing_pixels', 'parental_authorization']);
            $table->boolean('granted');
            $table->string('policy_version', 40);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_logs');
    }
};
