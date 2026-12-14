@props(['record', 'books', 'allowOverride' => false])

<div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs" x-data="{ overrideMode: {{ old('registry_number', $record->registry_number) ? 'true' : 'false' }} }">
    <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
        Registry Book &amp; Numbering Information
    </h3>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div>
            <label for="registry_book_id" class="block text-xs font-medium text-slate-700">Registry Book <span class="text-rose-600">*</span></label>
            <select id="registry_book_id" name="registry_book_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($books as $book)
                    <option value="{{ $book->id }}" @selected((int) old('registry_book_id', $record->registry_book_id) === $book->id)>
                        {{ $book->displayLabel() }} — {{ $book->registryOffice?->office_code }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="registration_date" class="block text-xs font-medium text-slate-700">Registration Date <span class="text-rose-600">*</span></label>
            <input
                id="registration_date"
                type="date"
                name="registration_date"
                value="{{ old('registration_date', $record->registration_date?->format('Y-m-d') ?? now()->toDateString()) }}"
                required
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
        </div>

        <div>
            <label for="official_registry_number" class="block text-xs font-medium text-slate-700">Official Registry No. (Optional)</label>
            <input
                id="official_registry_number"
                type="text"
                name="official_registry_number"
                value="{{ old('official_registry_number', $record->official_registry_number) }}"
                placeholder="Official LGU/PSA reference"
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            >
        </div>

        <div>
            <label for="page_number" class="block text-xs font-medium text-slate-700">Page Number</label>
            <input id="page_number" type="text" name="page_number" value="{{ old('page_number', $record->page_number) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label for="line_number" class="block text-xs font-medium text-slate-700">Line Number</label>
            <input id="line_number" type="text" name="line_number" value="{{ old('line_number', $record->line_number) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="registry_number" class="block text-xs font-medium text-slate-700">Internal Registry Number</label>
                @if (auth()->user()?->hasPermission('records.override_number'))
                    <button type="button" @click="overrideMode = !overrideMode" class="text-[11px] font-medium text-blue-700 hover:underline">
                        <span x-text="overrideMode ? 'Auto-Generate' : 'Manual Override'"></span>
                    </button>
                @endif
            </div>

            @if (auth()->user()?->hasPermission('records.override_number'))
                <input
                    id="registry_number"
                    type="text"
                    name="registry_number"
                    x-bind:readonly="!overrideMode"
                    value="{{ old('registry_number', $record->registry_number) }}"
                    placeholder="Auto-assigned on save"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm"
                    x-bind:class="overrideMode ? 'bg-white' : 'bg-slate-50 text-slate-500'"
                >
            @else
                <input
                    type="text"
                    readonly
                    value="{{ $record->registry_number ?: 'Auto-assigned on save' }}"
                    class="mt-1 block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm text-slate-500"
                >
            @endif
        </div>

        @if (auth()->user()?->hasPermission('records.override_number'))
            <div class="sm:col-span-3" x-show="overrideMode" x-cloak>
                <label for="override_reason" class="block text-xs font-medium text-slate-700">Manual Number / Override Reason</label>
                <input
                    id="override_reason"
                    type="text"
                    name="override_reason"
                    value="{{ old('override_reason') }}"
                    placeholder="Required when changing an existing registry number"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
            </div>
        @endif

        <div class="sm:col-span-3">
            <label for="remarks" class="block text-xs font-medium text-slate-700">Remarks</label>
            <textarea id="remarks" name="remarks" rows="2" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('remarks', $record->remarks) }}</textarea>
        </div>
    </div>
</div>
