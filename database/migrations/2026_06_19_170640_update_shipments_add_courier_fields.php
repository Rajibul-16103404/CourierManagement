<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('origin_branch_id')->nullable()->after('created_by')
                ->constrained('branches')->nullOnDelete();
            $table->foreignId('current_hub_id')->nullable()->after('origin_branch_id')
                ->constrained('hubs')->nullOnDelete();
            $table->string('otp_code', 6)->nullable()->after('current_hub_id');
            $table->timestamp('otp_verified_at')->nullable()->after('otp_code');
            $table->timestamp('picked_up_at')->nullable()->after('otp_verified_at');
            $table->timestamp('delivered_at')->nullable()->after('picked_up_at');
            $table->string('delivery_proof')->nullable()->after('delivered_at'); // photo path
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropForeign(['origin_branch_id']);
            $table->dropForeign(['current_hub_id']);
            $table->dropColumn(['origin_branch_id', 'current_hub_id', 'otp_code', 'otp_verified_at', 'picked_up_at', 'delivered_at', 'delivery_proof']);
        });
    }
};
