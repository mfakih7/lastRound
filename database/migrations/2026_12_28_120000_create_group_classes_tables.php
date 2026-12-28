<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('coach_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('capacity')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        // One weekly slot per weekday (ISO 1 = Monday … 7 = Sunday).
        Schema::create('group_class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_class_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('start_time');
            $table->time('end_time');

            $table->unique(['group_class_id', 'weekday']);
        });

        Schema::create('class_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->date('enrolled_on');
            $table->date('withdrawn_on')->nullable();
            $table->timestamps();

            $table->unique(['group_class_id', 'client_id']);
            $table->index(['client_id', 'status']);
        });

        // Dated occurrences generated from the weekly schedule.
        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coach_user_id')->constrained('users')->restrictOnDelete();
            $table->date('session_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 20)->default('scheduled');
            $table->timestamps();

            $table->unique(['group_class_id', 'session_date']);
            $table->index(['session_date', 'status']);
            $table->index(['coach_user_id', 'session_date']);
        });

        Schema::create('class_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->timestamps();

            $table->unique(['class_session_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_attendances');
        Schema::dropIfExists('class_sessions');
        Schema::dropIfExists('class_enrollments');
        Schema::dropIfExists('group_class_schedules');
        Schema::dropIfExists('group_classes');
    }
};
