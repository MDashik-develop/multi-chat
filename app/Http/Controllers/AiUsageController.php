<?php

namespace App\Http\Controllers;

use App\Services\AiUsageReport;
use App\Services\Dashboard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;

class AiUsageController extends Controller
{
    public function __invoke(AiUsageReport $report): View|RedirectResponse
    {
        if (! Schema::hasTable('ai_usages')) {
            return redirect()->route('ai')->withErrors(['usage' => 'আগে উপরের “ডাটাবেস আপডেট করুন” চাপুন, তারপর হিসাব দেখা যাবে।']);
        }

        $days = $report->days();

        return view('ai-usage', [
            'totals' => $report->totals(),
            'days' => $days,
            'axisMax' => Dashboard::axisMax((int) $days->max(fn (array $day): int => $day['input'] + $day['output'])),
            'tasks' => $report->tasks(),
            'recent' => $report->recent(),
        ]);
    }
}
