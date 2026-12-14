@props(['documentTypes'])

<div
    class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs"
    x-data="{
        files: [],
        dragging: false,
        updateFiles(fileList) {
            this.files = Array.from(fileList).map(f => ({ name: f.name, size: (f.size / 1024).toFixed(1) + ' KB' }));
        }
    }"
>
    <h3 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
        Supporting Documents (Optional)
    </h3>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div>
            <label for="document_type_id" class="block text-xs font-medium text-slate-700">Document Classification</label>
            <select id="document_type_id" name="document_type_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">General Supporting Document</option>
                @foreach ($documentTypes as $docType)
                    <option value="{{ $docType->id }}">{{ $docType->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="sm:col-span-2">
            <label class="block text-xs font-medium text-slate-700">Select Files (PDF, JPG, JPEG, PNG, TIFF — Max 15 MB each)</label>
            <div
                @dragover.prevent="dragging = true"
                @dragleave.prevent="dragging = false"
                @drop.prevent="dragging = false; $refs.fileInput.files = $event.dataTransfer.files; updateFiles($event.dataTransfer.files)"
                :class="dragging ? 'border-blue-600 bg-blue-50' : 'border-slate-300 bg-slate-50'"
                class="mt-1 flex flex-col items-center justify-center rounded-lg border-2 border-dashed px-4 py-5 text-center transition"
            >
                <p class="text-xs text-slate-600">Drag and drop files here, or</p>
                <button
                    type="button"
                    @click="$refs.fileInput.click()"
                    class="mt-2 cursor-pointer rounded-lg border border-blue-700 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50"
                >
                    Click to Browse
                </button>
                <input
                    x-ref="fileInput"
                    type="file"
                    name="documents[]"
                    multiple
                    accept=".pdf,.jpg,.jpeg,.png,.tif,.tiff"
                    @change="updateFiles($event.target.files)"
                    class="hidden"
                >
            </div>

            <template x-if="files.length > 0">
                <ul class="mt-2 space-y-1 text-xs text-slate-700">
                    <template x-for="(file, idx) in files" :key="idx">
                        <li class="flex items-center justify-between rounded bg-slate-100 px-2.5 py-1">
                            <span x-text="file.name"></span>
                            <span class="text-slate-500" x-text="file.size"></span>
                        </li>
                    </template>
                </ul>
            </template>
        </div>
    </div>
</div>
