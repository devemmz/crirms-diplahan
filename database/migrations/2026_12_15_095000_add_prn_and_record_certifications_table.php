<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('record_participants', function (Blueprint $table): void {
            $table->string('recorded_prn', 64)->nullable()->after('recorded_full_name');
        });

        Schema::create('record_certifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registry_record_id')->constrained('registry_records')->cascadeOnDelete();
            $table->string('form_code', 32)->index();
            $table->string('issued_to');
            $table->date('issuance_date');
            $table->string('amount_paid', 64)->nullable();
            $table->string('or_number', 64)->nullable();
            $table->string('date_paid', 64)->nullable();
            $table->string('signatory_name', 150);
            $table->string('signatory_title', 150);
            $table->string('verified_by_name', 150);
            $table->string('verified_by_title', 150);
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('record_certifications');

        Schema::table('record_participants', function (Blueprint $table): void {
            $table->dropColumn('recorded_prn');
        });
    }
};
