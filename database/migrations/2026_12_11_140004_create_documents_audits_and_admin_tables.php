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
        Schema::create('record_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registry_record_id')->constrained('registry_records')->cascadeOnDelete();
            $table->foreignId('document_type_id')->nullable()->constrained('document_types')->nullOnDelete();
            $table->string('original_filename');
            $table->string('stored_filename');
            $table->string('storage_path');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->string('file_hash', 128);
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('uploaded_at');
            $table->string('status', 32)->default('ACTIVE')->index();
            $table->foreignId('detached_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('detached_at')->nullable();
            $table->text('detach_reason')->nullable();
            $table->timestamps();

            $table->index(['registry_record_id', 'status']);
        });

        Schema::create('record_annotations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registry_record_id')->constrained('registry_records')->cascadeOnDelete();
            $table->string('annotation_type', 64);
            $table->text('annotation_text');
            $table->string('supporting_reference', 150)->nullable();
            $table->date('annotation_date');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_trails', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('registry_record_id')->nullable()->constrained('registry_records')->nullOnDelete();
            $table->string('module', 64)->index();
            $table->string('action', 64)->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->string('setting_group', 64)->index();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('system_licenses', function (Blueprint $table): void {
            $table->id();
            $table->string('license_key', 128)->unique();
            $table->string('license_type', 32)->default('TRIAL');
            $table->string('licensed_to', 150);
            $table->date('activation_date')->nullable();
            $table->date('expiration_date')->nullable();
            $table->string('activation_status', 32)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('backup_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('filename');
            $table->string('storage_path');
            $table->string('backup_type', 32)->default('DATABASE');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('checksum', 128)->nullable();
            $table->string('status', 32)->default('COMPLETED');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
        Schema::dropIfExists('system_licenses');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('audit_trails');
        Schema::dropIfExists('record_annotations');
        Schema::dropIfExists('record_documents');
    }
};
