<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('audit.view');

        $module = trim($request->string('module')->toString());
        $action = trim($request->string('action')->toString());
        $userId = $request->integer('user_id');
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());

        $logs = AuditTrail::query()
            ->with(['user', 'registryRecord'])
            ->when($module !== '', fn (Builder $q) => $q->where('module', $module))
            ->when($action !== '', fn (Builder $q) => $q->where('action', 'like', "%{$action}%"))
            ->when($userId > 0, fn (Builder $q) => $q->where('user_id', $userId))
            ->when($dateFrom !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'modules' => AuditTrail::query()->distinct()->orderBy('module')->pluck('module'),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'username']),
            'filters' => $request->only(['module', 'action', 'user_id', 'date_from', 'date_to']),
        ]);
    }
}
