@php
    $marriage = $record->marriageRecord;
    $groom = $record->participantByRole('GROOM');
    $bride = $record->participantByRole('BRIDE');
    $groomMother = $record->participantByRole('MOTHER', 1, 'GROOM');
    $groomFather = $record->participantByRole('FATHER', 1, 'GROOM');
    $brideMother = $record->participantByRole('MOTHER', 2, 'BRIDE');
    $brideFather = $record->participantByRole('FATHER', 2, 'BRIDE');
    $witness1 = $record->participantByRole('WITNESS', 1);
    $witness2 = $record->participantByRole('WITNESS', 2);
    $groomConsent = $marriage?->consents?->firstWhere('party', 'GROOM');
    $brideConsent = $marriage?->consents?->firstWhere('party', 'BRIDE');
@endphp

@csrf

<div class="space-y-6">
    <x-registry-header-fields :record="$record" :books="$books" />

    <x-participant-inputs
        prefix="groom"
        heading="Groom Information"
        :participant="$groom"
        :nationalities="$nationalities"
        :religions="$religions"
        :occupations="$occupations"
        :civil-statuses="$civilStatuses"
        :show-civil-status="true"
    />

    <x-participant-inputs
        prefix="bride"
        heading="Bride Information"
        :participant="$bride"
        :nationalities="$nationalities"
        :religions="$religions"
        :occupations="$occupations"
        :civil-statuses="$civilStatuses"
        :show-civil-status="true"
    />

    {{-- Parents of Husband & Wife (Form 3A) --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
            Parents of Husband &amp; Wife (Form 3A)
        </h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="groom_mother_name" class="block text-xs font-medium text-slate-700">Husband's Mother</label>
                <input id="groom_mother_name" type="text" name="groom_mother_name" value="{{ old('groom_mother_name', $groomMother?->recorded_full_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="bride_mother_name" class="block text-xs font-medium text-slate-700">Wife's Mother</label>
                <input id="bride_mother_name" type="text" name="bride_mother_name" value="{{ old('bride_mother_name', $brideMother?->recorded_full_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="groom_father_name" class="block text-xs font-medium text-slate-700">Husband's Father</label>
                <input id="groom_father_name" type="text" name="groom_father_name" value="{{ old('groom_father_name', $groomFather?->recorded_full_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="bride_father_name" class="block text-xs font-medium text-slate-700">Wife's Father</label>
                <input id="bride_father_name" type="text" name="bride_father_name" value="{{ old('bride_father_name', $brideFather?->recorded_full_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    {{-- Marriage Details --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
            Marriage Details &amp; Solemnizing Officer
        </h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="marriage_date" class="block text-xs font-medium text-slate-700">Date of Marriage</label>
                <input id="marriage_date" type="date" name="marriage_date" value="{{ old('marriage_date', $marriage?->marriage_date?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label for="marriage_place" class="block text-xs font-medium text-slate-700">Place of Marriage</label>
                <input id="marriage_place" type="text" name="marriage_place" value="{{ old('marriage_place', $marriage?->marriage_place) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="certificate_filed_date" class="block text-xs font-medium text-slate-700">Certificate Filed Date</label>
                <input id="certificate_filed_date" type="date" name="certificate_filed_date" value="{{ old('certificate_filed_date', $marriage?->certificate_filed_date?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label for="certificate_filed_office" class="block text-xs font-medium text-slate-700">Certificate Filed Office</label>
                <input id="certificate_filed_office" type="text" name="certificate_filed_office" value="{{ old('certificate_filed_office', $marriage?->certificate_filed_office) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="marriage_license_number" class="block text-xs font-medium text-slate-700">Marriage License No.</label>
                <input id="marriage_license_number" type="text" name="marriage_license_number" value="{{ old('marriage_license_number', $marriage?->marriage_license_number) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="solemnizing_officer_name" class="block text-xs font-medium text-slate-700">Solemnizing Officer</label>
                <input id="solemnizing_officer_name" type="text" name="solemnizing_officer_name" value="{{ old('solemnizing_officer_name', $marriage?->solemnizing_officer_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="solemnizing_officer_title" class="block text-xs font-medium text-slate-700">Officer Title</label>
                <input id="solemnizing_officer_title" type="text" name="solemnizing_officer_title" value="{{ old('solemnizing_officer_title', $marriage?->solemnizing_officer_title) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="witness_1_name" class="block text-xs font-medium text-slate-700">Witness 1</label>
                <input id="witness_1_name" type="text" name="witness_1_name" value="{{ old('witness_1_name', $witness1?->recorded_full_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="witness_2_name" class="block text-xs font-medium text-slate-700">Witness 2</label>
                <input id="witness_2_name" type="text" name="witness_2_name" value="{{ old('witness_2_name', $witness2?->recorded_full_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    {{-- Parental Consent / Advice --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
            Parental Consent / Advice (If Applicable)
        </h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div>
                <label class="block text-xs font-medium text-slate-700">Groom Consent/Advice Provider</label>
                <input type="text" name="groom_consent_provider" value="{{ old('groom_consent_provider', $groomConsent?->provider_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Type</label>
                <select name="groom_consent_type" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="PARENTAL_CONSENT" @selected(old('groom_consent_type', $groomConsent?->consent_type) === 'PARENTAL_CONSENT')>Parental Consent</option>
                    <option value="PARENTAL_ADVICE" @selected(old('groom_consent_type', $groomConsent?->consent_type) === 'PARENTAL_ADVICE')>Parental Advice</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Bride Consent/Advice Provider</label>
                <input type="text" name="bride_consent_provider" value="{{ old('bride_consent_provider', $brideConsent?->provider_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Type</label>
                <select name="bride_consent_type" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="PARENTAL_CONSENT" @selected(old('bride_consent_type', $brideConsent?->consent_type) === 'PARENTAL_CONSENT')>Parental Consent</option>
                    <option value="PARENTAL_ADVICE" @selected(old('bride_consent_type', $brideConsent?->consent_type) === 'PARENTAL_ADVICE')>Parental Advice</option>
                </select>
            </div>
        </div>
    </div>

    <x-document-upload-zone :documentTypes="$documentTypes" />

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ route('marriage.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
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
