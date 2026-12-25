<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('installment_contract_id')->nullable()->after('invoice_id')->constrained()->restrictOnDelete();
            // Payments recorded before installments existed settle the old balance.
            $table->string('kind')->default('legacy')->after('installment_contract_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('installment_contract_id');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('kind');
        });
    }
};
