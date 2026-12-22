<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedTinyInteger('quarter')->index();
            $table->date('planned_date')->index();
            $table->foreignId('technician_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('status')->default('scheduled')->index();
            $table->timestamps();

            $table->unique(['item_id', 'year', 'quarter']);
        });

        Schema::create('maintenance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->unique()->constrained('maintenance_schedules')->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('os')->nullable();
            $table->date('record_date')->nullable();
            $table->string('scanner_app')->nullable();
            $table->unsignedInteger('found')->default(0);
            $table->unsignedInteger('removed')->default(0);
            $table->text('issues')->nullable();
            $table->text('action')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('user_consent')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('unlocked_by')->nullable()->constrained('accounts')->nullOnDelete();
            $table->text('unlock_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('record_id')->constrained('maintenance_records')->cascadeOnDelete();
            $table->string('section');
            $table->string('check_key');
            $table->string('result');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['record_id', 'section', 'check_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_checks');
        Schema::dropIfExists('maintenance_records');
        Schema::dropIfExists('maintenance_schedules');
    }
};
