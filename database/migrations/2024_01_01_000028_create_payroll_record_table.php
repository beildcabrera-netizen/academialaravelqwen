<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_record', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('raw_hours', 5, 2)->nullable();
            $table->decimal('payable_hours', 5, 2)->nullable();
            $table->decimal('hourly_rate_snapshot', 10, 2)->nullable();
            $table->decimal('fixed_salary_snapshot', 10, 2)->nullable();
            $table->decimal('suggested_amount', 10, 2);
            $table->decimal('paid_amount', 10, 2);
            $table->enum('payment_method', ['cash', 'transfer', 'other'])->nullable();
            $table->text('justification')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_record');
    }
};
