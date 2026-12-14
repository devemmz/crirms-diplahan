<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Models\Location;
use App\Services\AuditTrailService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(public AuditTrailService $auditTrail) {}

    public function index(Request $request): View
    {
        $this->authorize('locations.view');

        $search = trim($request->string('search')->toString());
        $type = trim($request->string('location_type')->toString());

        $locations = Location::query()
            ->with('parent')
            ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('psgc_code', 'like', "%{$search}%"))
            ->when($type !== '', fn (Builder $q) => $q->where('location_type', $type))
            ->orderBy('location_type')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('locations.index', [
            'locations' => $locations,
            'locationTypes' => LocationType::cases(),
            'parentOptions' => Location::query()->where('location_type', '!=', LocationType::Barangay->value)->orderBy('name')->get(),
            'search' => $search,
            'type' => $type,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('locations.manage');

        $validated = $request->validate([
            'psgc_code' => ['nullable', 'string', 'max:32', 'unique:locations,psgc_code'],
            'name' => ['required', 'string', 'max:150'],
            'location_type' => ['required', Rule::enum(LocationType::class)],
            'parent_location_id' => ['nullable', 'integer', 'exists:locations,id'],
        ]);

        $location = Location::query()->create(array_merge($validated, ['is_active' => true]));
        $this->auditTrail->log('locations', 'LOCATION_CREATED', null, null, $location->toArray());

        return back()->with('status', "Location \"{$location->name}\" added.");
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $this->authorize('locations.manage');

        $validated = $request->validate([
            'psgc_code' => ['nullable', 'string', 'max:32', Rule::unique('locations', 'psgc_code')->ignore($location->id)],
            'name' => ['required', 'string', 'max:150'],
            'location_type' => ['required', Rule::enum(LocationType::class)],
            'parent_location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $location->toArray();
        $location->update([
            'psgc_code' => $validated['psgc_code'] ?? null,
            'name' => $validated['name'],
            'location_type' => $validated['location_type'],
            'parent_location_id' => $validated['parent_location_id'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->auditTrail->log('locations', 'LOCATION_UPDATED', null, $old, $location->fresh()->toArray());

        return back()->with('status', "Location \"{$location->name}\" updated.");
    }

    public function toggle(Location $location): RedirectResponse
    {
        $this->authorize('locations.manage');

        $old = ['is_active' => $location->is_active];
        $location->update(['is_active' => ! $location->is_active]);
        $this->auditTrail->log('locations', 'LOCATION_TOGGLED', null, $old, ['is_active' => $location->is_active]);

        return back()->with('status', "Location \"{$location->name}\" status updated.");
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $this->authorize('locations.manage');

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $imported = 0;

        if ($handle !== false) {
            $header = fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) < 3) {
                    continue;
                }
                [$psgc, $name, $type] = $row;
                $parentCode = $row[3] ?? null;
                $parentId = $parentCode ? Location::query()->where('psgc_code', trim((string) $parentCode))->value('id') : null;

                if (LocationType::tryFrom(trim((string) $type)) === null) {
                    continue;
                }

                Location::query()->updateOrCreate(
                    ['psgc_code' => trim((string) $psgc) ?: null, 'name' => trim((string) $name)],
                    [
                        'location_type' => trim((string) $type),
                        'parent_location_id' => $parentId,
                        'is_active' => true,
                    ]
                );
                $imported++;
            }
            fclose($handle);
        }

        $this->auditTrail->log('locations', 'LOCATIONS_CSV_IMPORTED', null, null, ['imported' => $imported]);

        return back()->with('status', "Imported {$imported} location record(s).");
    }

    public function children(Request $request): JsonResponse
    {
        $this->authorize('locations.view');

        $parentId = $request->integer('parent_id');
        $items = Location::query()
            ->active()
            ->when($parentId > 0, fn (Builder $q) => $q->where('parent_location_id', $parentId))
            ->when($parentId === 0, fn (Builder $q) => $q->whereNull('parent_location_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'psgc_code', 'location_type']);

        return response()->json($items);
    }
}
