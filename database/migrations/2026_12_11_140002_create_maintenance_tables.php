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
        Schema::create('locations', function (Blueprint $table): void {
            $table->id();
            $table->string('psgc_code', 32)->nullable()->unique();
            $table->string('name', 150);
            $table->string('location_type', 32)->index();
            $table->foreignId('parent_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['location_type', 'parent_location_id']);
        });

        Schema::create('registry_offices', function (Blueprint $table): void {
            $table->id();
            $table->string('office_name', 150);
            $table->string('office_code', 32)->unique();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('address')->nullable();
            $table->string('contact_information')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('record_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 100);
            $table->string('number_prefix', 16)->default('REG');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('registry_books', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_type_id')->constrained('record_types')->restrictOnDelete();
            $table->foreignId('registry_office_id')->constrained('registry_offices')->restrictOnDelete();
            $table->string('book_number', 32);
            $table->unsignedSmallInteger('registry_year')->index();
            $table->string('description')->nullable();
            $table->string('status', 32)->default('OPEN')->index();
            $table->timestamps();

            $table->unique(['record_type_id', 'registry_office_id', 'book_number', 'registry_year'], 'registry_books_unique_scope');
        });

        Schema::create('registry_number_counters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registry_book_id')->unique()->constrained('registry_books')->cascadeOnDelete();
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
        });

        foreach (['nationalities', 'religions', 'occupations', 'civil_statuses'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120)->unique();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        Schema::create('participant_roles', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('document_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_type_id')->nullable()->constrained('record_types')->nullOnDelete();
            $table->string('code', 64)->unique();
            $table->string('name', 120);
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_types');
        Schema::dropIfExists('participant_roles');
        Schema::dropIfExists('civil_statuses');
        Schema::dropIfExists('occupations');
        Schema::dropIfExists('religions');
        Schema::dropIfExists('nationalities');
        Schema::dropIfExists('registry_number_counters');
        Schema::dropIfExists('registry_books');
        Schema::dropIfExists('record_types');
        Schema::dropIfExists('registry_offices');
        Schema::dropIfExists('locations');
    }
};
