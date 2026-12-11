<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            $t->string('reference_selfie_path')->nullable();
            $t->string('reference_status', 20)->nullable(); // null = no selfie sent yet
            $t->timestamp('reference_submitted_at')->nullable();
            $t->foreignId('reference_reviewed_by')->nullable()->constrained('employees')->nullOnDelete();
            $t->string('reference_review_comment', 200)->nullable();
            $t->timestamp('reference_reviewed_at')->nullable();
        });

        Schema::table('attendance_records', function (Blueprint $t) {
            $t->string('selfie_path')->nullable();
            $t->string('review_status', 20)->nullable(); // only for SIGN_IN: Pending, Approved, Flagged
            $t->string('review_comment', 200)->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('employees')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->index(['work_date', 'review_status'], 'idx_attendance_review');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $t) {
            $t->dropIndex('idx_attendance_review');
            $t->dropConstrainedForeignId('reviewed_by');
            $t->dropColumn(['selfie_path', 'review_status', 'review_comment', 'reviewed_at']);
        });

        Schema::table('employees', function (Blueprint $t) {
            $t->dropConstrainedForeignId('reference_reviewed_by');
            $t->dropColumn(['reference_selfie_path', 'reference_status', 'reference_submitted_at', 'reference_review_comment', 'reference_reviewed_at']);
        });
    }
};