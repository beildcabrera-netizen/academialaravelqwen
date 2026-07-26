<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->foreignId('professor_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->unsignedInteger('capacity');
            $table->unsignedInteger('enrolled_count')->default(0);
            $table->time('start_time');
            $table->time('end_time');
            $table->string('days_of_week', 20);
            $table->unsignedInteger('tolerance_minutes')->default(15);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_groups');
    }
};
