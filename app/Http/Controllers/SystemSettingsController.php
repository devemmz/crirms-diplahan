<?php

namespace App\Http\Controllers;

use App\Models\SystemLicense;
use App\Models\SystemSetting;
use App\Services\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemSettingsController extends Controller
{
    public function __construct(public AuditTrailService $auditTrail) {}

    public function index(): View
    {
        $this->authorize('settings.manage');

        return view('settings.index', [
            'settings' => SystemSetting::query()->orderBy('setting_group')->orderBy('setting_key')->get()->groupBy('setting_group'),
            'licenses' => SystemLicense::query()->latest('id')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('settings.manage');

        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:500'],
        ]);

        $changes = [];
        foreach ($validated['settings'] as $key => $value) {
            if (str_starts_with((string) $key, 'brand.')) {
                continue;
            }

            $setting = SystemSetting::query()->where('setting_key', $key)->first();
            if ($setting !== null && $setting->setting_value !== $value) {
                $changes[$key] = ['old' => $setting->setting_value, 'new' => $value];
                $setting->update(['setting_value' => $value]);
            }
        }

        if ($changes !== []) {
            $this->auditTrail->log('settings', 'SETTINGS_UPDATED', null, null, $changes);
        }

        return back()->with('status', 'System settings updated successfully.');
    }

    public function storeLicense(Request $request): RedirectResponse
    {
        $this->authorize('licenses.manage');

        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:128', 'unique:system_licenses,license_key'],
            'license_type' => ['required', 'in:TRIAL,LIFETIME'],
            'licensed_to' => ['required', 'string', 'max:150'],
            'activation_date' => ['required', 'date'],
            'expiration_date' => ['nullable', 'date', 'after_or_equal:activation_date'],
            'activation_status' => ['required', 'in:ACTIVE,EXPIRED,INACTIVE'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $license = SystemLicense::query()->create($validated);
        $this->auditTrail->log('licensing', 'LICENSE_ADDED', null, null, $license->toArray());

        return back()->with('status', "License \"{$license->license_key}\" recorded.");
    }

    public function updateLicenseStatus(Request $request, SystemLicense $license): RedirectResponse
    {
        $this->authorize('licenses.manage');

        $validated = $request->validate([
            'activation_status' => ['required', 'in:ACTIVE,EXPIRED,INACTIVE'],
        ]);

        $old = ['activation_status' => $license->activation_status];
        $license->update($validated);
        $this->auditTrail->log('licensing', 'LICENSE_STATUS_UPDATED', null, $old, $validated);

        return back()->with('status', "License \"{$license->license_key}\" status updated to {$validated['activation_status']}.");
    }
}
