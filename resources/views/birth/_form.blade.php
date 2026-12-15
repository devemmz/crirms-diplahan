@php
    $birth = $record->birthRecord;
    $child = $record->participantByRole('CHILD');
    $mother = $record->participantByRole('MOTHER');
    $father = $record->participantByRole('FATHER');
@endphp

@csrf

<div class="space-y-6">
    <x-registry-header-fields :record="$record" :books="$books" />

    {{-- Child Information --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
            Child Information
        </h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div>
                <label for="child_first_name" class="block text-xs font-medium text-slate-700">First Name</label>
                <input id="child_first_name" type="text" name="child_first_name" value="{{ old('child_first_name', $child?->recorded_first_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="child_middle_name" class="block text-xs font-medium text-slate-700">Middle Name</label>
                <input id="child_middle_name" type="text" name="child_middle_name" value="{{ old('child_middle_name', $child?->recorded_middle_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="child_last_name" class="block text-xs font-medium text-slate-700">Last Name</label>
                <input id="child_last_name" type="text" name="child_last_name" value="{{ old('child_last_name', $child?->recorded_last_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="child_extension_name" class="block text-xs font-medium text-slate-700">Extension (Jr., III)</label>
                <input id="child_extension_name" type="text" name="child_extension_name" value="{{ old('child_extension_name', $child?->recorded_extension_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="child_prn" class="block text-xs font-medium text-slate-700">PRN (Optional)</label>
                <input id="child_prn" type="text" name="child_prn" value="{{ old('child_prn', $child?->recorded_prn) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="sex_at_birth" class="block text-xs font-medium text-slate-700">Sex</label>
                <select id="sex_at_birth" name="sex_at_birth" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select Sex</option>
                    <option value="Male" @selected(old('sex_at_birth', $birth?->sex_at_birth) === 'Male')>Male</option>
                    <option value="Female" @selected(old('sex_at_birth', $birth?->sex_at_birth) === 'Female')>Female</option>
                </select>
            </div>
            <div>
                <label for="birth_date" class="block text-xs font-medium text-slate-700">Date of Birth</label>
                <input id="birth_date" type="date" name="birth_date" value="{{ old('birth_date', $birth?->birth_date?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="birth_time" class="block text-xs font-medium text-slate-700">Time of Birth</label>
                <input id="birth_time" type="time" name="birth_time" value="{{ old('birth_time', $birth?->birth_time) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label for="weight_grams" class="block text-xs font-medium text-slate-700">Weight (grams)</label>
                <input id="weight_grams" type="number" name="weight_grams" value="{{ old('weight_grams', $birth?->weight_grams) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="sm:col-span-2">
                <label for="birth_place" class="block text-xs font-medium text-slate-700">Place of Birth</label>
                <input id="birth_place" type="text" name="birth_place" value="{{ old('birth_place', $birth?->birth_place) }}" placeholder="Hospital/Barangay, Diplahan, Zamboanga Sibugay" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="birth_type" class="block text-xs font-medium text-slate-700">Type of Birth</label>
                <select id="birth_type" name="birth_type" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select Type</option>
                    @foreach (['Single', 'Twin', 'Triplet', 'Quadruplet', 'Quintuplet', 'Other'] as $bt)
                        <option value="{{ $bt }}" @selected(old('birth_type', $birth?->birth_type) === $bt)>{{ $bt }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="birth_order" class="block text-xs font-medium text-slate-700">Birth Order</label>
                <select id="birth_order" name="birth_order" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select Order</option>
                    @foreach (['First', 'Second', 'Third', 'Fourth', 'Fifth', 'Sixth', 'Seventh', 'Eighth', 'Ninth', 'Tenth', 'Other'] as $bo)
                        <option value="{{ $bo }}" @selected(old('birth_order', $birth?->birth_order) === $bo)>{{ $bo }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <x-participant-inputs
        prefix="mother"
        heading="Mother Information"
        :participant="$mother"
        :nationalities="$nationalities"
        :religions="$religions"
        :occupations="$occupations"
    />

    <x-participant-inputs
        prefix="father"
        heading="Father Information"
        :participant="$father"
        :nationalities="$nationalities"
        :religions="$religions"
        :occupations="$occupations"
    />

    {{-- Parents Marriage --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
            Parents' Marriage Information
        </h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="parents_marriage_date" class="block text-xs font-medium text-slate-700">Date of Marriage</label>
                <input id="parents_marriage_date" type="date" name="parents_marriage_date" value="{{ old('parents_marriage_date', $birth?->parents_marriage_date?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label for="parents_marriage_place" class="block text-xs font-medium text-slate-700">Place of Marriage</label>
                <input id="parents_marriage_place" type="text" name="parents_marriage_place" value="{{ old('parents_marriage_place', $birth?->parents_marriage_place) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    <x-document-upload-zone :documentTypes="$documentTypes" />

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ route('birth.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
            Cancel
        </a>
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
