<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installment_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('contract_number');
            $table->date('contract_date');
            $table->unsignedBigInteger('cash_price');
            $table->string('markup_type')->default('none');
            $table->decimal('markup_value', 15, 2)->default(0);
            $table->unsignedBigInteger('markup_amount')->default(0);
            $table->unsignedBigInteger('total_price');
            $table->unsignedBigInteger('down_payment')->default(0);
            $table->unsignedBigInteger('financed_amount');
            $table->unsignedSmallInteger('installments_count');
            $table->string('frequency')->default('monthly');
            $table->date('first_due_date');
            $table->string('status')->default('active');
            $table->string('guarantor_name')->nullable();
            $table->string('guarantor_phone')->nullable();
            $table->text('guarantor_address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'contract_number']);
            $table->index(['tenant_id', 'customer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_contracts');
    }
};
