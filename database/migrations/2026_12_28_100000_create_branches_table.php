<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('phone', 40)->nullable();
            $table->string('address', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('branch_coach', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->primary(['branch_id', 'user_id']);
            $table->index('user_id');
        });

        // Nullable on purpose: existing records keep no branch (no backfill).
        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('preferred_branch_id')->nullable()->after('preferred_coach_id')->constrained('branches')->nullOnDelete();
        });

        Schema::table('training_sessions', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('client_package_id')->constrained('branches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('training_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropConstrainedForeignId('preferred_branch_id');
        });

        Schema::dropIfExists('branch_coach');
        Schema::dropIfExists('branches');
    }
};
