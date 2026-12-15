@php
    $death = $record->deathRecord;
    $deceased = $record->participantByRole('DECEASED');
    $informant = $record->participantByRole('INFORMANT');
@endphp

@csrf

<div class="space-y-6">
    <x-registry-header-fields :record="$record" :books="$books" />

    {{-- Deceased Information --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
            Deceased Information
        </h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div>
                <label class="block text-xs font-medium text-slate-700">First Name</label>
                <input type="text" name="deceased_first_name" value="{{ old('deceased_first_name', $deceased?->recorded_first_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Middle Name</label>
                <input type="text" name="deceased_middle_name" value="{{ old('deceased_middle_name', $deceased?->recorded_middle_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Last Name</label>
                <input type="text" name="deceased_last_name" value="{{ old('deceased_last_name', $deceased?->recorded_last_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Extension</label>
                <input type="text" name="deceased_extension_name" value="{{ old('deceased_extension_name', $deceased?->recorded_extension_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">PRN (PhilSys No.)</label>
                <input type="text" name="deceased_prn" value="{{ old('deceased_prn', $deceased?->recorded_prn) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700">Sex</label>
                <select name="deceased_sex" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select Sex</option>
                    <option value="Male" @selected(old('deceased_sex', $deceased?->recorded_sex) === 'Male')>Male</option>
                    <option value="Female" @selected(old('deceased_sex', $deceased?->recorded_sex) === 'Female')>Female</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Civil Status</label>
                <select name="civil_status" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select Civil Status</option>
                    @foreach ($civilStatuses as $cs)
                        <option value="{{ $cs->name }}" @selected(old('civil_status', $death?->civil_status) === $cs->name)>{{ $cs->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Nationality</label>
                <select name="nationality" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select Nationality</option>
                    @foreach ($nationalities as $nat)
                        <option value="{{ $nat->name }}" @selected(old('nationality', $death?->nationality) === $nat->name)>{{ $nat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Usual Occupation</label>
                <select name="usual_occupation" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select Occupation</option>
                    @foreach ($occupations as $occ)
                        <option value="{{ $occ->name }}" @selected(old('usual_occupation', $death?->usual_occupation) === $occ->name)>{{ $occ->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-4">
                <label class="block text-xs font-medium text-slate-700">Usual Residence</label>
                <input type="text" name="usual_residence" value="{{ old('usual_residence', $death?->usual_residence) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    {{-- Death & Age Details --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
            Death &amp; Age Information
        </h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div>
                <label class="block text-xs font-medium text-slate-700">Date of Death</label>
                <input type="date" name="death_date" value="{{ old('death_date', $death?->death_date?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Time of Death</label>
                <input type="time" name="death_time" value="{{ old('death_time', $death?->death_time) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700">Place of Death</label>
                <input type="text" name="death_place" value="{{ old('death_place', $death?->death_place) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Age (Years)</label>
                <input type="number" name="age_years" min="0" value="{{ old('age_years', $death?->age_years) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Age (Months)</label>
                <input type="number" name="age_months" min="0" max="11" value="{{ old('age_months', $death?->age_months) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Age (Days)</label>
                <input type="number" name="age_days" min="0" max="31" value="{{ old('age_days', $death?->age_days) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Age (Hours)</label>
                <input type="number" name="age_hours" min="0" max="23" value="{{ old('age_hours', $death?->age_hours) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    {{-- Medical & Informant --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
            Medical Certification &amp; Informant
        </h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-medium text-slate-700">Immediate Cause</label>
                <input type="text" name="immediate_cause" value="{{ old('immediate_cause', $death?->immediate_cause) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Antecedent Cause</label>
                <input type="text" name="antecedent_cause" value="{{ old('antecedent_cause', $death?->antecedent_cause) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Underlying Cause</label>
                <input type="text" name="underlying_cause" value="{{ old('underlying_cause', $death?->underlying_cause) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-3">
                <label class="block text-xs font-medium text-slate-700">Other Significant Conditions</label>
                <input type="text" name="other_significant_conditions" value="{{ old('other_significant_conditions', $death?->other_significant_conditions) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Certifying Officer</label>
                <input type="text" name="certifying_officer_name" value="{{ old('certifying_officer_name', $death?->certifying_officer_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Officer Title</label>
                <input type="text" name="certifying_officer_title" value="{{ old('certifying_officer_title', $death?->certifying_officer_title) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Certification Date</label>
                <input type="date" name="certified_at" value="{{ old('certified_at', $death?->certified_at?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Informant Name</label>
                <input type="text" name="informant_name" value="{{ old('informant_name', $informant?->recorded_full_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Relationship to Deceased</label>
                <input type="text" name="informant_relationship" value="{{ old('informant_relationship', $informant?->recorded_title) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Informant Address</label>
                <input type="text" name="informant_residence" value="{{ old('informant_residence', $informant?->recorded_residence) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    <x-document-upload-zone :documentTypes="$documentTypes" />

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ route('death.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
        <button type="submit" name="submit_action" value="draft" class="cursor-pointer rounded-lg bg-slate-800 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-900">
            {{ $record->exists ? 'Update Draft' : 'Save Draft' }}
        </button>
        @if (auth()->user()?->hasPermission('records.verify'))
            <button type="submit" name="submit_action" value="verify" class="cursor-pointer rounded-lg bg-blue-700 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                Save &amp; Verify
            </button>
        @endif
    </div>
</div>
