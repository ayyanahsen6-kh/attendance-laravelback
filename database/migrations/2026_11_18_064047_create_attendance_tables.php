<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('username', 50);
            $t->string('password');
            $t->string('department', 100)->nullable();
            $t->string('role', 20)->default('employee');
            $t->boolean('is_active')->default(true);
            $t->string('device_id', 100)->nullable();
            $t->timestamp('device_registered_at')->nullable();
            $t->timestamps();

            $t->unique('username', 'uq_employees_username');
            $t->unique('device_id', 'uq_employees_device');
        });

        Schema::create('attendance_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->string('action', 20);
            $t->date('work_date');
            $t->timestamp('recorded_at')->useCurrent();
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
           // SIGN_IN / SIGN_OUT only once per day each (no limit on BREAK)
            $t->string('once_key', 10)->nullable()
                ->storedAs("CASE WHEN action IN ('SIGN_IN','SIGN_OUT') THEN action END");

            $t->index(['employee_id', 'work_date', 'recorded_at'], 'idx_attendance_employee_day');
            $t->unique(['employee_id', 'work_date', 'once_key'], 'uq_one_sign_in_out_per_day');
        });

        Schema::create('leave_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->date('leave_date');
            $t->string('reason', 200);
            $t->string('status', 20)->default('Pending');
            $t->foreignId('reviewed_by')->nullable()->constrained('employees')->nullOnDelete();
            $t->string('review_comment', 200)->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
            // Only one active (not Rejected) request per date
            $t->unsignedTinyInteger('active_key')->nullable()
                ->storedAs("CASE WHEN status <> 'Rejected' THEN 1 END");

            $t->unique(['employee_id', 'leave_date', 'active_key'], 'uq_one_active_leave_per_date');
            $t->index(['status', 'created_at']);
        });

        Schema::create('device_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->string('new_device_id', 100);
            $t->string('reason', 200)->default('');
            $t->string('status', 20)->default('Pending');
            $t->foreignId('reviewed_by')->nullable()->constrained('employees')->nullOnDelete();
            $t->string('review_comment', 200)->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
            // Only one Pending request per employee
            $t->unsignedTinyInteger('pending_key')->nullable()
                ->storedAs("CASE WHEN status = 'Pending' THEN 1 END");

            $t->unique(['employee_id', 'pending_key'], 'uq_one_pending_device_request');
            $t->index(['status', 'created_at']);
        });

        Schema::create('device_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->string('device_id', 100);
            $t->timestamp('registered_at')->nullable();
            $t->foreignId('removed_by')->nullable()->constrained('employees')->nullOnDelete();
            $t->string('reason', 200);
            $t->timestamp('removed_at')->useCurrent();
        });

        Schema::create('biometric_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->unique()->constrained('employees')->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->string('device_id', 100);
            $t->timestamp('created_at')->useCurrent();
            $t->timestamp('last_used_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biometric_tokens');
        Schema::dropIfExists('device_histories');
        Schema::dropIfExists('device_requests');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('employees');
    }
};