<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->date('date');
            $table->timestamp('entry_time');
            $table->timestamp('exit_time')->nullable();
            $table->enum('status', ['inside', 'completed', 'auto_closed', 'paused'])->default('inside');
            $table->timestamp('pause_started_at')->nullable();
            $table->unsignedInteger('pause_minutes')->default(0);
            $table->decimal('raw_hours', 5, 2)->nullable();
            $table->decimal('payable_hours', 5, 2)->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->string('policy_applied', 50)->nullable();
            $table->enum('method', ['barcode', 'manual']);
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_attendance');
    }
};
