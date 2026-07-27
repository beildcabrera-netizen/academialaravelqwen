<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration adds missing fields to academic_payments table that are used by PaymentService
     * but were not included in the original migration.
     */
    public function up(): void
    {
        if (!Schema::hasTable('academic_payments')) {
            return;
        }

        Schema::table('academic_payments', function (Blueprint $table) {
            // Add academic_group_id for direct group filtering (denormalized from enrollment)
            if (!Schema::hasColumn('academic_payments', 'academic_group_id')) {
                $table->foreignId('academic_group_id')
                    ->nullable()
                    ->after('enrollment_id')
                    ->constrained('academic_groups')
                    ->nullOnDelete();
            }

            // Add payment_date for date-based filtering and reporting
            if (!Schema::hasColumn('academic_payments', 'payment_date')) {
                $table->date('payment_date')
                    ->after('cash_session_id')
                    ->nullable();
            }

            // Add discount_percentage for storing the applied discount percentage
            if (!Schema::hasColumn('academic_payments', 'discount_percentage')) {
                $table->decimal('discount_percentage', 5, 2)
                    ->default(0)
                    ->after('discount_amount');
            }

            // Add final_amount for storing the amount after discounts
            if (!Schema::hasColumn('academic_payments', 'final_amount')) {
                $table->decimal('final_amount', 10, 2)
                    ->after('original_amount');
            }

            // Add reference_code for payment references (transfer receipts, etc.)
            if (!Schema::hasColumn('academic_payments', 'reference_code')) {
                $table->string('reference_code', 100)
                    ->nullable()
                    ->after('payment_method');
            }

            // Add description for payment details
            if (!Schema::hasColumn('academic_payments', 'description')) {
                $table->text('description')
                    ->nullable()
                    ->after('reference_code');
            }

            // Add promotion_reason for audit trail when promotions are applied
            if (!Schema::hasColumn('academic_payments', 'promotion_reason')) {
                $table->text('promotion_reason')
                    ->nullable()
                    ->after('promotion_id');
            }

            // Add approved_by for tracking who approved discounts/promotions
            if (!Schema::hasColumn('academic_payments', 'approved_by')) {
                $table->foreignId('approved_by')
                    ->nullable()
                    ->after('registered_by')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            // Add index for common query filters
            $table->index('payment_date');
            $table->index('academic_group_id');
            $table->index('student_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('academic_payments')) {
            return;
        }

        Schema::table('academic_payments', function (Blueprint $table) {
            $table->dropIndex(['payment_date']);
            $table->dropIndex(['academic_group_id']);
            $table->dropIndex(['student_id']);
            
            $table->dropForeign(['approved_by']);
            $table->dropForeign(['academic_group_id']);
            
            $table->dropColumn([
                'academic_group_id',
                'payment_date',
                'discount_percentage',
                'final_amount',
                'reference_code',
                'description',
                'promotion_reason',
                'approved_by',
            ]);
        });
    }
};
