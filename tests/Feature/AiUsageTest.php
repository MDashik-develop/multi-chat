<?php

namespace Tests\Feature;

use App\Enums\AiTask;
use App\Models\AiInstruction;
use App\Models\AiUsage;
use App\Models\Setting;
use App\Models\User;
use App\Services\AiAssistant;
use App\Services\AiClient;
use App\Services\AiUsageReport;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiUsageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::put('ai_gemini_key', 'k');
        AiInstruction::create(['title' => 'Who', 'body' => 'You sell shirts']);
    }

    private function usage(string $time, int $input, int $output, AiTask $task = AiTask::Reply): void
    {
        (new AiUsage)->forceFill(['task' => $task, 'provider' => 'gemini', 'model' => 'm', 'input_tokens' => $input, 'output_tokens' => $output, 'created_at' => $time])->save();
    }

    public function test_every_call_is_counted_with_its_thinking(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response(['choices' => [['message' => ['content' => 'জি']]], 'usage' => ['prompt_tokens' => 900, 'completion_tokens' => 20, 'total_tokens' => 1000]]),
            '*:generateContent' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'দাম?']]]]], 'usageMetadata' => ['promptTokenCount' => 300, 'candidatesTokenCount' => 10, 'thoughtsTokenCount' => 5]]),
        ]);

        app(AiAssistant::class)->tryOut('দাম?');
        app(AiClient::class)->transcribe('sound', 'audio/ogg', null);

        $this->assertSame([['try', 900, 100], ['voice', 300, 15]], AiUsage::orderBy('id')->get()->map(fn ($u) => [$u->task->value, $u->input_tokens, $u->output_tokens])->all());
    }

    public function test_answer_survives_a_database_that_is_not_updated_yet(): void
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'জি']]]])]);
        AiUsage::creating(fn () => throw new QueryException('mysql', 'insert', [], new Exception('no such table')));

        $this->assertSame('জি', app(AiAssistant::class)->tryOut('দাম?')->text);

        Schema::shouldReceive('hasTable')->with('ai_usages')->andReturnFalse();
        $this->actingAs(User::factory()->admin()->create())->get('/ai/usage')->assertRedirect('/ai');
    }

    public function test_report_follows_the_display_timezone(): void
    {
        $this->travelTo('2026-12-26 20:00:00'); // 02:00 on the 27th in Dhaka
        $this->usage('2026-12-26 19:00:00', 100, 10);
        $this->usage('2026-12-26 17:00:00', 200, 20);
        $this->usage('2026-12-26 17:00:00', 50, 5, AiTask::Voice);
        $this->usage('2026-11-01 00:00:00', 9999, 9999);

        $report = app(AiUsageReport::class);
        $days = $report->days();

        $this->assertSame(['today' => 110, 'month' => 385, 'replies' => 2, 'perReply' => 165], $report->totals());
        $this->assertCount(30, $days);
        $this->assertSame([[26, 250, 25], [27, 100, 10]], $days->slice(-2)->map(fn ($d) => [$d['day'], $d['input'], $d['output']])->values()->all());
        $this->assertSame(['reply' => 330, 'voice' => 55, 'try' => 0], $report->tasks()->mapWithKeys(fn ($t) => [$t['task']->value => $t['tokens']])->all());
    }

    public function test_page_is_for_admins_and_works_empty_and_filled(): void
    {
        $this->actingAs(User::factory()->create())->get('/ai/usage')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get('/ai/usage')->assertOk()->assertSee('এখনো কোনো হিসাব নেই');
        $this->usage(now()->toDateTimeString(), 12345, 678);
        $this->get('/ai/usage')->assertOk()->assertSee('12,345');
    }
}
