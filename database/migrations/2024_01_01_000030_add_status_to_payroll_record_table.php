<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_record', function (Blueprint $table) {
            $table->enum('status', ['draft', 'approved', 'paid'])->default('draft')->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_record', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
