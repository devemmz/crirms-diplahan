@extends('layouts.app')

@section('title', "Documents — {$record->registry_number}")
@section('page-title', "Manage Documents: {$record->registry_number}")
@section('page-subtitle', $record->recordType?->name.' — '.$record->primarySubjectLabel())

@section('content')
    @php
        $showRoute = route(($record->recordType?->code === 'FETAL_DEATH' ? 'fetal-death' : strtolower($record->recordType?->code ?? 'birth')).'.show', $record);
    @endphp

    <div class="mb-4">
        <a href="{{ $showRoute }}" class="text-sm font-medium text-blue-700 hover:underline">&larr; Back to Record {{ $record->registry_number }}</a>
    </div>

    <div class="space-y-6">
        @can('upload', [\App\Models\RecordDocument::class, $record])
            <form method="POST" action="{{ route('records.documents.store', $record) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-document-upload-zone :documentTypes="$documentTypes" />
                <div class="flex justify-end">
                    <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                        Upload &amp; Attach Files
                    </button>
                </div>
            </form>
        @endcan

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Document History &amp; Attachments</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Original Filename</th>
                            <th class="px-4 py-3">Document Type</th>
                            <th class="px-4 py-3">Size / SHA-256</th>
                            <th class="px-4 py-3">Uploaded By</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($record->documents as $doc)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $doc->original_filename }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $doc->documentType?->name ?? 'General' }}</td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $doc->formattedSize() }}
                                    <div class="font-mono text-[10px] text-slate-400">{{ substr($doc->file_hash, 0, 16) }}...</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $doc->uploader?->name }}
                                    <div class="text-[11px] text-slate-400">{{ $doc->uploaded_at?->format('M j, Y H:i') }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($doc->status === \App\Enums\DocumentStatus::Active)
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700">Active</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-600">Detached</span>
                                        <div class="mt-1 text-[10px] text-slate-500">By {{ $doc->detacher?->name }}: {{ $doc->detach_reason }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('documents.preview', $doc) }}" target="_blank" class="font-semibold text-blue-700 hover:underline">Preview</a>
                                        <a href="{{ route('documents.download', $doc) }}" class="font-semibold text-slate-700 hover:underline">Download</a>
                                        @if ($doc->status === \App\Enums\DocumentStatus::Active)
                                            @can('detach', $doc)
                                                <form method="POST" action="{{ route('documents.detach', $doc) }}" class="inline-flex items-center gap-1">
                                                    @csrf
                                                    <input type="text" name="detach_reason" required minlength="5" placeholder="Reason..." class="w-28 rounded border border-slate-300 px-2 py-1 text-[11px]">
                                                    <button type="submit" onclick="return confirm('Detach this document?')" class="cursor-pointer rounded bg-rose-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-rose-700">Detach</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-500">No documents attached yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
