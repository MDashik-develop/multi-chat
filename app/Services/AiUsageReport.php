<?php

namespace App\Services;

use App\Enums\AiTask;
use App\Models\AiUsage;
use App\Support\BanglaDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Numbers for the AI usage page. Days follow the display timezone. */
class AiUsageReport
{
    public const DAYS = 30;

    private function today(): Carbon
    {
        return now(config('app.display_timezone'))->startOfDay();
    }

    /** @return array{today: int, month: int, replies: int, perReply: int} */
    public function totals(): array
    {
        $month = AiUsage::where('created_at', '>=', $this->today()->startOfMonth()->utc())
            ->selectRaw('coalesce(sum(input_tokens + output_tokens), 0) as tokens')->toBase()->first();
        $reply = AiUsage::where('created_at', '>=', $this->today()->startOfMonth()->utc())->where('task', AiTask::Reply)
            ->selectRaw('coalesce(sum(input_tokens + output_tokens), 0) as tokens, count(*) as calls')->toBase()->first();

        return [
            'today' => (int) AiUsage::where('created_at', '>=', $this->today()->utc())->sum('input_tokens')
                + (int) AiUsage::where('created_at', '>=', $this->today()->utc())->sum('output_tokens'),
            'month' => (int) $month->tokens,
            'replies' => (int) $reply->calls,
            'perReply' => $reply->calls ? (int) round($reply->tokens / $reply->calls) : 0,
        ];
    }

    /** @return Collection<int, array{day: int, date: string, input: int, output: int}> The last thirty days, oldest first */
    public function days(): Collection
    {
        $first = $this->today()->subDays(self::DAYS - 1);
        $rows = AiUsage::where('created_at', '>=', $first->copy()->utc())
            ->selectRaw("date(convert_tz(created_at, '+00:00', ?)) as day, sum(input_tokens) as input, sum(output_tokens) as output", [$first->format('P')])
            ->groupBy('day')->toBase()->get()->keyBy('day');

        return collect(range(0, self::DAYS - 1))->map(function (int $i) use ($first, $rows): array {
            $date = $first->copy()->addDays($i);
            $row = $rows->get($date->format('Y-m-d'));

            return ['day' => $date->day, 'date' => $date->day.' '.BanglaDate::SHORT_MONTHS[$date->month - 1], 'input' => (int) ($row->input ?? 0), 'output' => (int) ($row->output ?? 0)];
        });
    }

    /** @return Collection<int, array{task: AiTask, calls: int, tokens: int}> Over the same thirty days */
    public function tasks(): Collection
    {
        $rows = AiUsage::where('created_at', '>=', $this->today()->subDays(self::DAYS - 1)->utc())
            ->groupBy('task')->selectRaw('task, count(*) as calls, sum(input_tokens + output_tokens) as tokens')->toBase()->get()->keyBy('task');

        return collect(AiTask::cases())->map(fn (AiTask $task): array => [
            'task' => $task, 'calls' => (int) ($rows[$task->value]->calls ?? 0), 'tokens' => (int) ($rows[$task->value]->tokens ?? 0),
        ]);
    }

    /** @return Collection<int, AiUsage> */
    public function recent(int $limit = 25): Collection
    {
        return AiUsage::with('conversation')->orderByDesc('id')->limit($limit)->get();
    }
}
