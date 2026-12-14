<?php

namespace App\Http\Controllers;

use App\Enums\RecordStatus;
use App\Models\RecordType;
use App\Models\RegistryBook;
use App\Models\RegistryRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GlobalSearchController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('records.view');

        $query = $this->buildSearchQuery($request);
        $sort = in_array($request->string('sort')->toString(), ['registry_number', 'registration_date', 'status', 'id'], true)
            ? $request->string('sort')->toString()
            : 'id';
        $dir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';

        $records = $query->orderBy($sort, $dir)->paginate(15)->withQueryString();

        return view('search.index', [
            'records' => $records,
            'recordTypes' => RecordType::query()->active()->get(),
            'books' => RegistryBook::query()->with('recordType')->orderByDesc('registry_year')->get(),
            'statuses' => RecordStatus::cases(),
            'filters' => $request->all(),
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorize('records.view');
        $this->authorize('reports.export');

        $records = $this->buildSearchQuery($request)->latest('id')->limit(500)->get();

        return response()->streamDownload(function () use ($records): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fputcsv($handle, ['Registry No.', 'Type', 'Primary Subject', 'Registration Date', 'Book', 'Status']);
            foreach ($records as $record) {
                fputcsv($handle, [
                    $record->registry_number,
                    $record->recordType?->name ?? '',
                    $record->primarySubjectLabel(),
                    $record->registration_date->format('Y-m-d'),
                    $record->registryBook?->displayLabel() ?? '',
                    $record->status->label(),
                ]);
            }
            fclose($handle);
        }, 'crirms-search-results-'.now()->format('Ymd-His').'.csv');
    }

    protected function buildSearchQuery(Request $request): Builder
    {
        $registryNumber = trim($request->string('registry_number')->toString());
        $firstName = trim($request->string('first_name')->toString());
        $middleName = trim($request->string('middle_name')->toString());
        $lastName = trim($request->string('last_name')->toString());
        $completeName = trim($request->string('complete_name')->toString());
        $eventDate = trim($request->string('event_date')->toString());
        $regFrom = trim($request->string('reg_from')->toString());
        $regTo = trim($request->string('reg_to')->toString());
        $recordTypeId = $request->integer('record_type_id');
        $bookId = $request->integer('registry_book_id');
        $year = $request->integer('registry_year');
        $status = trim($request->string('status')->toString());
        $relatedName = trim($request->string('related_name')->toString());
        $place = trim($request->string('place')->toString());

        return RegistryRecord::query()
            ->with(['recordType', 'registryBook', 'participants.participantRole', 'birthRecord', 'marriageRecord', 'deathRecord', 'fetalDeathRecord'])
            ->when($registryNumber !== '', function (Builder $q) use ($registryNumber): void {
                $q->where(function (Builder $sub) use ($registryNumber): void {
                    $sub->where('registry_number', 'like', "%{$registryNumber}%")
                        ->orWhere('official_registry_number', 'like', "%{$registryNumber}%");
                });
            })
            ->when($firstName !== '', fn (Builder $q) => $q->whereHas('participants', fn (Builder $pq) => $pq->where('recorded_first_name', 'like', "%{$firstName}%")))
            ->when($middleName !== '', fn (Builder $q) => $q->whereHas('participants', fn (Builder $pq) => $pq->where('recorded_middle_name', 'like', "%{$middleName}%")))
            ->when($lastName !== '', fn (Builder $q) => $q->whereHas('participants', fn (Builder $pq) => $pq->where('recorded_last_name', 'like', "%{$lastName}%")))
            ->when($completeName !== '', fn (Builder $q) => $q->whereHas('participants', fn (Builder $pq) => $pq->where('recorded_full_name', 'like', "%{$completeName}%")))
            ->when($relatedName !== '', fn (Builder $q) => $q->whereHas('participants', fn (Builder $pq) => $pq->where('recorded_full_name', 'like', "%{$relatedName}%")))
            ->when($regFrom !== '', fn (Builder $q) => $q->whereDate('registration_date', '>=', $regFrom))
            ->when($regTo !== '', fn (Builder $q) => $q->whereDate('registration_date', '<=', $regTo))
            ->when($recordTypeId > 0, fn (Builder $q) => $q->where('record_type_id', $recordTypeId))
            ->when($bookId > 0, fn (Builder $q) => $q->where('registry_book_id', $bookId))
            ->when($year > 0, fn (Builder $q) => $q->whereHas('registryBook', fn (Builder $bq) => $bq->where('registry_year', $year)))
            ->when($status !== '', fn (Builder $q) => $q->where('status', $status))
            ->when($eventDate !== '', function (Builder $q) use ($eventDate): void {
                $q->where(function (Builder $sub) use ($eventDate): void {
                    $sub->whereHas('birthRecord', fn (Builder $b) => $b->whereDate('birth_date', $eventDate))
                        ->orWhereHas('marriageRecord', fn (Builder $m) => $m->whereDate('marriage_date', $eventDate))
                        ->orWhereHas('deathRecord', fn (Builder $d) => $d->whereDate('death_date', $eventDate))
                        ->orWhereHas('fetalDeathRecord', fn (Builder $f) => $f->whereDate('delivery_date', $eventDate));
                });
            })
            ->when($place !== '', function (Builder $q) use ($place): void {
                $q->where(function (Builder $sub) use ($place): void {
                    $sub->whereHas('birthRecord', fn (Builder $b) => $b->where('birth_place', 'like', "%{$place}%"))
                        ->orWhereHas('marriageRecord', fn (Builder $m) => $m->where('marriage_place', 'like', "%{$place}%"))
                        ->orWhereHas('deathRecord', fn (Builder $d) => $d->where('death_place', 'like', "%{$place}%"))
                        ->orWhereHas('fetalDeathRecord', fn (Builder $f) => $f->where('delivery_place', 'like', "%{$place}%"));
                });
            });
    }
}
