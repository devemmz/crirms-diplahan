<?php

namespace Database\Seeders;

use App\Models\SystemLicense;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['setting_key' => 'lgu.name', 'setting_value' => 'Municipality of Diplahan', 'setting_group' => 'organization', 'description' => 'Local Government Unit name'],
            ['setting_key' => 'lgu.province', 'setting_value' => 'Zamboanga Sibugay', 'setting_group' => 'organization', 'description' => 'Province name'],
            ['setting_key' => 'lgu.region', 'setting_value' => 'Region IX (Zamboanga Peninsula)', 'setting_group' => 'organization', 'description' => 'Administrative region'],
            ['setting_key' => 'lgu.office_name', 'setting_value' => 'Office of the Municipal Civil Registrar', 'setting_group' => 'organization', 'description' => 'Civil registrar office title'],
            ['setting_key' => 'mcr.signatory_name', 'setting_value' => 'JOSEPH ABBEY F. VILLARUEL', 'setting_group' => 'organization', 'description' => 'Default Municipal Civil Registrar / OIC signatory name on Forms 1A, 2A, 3A'],
            ['setting_key' => 'mcr.signatory_title', 'setting_value' => 'OIC-Municipal Civil Registrar', 'setting_group' => 'organization', 'description' => 'Default signatory position title'],
            ['setting_key' => 'mcr.default_fee', 'setting_value' => 'P200.00', 'setting_group' => 'organization', 'description' => 'Default certification fee shown on Forms 1A, 2A, 3A'],
            ['setting_key' => 'brand.name', 'setting_value' => 'DEVEMMZ', 'setting_group' => 'organization', 'description' => 'Software developer brand name'],
            ['setting_key' => 'brand.tagline', 'setting_value' => 'SOFTWARE • WEB • IT SERVICES', 'setting_group' => 'organization', 'description' => 'Software developer brand tagline'],
            ['setting_key' => 'registry.number_padding', 'setting_value' => '6', 'setting_group' => 'registry', 'description' => 'Zero-padding length for internal sequence numbers'],
            ['setting_key' => 'documents.max_file_size_mb', 'setting_value' => '15', 'setting_group' => 'documents', 'description' => 'Maximum supporting document size in MB'],
            ['setting_key' => 'documents.max_batch_files', 'setting_value' => '10', 'setting_group' => 'documents', 'description' => 'Maximum files uploaded in one batch'],
            ['setting_key' => 'documents.malware_scan_enabled', 'setting_value' => '0', 'setting_group' => 'documents', 'description' => 'Enable external malware scanner hook (1=enabled, 0=disabled)'],
            ['setting_key' => 'documents.malware_scanner_bin', 'setting_value' => 'clamscan', 'setting_group' => 'documents', 'description' => 'Malware scanner executable path'],
            ['setting_key' => 'security.max_failed_logins', 'setting_value' => '5', 'setting_group' => 'security', 'description' => 'Failed attempts before temporary account lockout'],
            ['setting_key' => 'security.lockout_minutes', 'setting_value' => '15', 'setting_group' => 'security', 'description' => 'Account lockout duration in minutes'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(
                ['setting_key' => $setting['setting_key']],
                $setting
            );
        }

        SystemLicense::query()->firstOrCreate(
            ['license_key' => 'CRIRMS-DIPLAHAN-LGU-EVAL'],
            [
                'license_type' => 'LIFETIME',
                'licensed_to' => 'LGU Diplahan — Municipal Civil Registrar Office',
                'activation_date' => now()->toDateString(),
                'expiration_date' => null,
                'activation_status' => 'ACTIVE',
                'notes' => 'On-premise LGU deployment record.',
            ]
        );
    }
}
