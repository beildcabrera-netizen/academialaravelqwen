<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('attendance_required')->default(false);
            $table->enum('salary_type', ['none', 'hourly', 'daily', 'weekly', 'biweekly', 'monthly'])->default('none');
            $table->enum('payment_basis', ['per_hour', 'per_day', 'fixed'])->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->decimal('fixed_salary', 10, 2)->nullable();
            $table->enum('attendance_policy', ['hourly_professor', 'fixed_staff'])->nullable();
            $table->date('hire_date');
            $table->date('termination_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
