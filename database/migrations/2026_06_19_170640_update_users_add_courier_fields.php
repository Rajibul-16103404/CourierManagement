<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->foreignId('branch_id')->nullable()->after('phone')
                ->constrained('branches')->nullOnDelete();
            $table->foreignId('hub_id')->nullable()->after('branch_id')
                ->constrained('hubs')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('hub_id');

            // Expand role — drop old default and re-add
            $table->string('role')->default('customer')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['hub_id']);
            $table->dropColumn(['phone', 'branch_id', 'hub_id', 'is_active']);
        });
    }
};
