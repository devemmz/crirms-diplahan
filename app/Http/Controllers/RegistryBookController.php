<?php

namespace App\Http\Controllers;

use App\Enums\RegistryBookStatus;
use App\Models\RecordType;
use App\Models\RegistryBook;
use App\Models\RegistryNumberCounter;
use App\Models\RegistryOffice;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegistryBookController extends Controller
{
    public function __construct(public AuditTrailService $auditTrail) {}

    public function index(Request $request): View
    {
        $this->authorize('books.view');

        $search = $request->string('search')->toString();
        $recordTypeId = $request->integer('record_type_id');
        $year = $request->integer('registry_year');

        $books = RegistryBook::query()
            ->with(['recordType', 'registryOffice', 'counter'])
            ->withCount('registryRecords')
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('book_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($recordTypeId > 0, fn (Builder $q) => $q->where('record_type_id', $recordTypeId))
            ->when($year > 0, fn (Builder $q) => $q->where('registry_year', $year))
            ->orderByDesc('registry_year')
            ->orderBy('book_number')
            ->paginate(12)
            ->withQueryString();

        return view('registry-books.index', [
            'books' => $books,
            'recordTypes' => RecordType::query()->active()->get(),
            'search' => $search,
            'recordTypeId' => $recordTypeId,
            'year' => $year,
        ]);
    }

    public function create(): View
    {
        $this->authorize('books.manage');

        return view('registry-books.create', [
            'book' => new RegistryBook(['registry_year' => now()->year, 'status' => RegistryBookStatus::Open]),
            'recordTypes' => RecordType::query()->active()->get(),
            'offices' => RegistryOffice::query()->active()->get(),
            'statuses' => RegistryBookStatus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('books.manage');

        $validated = $request->validate([
            'record_type_id' => ['required', 'integer', 'exists:record_types,id'],
            'registry_office_id' => ['required', 'integer', 'exists:registry_offices,id'],
            'book_number' => [
                'required',
                'string',
                'max:32',
                Rule::unique('registry_books')->where(fn ($q) => $q
                    ->where('record_type_id', $request->input('record_type_id'))
                    ->where('registry_office_id', $request->input('registry_office_id'))
                    ->where('registry_year', $request->input('registry_year'))),
            ],
            'registry_year' => ['required', 'integer', 'min:1900', 'max:2100'],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(RegistryBookStatus::class)],
            'initial_counter' => ['nullable', 'integer', 'min:0'],
        ]);

        $book = RegistryBook::query()->create([
            'record_type_id' => $validated['record_type_id'],
            'registry_office_id' => $validated['registry_office_id'],
            'book_number' => $validated['book_number'],
            'registry_year' => $validated['registry_year'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
        ]);

        RegistryNumberCounter::query()->create([
            'registry_book_id' => $book->id,
            'last_number' => (int) ($validated['initial_counter'] ?? 0),
        ]);

        $this->auditTrail->log('registry_books', 'BOOK_CREATED', null, null, $book->toArray());

        return redirect()
            ->route('registry-books.show', $book)
            ->with('status', "Registry Book {$book->displayLabel()} created.");
    }

    public function show(RegistryBook $registryBook): View
    {
        $this->authorize('books.view');

        $registryBook->load(['recordType', 'registryOffice', 'counter']);
        $records = $registryBook->registryRecords()
            ->with(['recordType', 'participants.participantRole', 'creator'])
            ->latest('id')
            ->paginate(15);

        return view('registry-books.show', [
            'book' => $registryBook,
            'records' => $records,
        ]);
    }

    public function edit(RegistryBook $registryBook): View
    {
        $this->authorize('books.manage');
        $registryBook->load('counter');

        return view('registry-books.edit', [
            'book' => $registryBook,
            'recordTypes' => RecordType::query()->active()->get(),
            'offices' => RegistryOffice::query()->active()->get(),
            'statuses' => RegistryBookStatus::cases(),
        ]);
    }

    public function update(Request $request, RegistryBook $registryBook): RedirectResponse
    {
        $this->authorize('books.manage');

        $validated = $request->validate([
            'book_number' => [
                'required',
                'string',
                'max:32',
                Rule::unique('registry_books')
                    ->ignore($registryBook->id)
                    ->where(fn ($q) => $q
                        ->where('record_type_id', $registryBook->record_type_id)
                        ->where('registry_office_id', $registryBook->registry_office_id)
                        ->where('registry_year', $registryBook->registry_year)),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(RegistryBookStatus::class)],
            'last_number' => ['nullable', 'integer', 'min:0'],
        ]);

        $old = $registryBook->toArray();
        $registryBook->update([
            'book_number' => $validated['book_number'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
        ]);

        if (isset($validated['last_number'])) {
            $registryBook->counter()->updateOrCreate(
                ['registry_book_id' => $registryBook->id],
                ['last_number' => (int) $validated['last_number']]
            );
        }

        $this->auditTrail->log('registry_books', 'BOOK_UPDATED', null, $old, $registryBook->fresh()->toArray());

        return redirect()
            ->route('registry-books.show', $registryBook)
            ->with('status', "Registry Book {$registryBook->displayLabel()} updated.");
    }
}
