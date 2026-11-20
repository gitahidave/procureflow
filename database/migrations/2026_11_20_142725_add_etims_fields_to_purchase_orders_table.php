<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('invoice_number')->nullable()->unique()->after('status');
            $table->decimal('subtotal_amount', 12, 2)->nullable()->after('total_amount');
            $table->decimal('vat_rate', 5, 2)->default(16.00)->after('subtotal_amount');
            $table->decimal('vat_amount', 12, 2)->nullable()->after('vat_rate');
            $table->string('etims_status')->default('pending')->after('vat_amount'); // pending | transmitted | simulated | failed
            $table->string('etims_cu_id')->nullable()->after('etims_status');
            $table->string('etims_cu_invoice_no')->nullable()->after('etims_cu_id');
            $table->text('etims_receipt_signature')->nullable()->after('etims_cu_invoice_no');
            $table->string('etims_qr_url')->nullable()->after('etims_receipt_signature');
            $table->timestamp('etims_transmitted_at')->nullable()->after('etims_qr_url');
            $table->text('etims_response_message')->nullable()->after('etims_transmitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_number',
                'subtotal_amount',
                'vat_rate',
                'vat_amount',
                'etims_status',
                'etims_cu_id',
                'etims_cu_invoice_no',
                'etims_receipt_signature',
                'etims_qr_url',
                'etims_transmitted_at',
                'etims_response_message',
            ]);
        });
    }
};
