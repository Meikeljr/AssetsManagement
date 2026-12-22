<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutations', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_no')->index();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('affiliation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->index();
            $table->date('mutation_date')->index();
            $table->text('notes')->nullable();
            $table->foreignId('from_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('previous_mutation_id')->nullable()->constrained('mutations')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('accounts')->nullOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['item_id', 'returned_at', 'cancelled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutations');
    }
};
