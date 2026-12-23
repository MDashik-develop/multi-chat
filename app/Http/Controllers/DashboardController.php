<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Services\Dashboard;

class DashboardController extends Controller
{
    public function __invoke(Dashboard $dashboard)
    {
        $months = $dashboard->months();

        return view('dashboard', [
            'totals' => $dashboard->totals(),
            'months' => $months,
            'axisMax' => Dashboard::axisMax($months->max('total')),
            'busyTimes' => $dashboard->busyTimes(),
            'orders' => $dashboard->recentOrders(),
            'channels' => $dashboard->channels(),
            'staff' => $dashboard->topStaff(),
            'demoCount' => Conversation::where('is_demo', true)->count(),
        ]);
    }
}
