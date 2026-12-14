<?php

namespace App\Http\Controllers;

use App\Models\RecordType;
use App\Models\RegistryOffice;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(public DashboardService $dashboardService) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['period', 'date_from', 'date_to', 'record_type_id', 'registry_office_id', 'year']);
        $data = $this->dashboardService->getDashboardData($filters);

        return view('dashboard.index', [
            'totals' => $data['totals'],
            'recentRegistrations' => $data['recentRegistrations'],
            'charts' => $data['charts'],
            'filters' => $filters,
            'recordTypes' => RecordType::query()->active()->get(),
            'offices' => RegistryOffice::query()->active()->get(),
        ]);
    }
}
