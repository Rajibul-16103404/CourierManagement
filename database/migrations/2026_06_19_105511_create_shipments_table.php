<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number')->unique();
            $table->string('sender_name');
            $table->string('sender_phone');
            $table->text('sender_address');
            $table->string('sender_email')->nullable();
            $table->string('recipient_name');
            $table->string('recipient_phone');
            $table->text('recipient_address');
            $table->string('recipient_city');
            $table->string('recipient_postal_code')->nullable();
            $table->decimal('weight', 8, 2); // In kg
            $table->string('type'); // document, parcel, box
            $table->string('delivery_mode'); // standard, express, overnight
            $table->string('payment_method'); // prepaid, cod
            $table->decimal('cod_amount', 10, 2)->default(0.00);
            $table->decimal('shipping_charge', 10, 2);
            $table->string('status')->default('pending'); // pending, picked_up, in_transit, out_for_delivery, delivered, cancelled
            $table->text('notes')->nullable();
            
            $table->foreignId('rider_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
