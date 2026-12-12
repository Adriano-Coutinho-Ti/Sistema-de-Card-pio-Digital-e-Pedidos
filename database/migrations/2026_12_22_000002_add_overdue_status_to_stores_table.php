<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->enum('status', ['active', 'suspended', 'cancelled', 'trial', 'overdue'])->default('trial')->change();
            $table->string('status_before_suspension', 20)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        DB::table('stores')->where('status', 'overdue')->update(['status' => 'active']);

        Schema::table('stores', function (Blueprint $table) {
            $table->enum('status', ['active', 'suspended', 'cancelled', 'trial'])->default('trial')->change();
            $table->dropColumn('status_before_suspension');
        });
    }
};
