<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_record', function (Blueprint $table) {
            $table->string('salary_type_snapshot', 20)->nullable()->after('fixed_salary_snapshot');
            $table->string('attendance_policy_snapshot', 50)->nullable()->after('salary_type_snapshot');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_record', function (Blueprint $table) {
            $table->dropColumn(['salary_type_snapshot', 'attendance_policy_snapshot']);
        });
    }
};
