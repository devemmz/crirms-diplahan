<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\RecordParticipant;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonController extends Controller
{
    public function __construct(public AuditTrailService $auditTrail) {}

    public function index(Request $request): View
    {
        $this->authorize('persons.view');

        $search = trim($request->string('search')->toString());

        $persons = Person::query()
            ->withCount('participantAppearances')
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('first_name', 'like', "%{$search}%")
                        ->orWhere('middle_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return view('persons.index', [
            'persons' => $persons,
            'search' => $search,
        ]);
    }

    public function show(Person $person): View
    {
        $this->authorize('persons.view');

        $appearances = RecordParticipant::query()
            ->with(['registryRecord.recordType', 'registryRecord.registryBook', 'participantRole'])
            ->where('person_id', $person->id)
            ->latest('id')
            ->get();

        $unlinkedParticipants = RecordParticipant::query()
            ->with(['registryRecord.recordType', 'participantRole'])
            ->whereNull('person_id')
            ->where('recorded_last_name', $person->last_name)
            ->limit(25)
            ->get();

        return view('persons.show', [
            'person' => $person,
            'appearances' => $appearances,
            'unlinkedParticipants' => $unlinkedParticipants,
        ]);
    }

    public function linkParticipant(Request $request, Person $person): RedirectResponse
    {
        $this->authorize('persons.manage');

        $validated = $request->validate([
            'record_participant_id' => ['required', 'integer', 'exists:record_participants,id'],
        ]);

        $participant = RecordParticipant::query()->findOrFail($validated['record_participant_id']);
        $oldPersonId = $participant->person_id;
        $participant->update(['person_id' => $person->id]);

        $this->auditTrail->log(
            module: 'persons',
            action: 'PARTICIPANT_PERSON_LINKED',
            record: $participant->registryRecord,
            oldValues: ['person_id' => $oldPersonId],
            newValues: ['person_id' => $person->id, 'recorded_full_name' => $participant->recorded_full_name],
            reason: 'Manual person linking without altering recorded certificate snapshot.',
            user: $request->user(),
        );

        return back()->with('status', "Linked \"{$participant->recorded_full_name}\" to {$person->fullName()} without modifying historical certificate text.");
    }
}
