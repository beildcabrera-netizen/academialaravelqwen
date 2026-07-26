<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->date('date');
            $table->timestamp('entry_time');
            $table->time('schedule_window_start');
            $table->time('schedule_window_end');
            $table->unsignedInteger('minutes_late')->default(0);
            $table->boolean('is_within_window');
            $table->enum('method', ['barcode', 'manual']);
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_attendance');
    }
};
