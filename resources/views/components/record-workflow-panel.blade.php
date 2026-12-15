@props(['record', 'editRoute', 'printRoute', 'documentTypes'])

<div class="space-y-6">
    {{-- Action Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $record->status->badgeClass() }}">
                {{ $record->status->label() }}
            </span>
            <span class="font-mono text-sm font-bold text-slate-900">{{ $record->registry_number }}</span>
            @if ($record->official_registry_number)
                <span class="text-xs text-slate-500">(Official: {{ $record->official_registry_number }})</span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('update', $record)
                <a href="{{ $editRoute }}" class="rounded-lg bg-blue-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                    Edit Draft
                </a>
            @endcan

            @can('submitForReview', $record)
                <form method="POST" action="{{ route('records.submit-review', $record) }}">
                    @csrf
                    <button type="submit" class="cursor-pointer rounded-lg border border-amber-500 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                        Submit for Review
                    </button>
                </form>
            @endcan

            @can('verify', $record)
                <form method="POST" action="{{ route('records.verify', $record) }}" onsubmit="return confirm('Verify record {{ $record->registry_number }}? Verified records are locked against ordinary edits.');">
                    @csrf
                    <button type="submit" class="cursor-pointer rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                        Verify Record
                    </button>
                </form>
            @endcan

            <a href="{{ route('records.documents.index', $record) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Manage Documents ({{ $record->documents->where('status', \App\Enums\DocumentStatus::Active)->count() }})
            </a>

            @can('records.print')
                <a href="{{ $printRoute }}" target="_blank" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Print Summary
                </a>
            @endcan
        </div>
    </div>

    {{-- Official Form 1A / 2A / 3A Certification Issuance --}}
    <x-certification-issuance-panel :record="$record" />

    {{-- Void Action --}}
    @can('void', $record)
        <div class="rounded-xl border border-rose-200 bg-white p-4 shadow-xs" x-data="{ openVoid: false }">
            <div class="flex items-center justify-between">
                <div class="text-xs text-slate-600">Voiding preserves the issued registry number and marks this record void with an audit reason.</div>
                <button type="button" @click="openVoid = !openVoid" class="cursor-pointer rounded-lg border border-rose-300 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                    Void Record
                </button>
            </div>
            <form x-show="openVoid" x-cloak method="POST" action="{{ route('records.void', $record) }}" class="mt-3 flex flex-col gap-2 sm:flex-row">
                @csrf
                <input type="text" name="void_reason" required minlength="5" placeholder="Enter mandatory reason for voiding..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs">
                <button type="submit" onclick="return confirm('Confirm voiding this record?')" class="cursor-pointer rounded-lg bg-rose-700 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-800">
                    Confirm Void
                </button>
            </form>
        </div>
    @endcan

    @if ($record->isVoid())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800">
            <strong>Voided:</strong> {{ $record->void_reason }}
            (by {{ $record->voider?->name ?? 'System' }} on {{ $record->voided_at?->format('M j, Y g:i A') }})
        </div>
    @endif

    {{-- Supporting Documents List --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-700">Attached Supporting Documents</h3>
            <a href="{{ route('records.documents.index', $record) }}" class="text-xs font-semibold text-blue-700 hover:underline">
                Upload / Manage All
            </a>
        </div>

        @if ($record->documents->isEmpty())
            <p class="text-xs text-slate-500">No supporting documents attached yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left font-semibold text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Filename</th>
                            <th class="px-3 py-2">Type</th>
                            <th class="px-3 py-2">Size</th>
                            <th class="px-3 py-2">Status</th>
                            <th class="px-3 py-2">Uploaded</th>
                            <th class="px-3 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($record->documents as $doc)
                            <tr>
                                <td class="px-3 py-2 font-medium text-slate-900">{{ $doc->original_filename }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $doc->documentType?->name ?? 'General' }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $doc->formattedSize() }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $doc->status === \App\Enums\DocumentStatus::Active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $doc->status->label() }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-slate-500">{{ $doc->uploaded_at?->format('M j, Y H:i') }}</td>
                                <td class="px-3 py-2 text-right">
                                    <a href="{{ route('documents.preview', $doc) }}" target="_blank" class="font-medium text-blue-700 hover:underline">Open</a>
                                    <span class="mx-1 text-slate-300">|</span>
                                    <a href="{{ route('documents.download', $doc) }}" class="font-medium text-slate-700 hover:underline">Download</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Annotations (for Verified Records) --}}
    @if ($record->isVerified() || $record->annotations->isNotEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h3 class="mb-4 text-sm font-semibold uppercase tracking-wider text-slate-700">Annotations &amp; Formal Corrections</h3>

            @forelse ($record->annotations as $annotation)
                <div class="mb-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs">
                    <div class="flex items-center justify-between font-semibold text-slate-900">
                        <span>{{ $annotation->annotation_type }}</span>
                        <span class="text-slate-500">{{ $annotation->annotation_date?->format('M j, Y') }}</span>
                    </div>
                    <p class="mt-1 text-slate-700">{{ $annotation->annotation_text }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">
                        Ref: {{ $annotation->supporting_reference ?: 'None' }} &bull; Recorded by {{ $annotation->creator?->name }}
                    </p>
                </div>
            @empty
                <p class="mb-4 text-xs text-slate-500">No annotations recorded.</p>
            @endforelse

            @can('annotate', $record)
                <form method="POST" action="{{ route('records.annotate', $record) }}" class="mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-3">
                    @csrf
                    <input type="text" name="annotation_type" required placeholder="Annotation Type (e.g. Clerical Correction)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <input type="date" name="annotation_date" value="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <input type="text" name="supporting_reference" placeholder="Supporting Reference / R.A. 9048" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <textarea name="annotation_text" rows="2" required placeholder="Annotation text (preserves original entry snapshot)..." class="rounded-lg border border-slate-300 px-3 py-2 text-xs sm:col-span-3"></textarea>
                    <div>
                        <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                            Add Formal Annotation
                        </button>
                    </div>
                </form>
            @endcan
        </div>
    @endif

    {{-- Audit History --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-700">Record Audit Trail</h3>
        <div class="space-y-2 text-xs">
            @forelse ($record->auditTrails as $audit)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <div>
                        <span class="font-semibold text-slate-900">{{ $audit->action }}</span>
                        <span class="text-slate-500">by {{ $audit->user?->name ?? 'System' }}</span>
                        @if ($audit->reason)
                            <span class="text-slate-600">— {{ $audit->reason }}</span>
                        @endif
                    </div>
                    <span class="text-slate-400">{{ $audit->created_at?->format('M j, Y g:i A') }}</span>
                </div>
            @empty
                <p class="text-slate-500">No audit history logged.</p>
            @endforelse
        </div>
    </div>
</div>
