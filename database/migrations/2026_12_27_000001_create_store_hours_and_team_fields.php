<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STORE_FIELDS = ['slogan', 'logo_path', 'banner_path', 'primary_color', 'zip_code', 'street',
        'street_number', 'address_complement', 'district', 'city', 'state', 'support_phone', 'manual_status'];

    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->string('slogan', 160)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('banner_path')->nullable();
            $table->char('primary_color', 7)->nullable();
            $table->string('zip_code', 8)->nullable();
            $table->string('street', 150)->nullable();
            $table->string('street_number', 20)->nullable();
            $table->string('address_complement', 80)->nullable();
            $table->string('district', 80)->nullable();
            $table->string('city', 80)->nullable();
            $table->char('state', 2)->nullable();
            $table->string('support_phone', 13)->nullable();
            $table->string('manual_status', 10)->nullable(); // vazio = segue os horários
        });

        Schema::create('store_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = domingo
            $table->boolean('is_open')->default(false);
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->time('second_open_time')->nullable();
            $table->time('second_close_time')->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'day_of_week']);
        });

        Schema::table('store_users', function (Blueprint $table) {
            $table->string('position', 20)->nullable()->after('role');
            $table->boolean('created_account')->default(false)->after('is_active');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('must_change_password'));
        Schema::table('store_users', fn (Blueprint $table) => $table->dropColumn(['position', 'created_account']));
        Schema::dropIfExists('store_hours');
        Schema::table('stores', fn (Blueprint $table) => $table->dropColumn(self::STORE_FIELDS));
    }
};
