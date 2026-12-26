<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. ጤና ኬላዎች እና ጤና ጣቢያዎች
        Schema::create('facilities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('type'); // HEALTH_POST, HEALTH_CENTER
            $table->string('woreda')->nullable();
            $table->timestamps();
        });

        // 2. የታወቁ ሰራተኞች ዝርዝር (Auto-Approval Roster)
        Schema::create('authorized_staff', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('employee_id')->unique();
            $table->string('phone')->unique();
            $table->string('email')->unique()->nullable();
            $table->string('full_name');
            $table->string('role')->default('HEW'); // ADMIN, HEW, HEALTH_CENTER_STAFF
            $table->uuid('facility_id')->nullable();
            $table->string('assigned_got')->nullable(); // Got 1, Got 2
            $table->boolean('is_claimed')->default(false);
            $table->timestamps();

            $table->foreign('facility_id')->references('id')->on('facilities')->nullOnDelete();
        });

        // 3. ዋናው Users Table (Device Binding & Account Status ጋር)
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('employee_id')->unique()->nullable();
            $table->string('full_name');
            $table->string('phone')->unique();
            $table->string('email')->unique()->nullable();
            $table->string('password');
            $table->string('role')->default('HEW'); // ADMIN, HEW, HEALTH_CENTER_STAFF
            $table->string('account_status')->default('PENDING_APPROVAL'); // ACTIVE, PENDING_APPROVAL, SUSPENDED
            $table->uuid('facility_id')->nullable();
            $table->string('assigned_got')->nullable();
            $table->string('device_id')->nullable(); // አንድ አካውንት = አንድ ስልክ
            $table->timestamps();

            $table->foreign('facility_id')->references('id')->on('facilities')->nullOnDelete();
        });

        // 4. Sessions table (UUID user_id ጋር)
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('authorized_staff');
        Schema::dropIfExists('facilities');
    }
};
