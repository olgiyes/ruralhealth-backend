<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Campaigns (Admin የሚያበራው/የሚያጠፋው)
        Schema::create('campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name'); // e.g., Measles Round 1
            $table->string('vaccine_type'); // Measles, Polio, Vitamin A
            $table->integer('target_min_months')->default(0);
            $table->integer('target_max_months')->default(59);
            $table->string('target_gots')->nullable(); // comma-separated or JSON
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);
            $table->uuid('created_by')->nullable();
            $table->timestamps();
        });

        // 2. Households (Family Folder - Territorial Ownership ጋር)
        Schema::create('households', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('household_code')->unique(); // e.g., HH-00125
            $table->string('head_name');
            $table->string('got'); // Got 1, Got 2...
            $table->string('kebele')->nullable();
            $table->string('priority')->default('normal'); // normal, high
            $table->uuid('assigned_hew_id'); // Conflict መከላከያ
            $table->uuid('facility_id')->nullable();
            $table->boolean('conflict_flag')->default(false);
            $table->timestamps();

            $table->foreign('assigned_hew_id')->references('id')->on('users');
        });

        // 3. Household Members
        Schema::create('members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('household_id');
            $table->string('full_name');
            $table->string('sex'); // M, F
            $table->date('date_of_birth')->nullable();
            $table->integer('age_months')->nullable();
            $table->string('relationship')->nullable(); // Head, Spouse, Child
            $table->boolean('is_pregnant')->default(false);
            $table->timestamps();

            $table->foreign('household_id')->references('id')->on('households')->cascadeOnDelete();
        });

        // 4. Visits (Append-Only - Overwrite አይደረግም)
        Schema::create('visits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('household_id')->nullable();
            $table->uuid('member_id')->nullable();
            $table->uuid('hew_id');
            $table->string('service_mode'); // STATIC, OUTREACH, CAMPAIGN
            $table->string('visit_type'); // WALK_IN, ANC, PNC, FP, IMMUNIZATION, TB_HIV
            $table->text('notes')->nullable();
            $table->date('next_visit_date')->nullable(); // ለTickler Box
            $table->timestamp('visited_at');
            $table->timestamps();

            $table->foreign('hew_id')->references('id')->on('users');
        });

        // 5. Immunizations (Append-Only + Campaign Mode)
        Schema::create('immunizations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('member_id')->nullable();
            $table->string('child_name_snapshot')->nullable(); // Campaign Batch Entry ሲሆን
            $table->integer('age_months_snapshot')->nullable();
            $table->uuid('campaign_id')->nullable();
            $table->uuid('hew_id');
            $table->string('vaccine_type'); // Measles, OPV, Penta
            $table->string('lot_number')->nullable();
            $table->boolean('dose_given')->default(true);
            $table->boolean('cold_chain_ok')->default(true);
            $table->string('location_mode')->default('OUTREACH'); // STATIC, OUTREACH
            $table->date('next_due_date')->nullable(); // ለTickler Box
            $table->timestamp('given_at');
            $table->timestamps();

            $table->foreign('campaign_id')->references('id')->on('campaigns')->nullOnDelete();
            $table->foreign('hew_id')->references('id')->on('users');
        });

        // 6. Referrals (Hybrid QR + SMS -> ወደ ጤና ጣቢያ)
        Schema::create('referrals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('referral_code')->unique(); // e.g., REF-4821
            $table->uuid('member_id')->nullable();
            $table->string('patient_name');
            $table->uuid('referred_by'); // HEW
            $table->uuid('referred_to_facility_id'); // ጤና ጣቢያ
            $table->string('reason');
            $table->string('urgency')->default('NORMAL'); // NORMAL, EMERGENCY
            $table->string('status')->default('SENT'); // SENT, RECEIVED, COMPLETED
            $table->text('feedback')->nullable();
            $table->uuid('feedback_by')->nullable(); // Health Center Staff
            $table->timestamp('feedback_at')->nullable();
            $table->timestamps();

            $table->foreign('referred_by')->references('id')->on('users');
            $table->foreign('referred_to_facility_id')->references('id')->on('facilities');
        });

        // 7. Health Education Sessions
        Schema::create('health_education_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('hew_id');
            $table->string('topic');
            $table->string('service_mode'); // STATIC, OUTREACH
            $table->integer('male_count')->default(0);
            $table->integer('female_count')->default(0);
            $table->timestamp('conducted_at');
            $table->timestamps();

            $table->foreign('hew_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_education_sessions');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('immunizations');
        Schema::dropIfExists('visits');
        Schema::dropIfExists('members');
        Schema::dropIfExists('households');
        Schema::dropIfExists('campaigns');
    }
};