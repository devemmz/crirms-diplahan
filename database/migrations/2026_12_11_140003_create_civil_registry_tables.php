<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('persons', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100);
            $table->string('extension_name', 32)->nullable();
            $table->string('sex', 16)->nullable();
            $table->date('birth_date')->nullable();
            $table->timestamps();

            $table->index(['last_name', 'first_name']);
        });

        Schema::create('registry_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_type_id')->constrained('record_types')->restrictOnDelete();
            $table->foreignId('registry_book_id')->constrained('registry_books')->restrictOnDelete();
            $table->string('registry_number', 64);
            $table->string('official_registry_number', 64)->nullable();
            $table->date('registration_date')->index();
            $table->string('page_number', 32)->nullable();
            $table->string('line_number', 32)->nullable();
            $table->text('original_entry_text')->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 32)->default('DRAFT')->index();
            $table->text('void_reason')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['registry_book_id', 'registry_number'], 'registry_records_book_number_unique');
            $table->index('registry_number');
            $table->index(['record_type_id', 'status']);
        });

        Schema::create('record_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registry_record_id')->constrained('registry_records')->cascadeOnDelete();
            $table->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->foreignId('participant_role_id')->constrained('participant_roles')->restrictOnDelete();
            $table->unsignedSmallInteger('role_sequence')->default(1);
            $table->foreignId('related_role_id')->nullable()->constrained('participant_roles')->nullOnDelete();
            $table->string('recorded_first_name', 100)->nullable();
            $table->string('recorded_middle_name', 100)->nullable();
            $table->string('recorded_last_name', 100)->nullable();
            $table->string('recorded_extension_name', 32)->nullable();
            $table->string('recorded_full_name', 255);
            $table->string('recorded_age', 32)->nullable();
            $table->string('recorded_sex', 16)->nullable();
            $table->string('recorded_nationality', 100)->nullable();
            $table->string('recorded_religion', 100)->nullable();
            $table->string('recorded_civil_status', 64)->nullable();
            $table->string('recorded_residence', 255)->nullable();
            $table->string('recorded_occupation', 120)->nullable();
            $table->string('recorded_title', 120)->nullable();
            $table->timestamps();

            $table->index(['registry_record_id', 'participant_role_id'], 'record_participants_record_role_idx');
            $table->index('recorded_full_name');
        });

        Schema::create('birth_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registry_record_id')->unique()->constrained('registry_records')->cascadeOnDelete();
            $table->foreignId('child_person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->string('sex_at_birth', 16)->nullable();
            $table->date('birth_date')->nullable()->index();
            $table->string('birth_time', 16)->nullable();
            $table->string('birth_place', 255)->nullable();
            $table->string('birth_type', 64)->nullable();
            $table->string('birth_order', 64)->nullable();
            $table->unsignedSmallInteger('weight_grams')->nullable();
            $table->string('attendant_type', 100)->nullable();
            $table->date('parents_marriage_date')->nullable();
            $table->string('parents_marriage_place', 255)->nullable();
            $table->text('original_remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('marriage_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registry_record_id')->unique()->constrained('registry_records')->cascadeOnDelete();
            $table->date('marriage_date')->nullable()->index();
            $table->string('marriage_place', 255)->nullable();
            $table->string('marriage_license_number', 64)->nullable();
            $table->date('marriage_license_date')->nullable();
            $table->string('marriage_license_place', 255)->nullable();
            $table->date('certificate_filed_date')->nullable();
            $table->string('certificate_filed_office', 255)->nullable();
            $table->string('solemnizing_officer_name', 150)->nullable();
            $table->string('solemnizing_officer_title', 120)->nullable();
            $table->text('original_remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('marriage_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('marriage_record_id')->constrained('marriage_records')->cascadeOnDelete();
            $table->string('party', 16);
            $table->string('consent_type', 32);
            $table->string('provider_name', 150);
            $table->string('relationship', 64)->nullable();
            $table->date('consent_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('death_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registry_record_id')->unique()->constrained('registry_records')->cascadeOnDelete();
            $table->foreignId('deceased_person_id')->nullable()->constrained('persons')->nullOnDelete();
            $table->date('death_date')->nullable()->index();
            $table->string('death_time', 16)->nullable();
            $table->string('death_place', 255)->nullable();
            $table->unsignedSmallInteger('age_years')->nullable();
            $table->unsignedTinyInteger('age_months')->nullable();
            $table->unsignedTinyInteger('age_days')->nullable();
            $table->unsignedTinyInteger('age_hours')->nullable();
            $table->boolean('fetal_death_indicator')->default(false);
            $table->string('civil_status', 64)->nullable();
            $table->string('nationality', 100)->nullable();
            $table->string('usual_residence', 255)->nullable();
            $table->string('usual_occupation', 120)->nullable();
            $table->string('immediate_cause', 255)->nullable();
            $table->string('antecedent_cause', 255)->nullable();
            $table->string('underlying_cause', 255)->nullable();
            $table->text('other_significant_conditions')->nullable();
            $table->string('certifying_officer_name', 150)->nullable();
            $table->string('certifying_officer_title', 120)->nullable();
            $table->date('certified_at')->nullable();
            $table->text('original_remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('fetal_death_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registry_record_id')->unique()->constrained('registry_records')->cascadeOnDelete();
            $table->string('fetus_sex', 16)->nullable();
            $table->date('delivery_date')->nullable()->index();
            $table->string('delivery_time', 16)->nullable();
            $table->string('delivery_place', 255)->nullable();
            $table->string('type_of_delivery', 64)->nullable();
            $table->string('birth_order', 64)->nullable();
            $table->unsignedTinyInteger('gestational_age_weeks')->nullable();
            $table->unsignedSmallInteger('fetus_weight_grams')->nullable();
            $table->decimal('length_of_fetus_cm', 5, 2)->nullable();
            $table->string('when_fetus_died', 64)->nullable();
            $table->string('delivery_method', 100)->nullable();
            $table->string('attendant_name', 150)->nullable();
            $table->string('attendant_title', 100)->nullable();
            $table->unsignedTinyInteger('mother_age_at_delivery')->nullable();
            $table->unsignedTinyInteger('total_children_born_alive')->nullable();
            $table->unsignedTinyInteger('children_still_living')->nullable();
            $table->unsignedTinyInteger('children_born_dead')->nullable();
            $table->string('immediate_cause', 255)->nullable();
            $table->string('maternal_condition', 255)->nullable();
            $table->string('underlying_cause', 255)->nullable();
            $table->string('certifying_officer_name', 150)->nullable();
            $table->string('certifying_officer_title', 120)->nullable();
            $table->text('original_remarks')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fetal_death_records');
        Schema::dropIfExists('death_records');
        Schema::dropIfExists('marriage_consents');
        Schema::dropIfExists('marriage_records');
        Schema::dropIfExists('birth_records');
        Schema::dropIfExists('record_participants');
        Schema::dropIfExists('registry_records');
        Schema::dropIfExists('persons');
    }
};
