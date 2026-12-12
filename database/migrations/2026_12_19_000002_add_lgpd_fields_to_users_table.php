<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('parental_consent_relationship', 20)->nullable()->after('parental_consent_name');
            $table->string('marketing_unsubscribe_token', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['parental_consent_relationship', 'marketing_unsubscribe_token']);
        });
    }
};
