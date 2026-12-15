@props([
    'prefix',
    'heading',
    'participant' => null,
    'nationalities',
    'religions',
    'occupations',
    'civilStatuses' => null,
    'showCivilStatus' => false,
    'requiredName' => false,
])

<div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
    <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
        {{ $heading }}
    </h3>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
        <div>
            <label for="{{ $prefix }}_first_name" class="block text-xs font-medium text-slate-700">
                First Name @if ($requiredName)<span class="text-rose-600">*</span>@endif
            </label>
            <input
                id="{{ $prefix }}_first_name"
                type="text"
                name="{{ $prefix }}_first_name"
                value="{{ old("{$prefix}_first_name", $participant?->recorded_first_name) }}"
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
        </div>

        <div>
            <label for="{{ $prefix }}_middle_name" class="block text-xs font-medium text-slate-700">Middle Name</label>
            <input
                id="{{ $prefix }}_middle_name"
                type="text"
                name="{{ $prefix }}_middle_name"
                value="{{ old("{$prefix}_middle_name", $participant?->recorded_middle_name) }}"
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
        </div>

        <div>
            <label for="{{ $prefix }}_last_name" class="block text-xs font-medium text-slate-700">
                Last Name @if ($requiredName)<span class="text-rose-600">*</span>@endif
            </label>
            <input
                id="{{ $prefix }}_last_name"
                type="text"
                name="{{ $prefix }}_last_name"
                value="{{ old("{$prefix}_last_name", $participant?->recorded_last_name) }}"
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
        </div>

        <div>
            <label for="{{ $prefix }}_age" class="block text-xs font-medium text-slate-700">Age / Date of Birth</label>
            <input
                id="{{ $prefix }}_age"
                type="text"
                name="{{ $prefix }}_age"
                value="{{ old("{$prefix}_age", $participant?->recorded_age) }}"
                placeholder="e.g. 28 years old"
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
        </div>

        @if ($showCivilStatus)
            <div>
                <label for="{{ $prefix }}_prn" class="block text-xs font-medium text-slate-700">PRN (PhilSys No.)</label>
                <input
                    id="{{ $prefix }}_prn"
                    type="text"
                    name="{{ $prefix }}_prn"
                    value="{{ old("{$prefix}_prn", $participant?->recorded_prn) }}"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
            </div>
        @endif

        <div>
            <label for="{{ $prefix }}_nationality" class="block text-xs font-medium text-slate-700">Nationality</label>
            <select id="{{ $prefix }}_nationality" name="{{ $prefix }}_nationality" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Select Nationality</option>
                @foreach ($nationalities as $nat)
                    <option value="{{ $nat->name }}" @selected(old("{$prefix}_nationality", $participant?->recorded_nationality) === $nat->name)>{{ $nat->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="{{ $prefix }}_religion" class="block text-xs font-medium text-slate-700">Religion</label>
            <select id="{{ $prefix }}_religion" name="{{ $prefix }}_religion" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Select Religion</option>
                @foreach ($religions as $rel)
                    <option value="{{ $rel->name }}" @selected(old("{$prefix}_religion", $participant?->recorded_religion) === $rel->name)>{{ $rel->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="{{ $prefix }}_occupation" class="block text-xs font-medium text-slate-700">Occupation</label>
            <select id="{{ $prefix }}_occupation" name="{{ $prefix }}_occupation" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Select Occupation</option>
                @foreach ($occupations as $occ)
                    <option value="{{ $occ->name }}" @selected(old("{$prefix}_occupation", $participant?->recorded_occupation) === $occ->name)>{{ $occ->name }}</option>
                @endforeach
            </select>
        </div>

        @if ($showCivilStatus && $civilStatuses !== null)
            <div>
                <label for="{{ $prefix }}_civil_status" class="block text-xs font-medium text-slate-700">Civil Status</label>
                <select id="{{ $prefix }}_civil_status" name="{{ $prefix }}_civil_status" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select Civil Status</option>
                    @foreach ($civilStatuses as $cs)
                        <option value="{{ $cs->name }}" @selected(old("{$prefix}_civil_status", $participant?->recorded_civil_status) === $cs->name)>{{ $cs->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="{{ $showCivilStatus ? 'sm:col-span-4' : 'sm:col-span-1' }}">
            <label for="{{ $prefix }}_residence" class="block text-xs font-medium text-slate-700">Residence</label>
            <input
                id="{{ $prefix }}_residence"
                type="text"
                name="{{ $prefix }}_residence"
                value="{{ old("{$prefix}_residence", $participant?->recorded_residence) }}"
                placeholder="Barangay, Municipality, Province"
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
        </div>
    </div>
</div>
