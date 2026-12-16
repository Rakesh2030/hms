<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->foreignId('bed_allotment_id')->nullable()->after('patient_id')->constrained()->nullOnDelete();
            $table->string('invoice_number')->nullable()->unique()->after('id');
            $table->string('gateway')->nullable()->after('payment_status');
            $table->string('gateway_order_id')->nullable()->index()->after('gateway');
            $table->string('transaction_id')->nullable()->unique()->after('gateway_order_id');
            $table->timestamp('paid_at')->nullable()->after('billing_date');
        });
    }

    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bed_allotment_id');
            $table->dropColumn(['invoice_number', 'gateway', 'gateway_order_id', 'transaction_id', 'paid_at']);
        });
    }
};
