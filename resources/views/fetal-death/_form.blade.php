@php
    $fetal = $record->fetalDeathRecord;
    $mother = $record->participantByRole('MOTHER');
    $father = $record->participantByRole('FATHER');
    $informant = $record->participantByRole('INFORMANT');
@endphp

@csrf

<div class="space-y-6">
    <x-registry-header-fields :record="$record" :books="$books" />

    {{-- Fetal & Delivery Details --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
            Fetal &amp; Delivery Information
        </h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
            <div>
                <label class="block text-xs font-medium text-slate-700">Sex of Fetus</label>
                <select name="fetus_sex" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select</option>
                    @foreach (['Male', 'Female', 'Undetermined'] as $sex)
                        <option value="{{ $sex }}" @selected(old('fetus_sex', $fetal?->fetus_sex) === $sex)>{{ $sex }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Date of Delivery</label>
                <input type="date" name="delivery_date" value="{{ old('delivery_date', $fetal?->delivery_date?->format('Y-m-d')) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Time of Delivery</label>
                <input type="time" name="delivery_time" value="{{ old('delivery_time', $fetal?->delivery_time) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Gestational Age (Weeks)</label>
                <input type="number" name="gestational_age_weeks" min="1" max="45" value="{{ old('gestational_age_weeks', $fetal?->gestational_age_weeks) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700">Place of Delivery</label>
                <input type="text" name="delivery_place" value="{{ old('delivery_place', $fetal?->delivery_place) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Type of Delivery</label>
                <select name="type_of_delivery" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select</option>
                    @foreach (['Single', 'Twin', 'Triplet', 'Other'] as $td)
                        <option value="{{ $td }}" @selected(old('type_of_delivery', $fetal?->type_of_delivery) === $td)>{{ $td }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">When Fetus Died</label>
                <select name="when_fetus_died" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select</option>
                    @foreach (['Before labor', 'During labor', 'Unknown'] as $when)
                        <option value="{{ $when }}" @selected(old('when_fetus_died', $fetal?->when_fetus_died) === $when)>{{ $when }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Weight (grams)</label>
                <input type="number" name="fetus_weight_grams" value="{{ old('fetus_weight_grams', $fetal?->fetus_weight_grams) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Length (cm)</label>
                <input type="number" step="0.01" name="length_of_fetus_cm" value="{{ old('length_of_fetus_cm', $fetal?->length_of_fetus_cm) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Delivery Method</label>
                <input type="text" name="delivery_method" value="{{ old('delivery_method', $fetal?->delivery_method) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Mother Age at Delivery</label>
                <input type="number" name="mother_age_at_delivery" value="{{ old('mother_age_at_delivery', $fetal?->mother_age_at_delivery) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Children Born Alive</label>
                <input type="number" name="total_children_born_alive" min="0" value="{{ old('total_children_born_alive', $fetal?->total_children_born_alive) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Still Living</label>
                <input type="number" name="children_still_living" min="0" value="{{ old('children_still_living', $fetal?->children_still_living) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Born Dead</label>
                <input type="number" name="children_born_dead" min="0" value="{{ old('children_born_dead', $fetal?->children_born_dead) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Attendant</label>
                <input type="text" name="attendant_name" value="{{ old('attendant_name', $fetal?->attendant_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
        heading="Father Information (If Applicable)"
        :participant="$father"
        :nationalities="$nationalities"
        :religions="$religions"
        :occupations="$occupations"
    />

    {{-- Medical Certification & Informant --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
            Medical Cause &amp; Informant
        </h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-medium text-slate-700">Immediate Fetal Cause</label>
                <input type="text" name="immediate_cause" value="{{ old('immediate_cause', $fetal?->immediate_cause) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Maternal Condition Affecting Fetus</label>
                <input type="text" name="maternal_condition" value="{{ old('maternal_condition', $fetal?->maternal_condition) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Underlying Cause</label>
                <input type="text" name="underlying_cause" value="{{ old('underlying_cause', $fetal?->underlying_cause) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Certifying Officer</label>
                <input type="text" name="certifying_officer_name" value="{{ old('certifying_officer_name', $fetal?->certifying_officer_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Officer Title</label>
                <input type="text" name="certifying_officer_title" value="{{ old('certifying_officer_title', $fetal?->certifying_officer_title) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Informant Name</label>
                <input type="text" name="informant_name" value="{{ old('informant_name', $informant?->recorded_full_name) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    <x-document-upload-zone :documentTypes="$documentTypes" />

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ route('fetal-death.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</a>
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
