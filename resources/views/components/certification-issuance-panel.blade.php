@props(['record'])

@php
    $typeCode = $record->recordType?->code;
    $formMeta = match ($typeCode) {
        'BIRTH' => ['code' => 'Registry Form No. 1A', 'subtitle' => 'Birth-Available'],
        'MARRIAGE' => ['code' => 'Civil Registry Form No. 3A', 'subtitle' => 'Marriage-available'],
        'DEATH' => ['code' => 'Civil Registry Form No. 2A', 'subtitle' => 'Death-available'],
        default => null,
    };
    $defaultSignatory = \App\Models\SystemSetting::getValue('mcr.signatory_name', 'JOSEPH ABBEY F. VILLARUEL');
    $defaultTitle = \App\Models\SystemSetting::getValue('mcr.signatory_title', 'OIC-Municipal Civil Registrar');
    $defaultFee = \App\Models\SystemSetting::getValue('mcr.default_fee', 'P200.00');
@endphp

@if ($formMeta !== null && auth()->user()?->hasPermission('records.print'))
    <div class="rounded-xl border border-blue-200 bg-white p-6 shadow-xs">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-800">
                    Issue Official {{ $formMeta['code'] }} ({{ $formMeta['subtitle'] }})
                </h3>
                <p class="text-xs text-slate-500">Record issuance details, O.R. payment, and print or download PDF in official LGU Diplahan format.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('records.certifications.store', $record) }}" class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            @csrf

            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700">Issued To (Requesting Person / Agency) <span class="text-rose-600">*</span></label>
                <input
                    type="text"
                    name="issued_to"
                    required
                    value="{{ old('issued_to', $record->primarySubjectLabel()) }}"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"
                >
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700">Issuance Date <span class="text-rose-600">*</span></label>
                <input type="date" name="issuance_date" required value="{{ old('issuance_date', now()->toDateString()) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700">Amount Paid</label>
                <input type="text" name="amount_paid" value="{{ old('amount_paid', $defaultFee) }}" placeholder="e.g. P200.00 or XXX" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700">O.R. Number</label>
                <input type="text" name="or_number" value="{{ old('or_number') }}" placeholder="e.g. 0469855 - 141279" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700">Date Paid</label>
                <input type="text" name="date_paid" value="{{ old('date_paid', now()->format('F d, Y')) }}" placeholder="e.g. November 05, 2026 or XXX" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700">Civil Registrar / OIC Signatory <span class="text-rose-600">*</span></label>
                <input type="text" name="signatory_name" required value="{{ old('signatory_name', $defaultSignatory) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700">Signatory Title <span class="text-rose-600">*</span></label>
                <input type="text" name="signatory_title" required value="{{ old('signatory_title', $defaultTitle) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700">Verified By <span class="text-rose-600">*</span></label>
                <input type="text" name="verified_by_name" required value="{{ old('verified_by_name', $record->verifier?->name ?: $defaultSignatory) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                <input type="hidden" name="verified_by_title" value="{{ $defaultTitle }}">
            </div>

            <div class="sm:col-span-3 flex flex-wrap items-center justify-end gap-2 pt-2">
                <button type="submit" name="output" value="print" formtarget="_blank" class="cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                    Issue &amp; Print {{ $formMeta['code'] }}
                </button>
                <button type="submit" name="output" value="pdf" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">
                    Issue &amp; Download PDF
                </button>
            </div>
        </form>

        @if ($record->certifications->isNotEmpty())
            <div class="mt-5 border-t border-slate-100 pt-4">
                <h4 class="mb-2 text-xs font-semibold uppercase text-slate-600">Certification Issuance History</h4>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left font-semibold text-slate-600">
                            <tr>
                                <th class="px-3 py-2">Date</th>
                                <th class="px-3 py-2">Issued To</th>
                                <th class="px-3 py-2">O.R. No.</th>
                                <th class="px-3 py-2">Amount</th>
                                <th class="px-3 py-2">Issued By</th>
                                <th class="px-3 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($record->certifications as $cert)
                                <tr>
                                    <td class="px-3 py-2 text-slate-600">{{ $cert->issuance_date?->format('M j, Y') }}</td>
                                    <td class="px-3 py-2 font-medium text-slate-900">{{ $cert->issued_to }}</td>
                                    <td class="px-3 py-2 font-mono text-slate-600">{{ $cert->or_number ?: '—' }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $cert->amount_paid ?: '—' }}</td>
                                    <td class="px-3 py-2 text-slate-600">{{ $cert->issuer?->name }}</td>
                                    <td class="px-3 py-2 text-right space-x-2">
                                        <a href="{{ route('certifications.print', $cert) }}" target="_blank" class="font-semibold text-blue-700 hover:underline">Print</a>
                                        <a href="{{ route('certifications.pdf', $cert) }}" class="font-semibold text-slate-700 hover:underline">PDF</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endif
