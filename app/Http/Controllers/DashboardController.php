<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\Dashboard;
use App\Services\DemoDashboard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Saved once an admin asks for real numbers. Until then the dashboard shows demo ones. */
    private const REAL = 'dashboard_shows_real_data';

    public function show(): View
    {
        $isDemo = Setting::get(self::REAL) === null;
        $dashboard = app($isDemo ? DemoDashboard::class : Dashboard::class);
        $months = $dashboard->months();

        return view('dashboard', [
            'isDemo' => $isDemo,
            'totals' => $dashboard->totals(),
            'months' => $months,
            'axisMax' => Dashboard::axisMax($months->max('total')),
            'busyTimes' => $dashboard->busyTimes(),
            'orders' => $dashboard->recentOrders(),
            'channels' => $dashboard->channels(),
            'staff' => $dashboard->topStaff(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(['demo' => 'required|boolean']);
        Setting::put(self::REAL, $request->boolean('demo') ? null : '1');

        return redirect()->route('dashboard');
    }
}
