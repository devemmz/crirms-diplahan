<?php

namespace App\Http\Controllers;

use App\Models\CivilStatus;
use App\Models\DocumentType;
use App\Models\Location;
use App\Models\Nationality;
use App\Models\Occupation;
use App\Models\ParticipantRole;
use App\Models\RecordType;
use App\Models\RegistryOffice;
use App\Models\Religion;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function __construct(public AuditTrailService $auditTrail) {}

    /**
     * Configuration map for all reference maintenance entities.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function entities(): array
    {
        return [
            'nationalities' => ['label' => 'Nationalities', 'model' => Nationality::class, 'table' => 'nationalities', 'mode' => 'simple'],
            'religions' => ['label' => 'Religions', 'model' => Religion::class, 'table' => 'religions', 'mode' => 'simple'],
            'occupations' => ['label' => 'Occupations', 'model' => Occupation::class, 'table' => 'occupations', 'mode' => 'simple'],
            'civil_statuses' => ['label' => 'Civil Statuses', 'model' => CivilStatus::class, 'table' => 'civil_statuses', 'mode' => 'simple'],
            'participant_roles' => ['label' => 'Participant Roles', 'model' => ParticipantRole::class, 'table' => 'participant_roles', 'mode' => 'coded'],
            'record_types' => ['label' => 'Record Types', 'model' => RecordType::class, 'table' => 'record_types', 'mode' => 'record_type'],
            'document_types' => ['label' => 'Document Types', 'model' => DocumentType::class, 'table' => 'document_types', 'mode' => 'document_type'],
            'registry_offices' => ['label' => 'Registry Offices', 'model' => RegistryOffice::class, 'table' => 'registry_offices', 'mode' => 'office'],
        ];
    }

    public function index(Request $request, string $entity = 'nationalities'): View
    {
        $this->authorize('maintenance.view');

        $entities = $this->entities();
        if (! isset($entities[$entity])) {
            abort(404);
        }

        $config = $entities[$entity];
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();

        $query = $modelClass::query();
        if ($entity === 'document_types') {
            $query->with('recordType');
        } elseif ($entity === 'registry_offices') {
            $query->with('location');
        }

        if ($search !== '') {
            $column = $entity === 'registry_offices' ? 'office_name' : 'name';
            $query->where($column, 'like', "%{$search}%");
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $items = $query->orderBy('id')->paginate(20)->withQueryString();

        return view('maintenance.index', [
            'entities' => $entities,
            'currentEntity' => $entity,
            'config' => $config,
            'items' => $items,
            'search' => $search,
            'status' => $status,
            'recordTypes' => RecordType::query()->orderBy('name')->get(),
            'locations' => Location::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, string $entity): RedirectResponse
    {
        $this->authorize('maintenance.manage');

        $entities = $this->entities();
        if (! isset($entities[$entity])) {
            abort(404);
        }

        $config = $entities[$entity];
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];
        $validated = $this->validateEntity($request, $config['table'], $config['mode']);

        $created = $modelClass::query()->create(array_merge($validated, ['is_active' => true]));
        $this->auditTrail->log('maintenance', strtoupper($entity).'_CREATED', null, null, $created->toArray());

        return back()->with('status', "{$config['label']} entry added.");
    }

    public function update(Request $request, string $entity, int $id): RedirectResponse
    {
        $this->authorize('maintenance.manage');

        $entities = $this->entities();
        if (! isset($entities[$entity])) {
            abort(404);
        }

        $config = $entities[$entity];
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];
        $item = $modelClass::query()->findOrFail($id);

        $validated = $this->validateEntity($request, $config['table'], $config['mode'], $id);
        $old = $item->toArray();
        $item->update($validated);

        $this->auditTrail->log('maintenance', strtoupper($entity).'_UPDATED', null, $old, $item->fresh()->toArray());

        return back()->with('status', "{$config['label']} entry updated.");
    }

    public function toggle(string $entity, int $id): RedirectResponse
    {
        $this->authorize('maintenance.manage');

        $entities = $this->entities();
        if (! isset($entities[$entity])) {
            abort(404);
        }

        $config = $entities[$entity];
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];
        $item = $modelClass::query()->findOrFail($id);

        $old = ['is_active' => $item->is_active];
        $item->update(['is_active' => ! $item->is_active]);

        $this->auditTrail->log('maintenance', strtoupper($entity).'_TOGGLED', null, $old, ['is_active' => $item->is_active]);

        return back()->with('status', 'Status updated.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateEntity(Request $request, string $table, string $mode, ?int $ignoreId = null): array
    {
        if ($mode === 'simple') {
            return $request->validate([
                'name' => ['required', 'string', 'max:120', Rule::unique($table, 'name')->ignore($ignoreId)],
            ]);
        }

        if ($mode === 'coded') {
            return $request->validate([
                'code' => ['required', 'string', 'max:64', Rule::unique($table, 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:100', Rule::unique($table, 'name')->ignore($ignoreId)],
            ]);
        }

        if ($mode === 'record_type') {
            return $request->validate([
                'code' => ['required', 'string', 'max:32', Rule::unique($table, 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:100'],
                'number_prefix' => ['required', 'string', 'max:16'],
            ]);
        }

        if ($mode === 'document_type') {
            $data = $request->validate([
                'code' => ['required', 'string', 'max:64', Rule::unique($table, 'code')->ignore($ignoreId)],
                'name' => ['required', 'string', 'max:120'],
                'record_type_id' => ['nullable', 'integer', 'exists:record_types,id'],
                'is_required' => ['nullable', 'boolean'],
            ]);
            $data['is_required'] = $request->boolean('is_required');

            return $data;
        }

        return $request->validate([
            'office_code' => ['required', 'string', 'max:32', Rule::unique($table, 'office_code')->ignore($ignoreId)],
            'office_name' => ['required', 'string', 'max:150'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_information' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
