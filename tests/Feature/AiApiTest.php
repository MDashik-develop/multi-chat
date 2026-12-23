<?php

namespace Tests\Feature;

use App\Models\AiApi;
use App\Models\AiInstruction;
use App\Models\Setting;
use App\Models\User;
use App\Services\AiAnswer;
use App\Services\AiApiClient;
use App\Services\AiAssistant;
use App\Services\AiException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::put('ai_gemini_key', 'gem-key');
        AiInstruction::create(['title' => 'Who', 'body' => 'You sell shirts']);
    }

    /** @return array<string, mixed> */
    private function parameter(string $name, string $type = 'text', array $more = []): array
    {
        return ['name' => $name, 'type' => $type, 'meaning' => "Meaning of $name", 'choices' => null, 'value' => null, 'required' => false, ...$more];
    }

    private function api(array $more = []): AiApi
    {
        return AiApi::create([
            'name' => 'Products', 'purpose' => 'Finds products', 'url' => 'https://shop.example/api/products', 'header_name' => 'X-Key', 'header_value' => 'shop-secret',
            'parameters' => [
                $this->parameter('search', more: ['required' => true]),
                $this->parameter('filter[max_price]', 'number'),
                $this->parameter('size', 'choice', ['choices' => 'M, L']),
                $this->parameter('per_page', 'fixed', ['value' => '5']),
            ],
            ...$more,
        ]);
    }

    /** @return array<string, mixed> */
    private function toolCall(AiApi $api, array $arguments): array
    {
        return ['choices' => [['message' => ['role' => 'assistant', 'content' => null, 'tool_calls' => [[
            'id' => 'call_1', 'type' => 'function', 'extra_content' => ['google' => ['thought_signature' => 'sig']],
            'function' => ['name' => 'api_'.$api->id, 'arguments' => json_encode($arguments)],
        ]]]]]];
    }

    private function ask(): AiAnswer
    {
        return app(AiAssistant::class)->tryOut('নীল শার্ট আছে?');
    }

    public function test_ai_looks_a_product_up_and_answers_without_learning_the_shops_secrets(): void
    {
        $api = $this->api();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push($this->toolCall($api, ['search' => 'blue shirt', 'filter_max_price' => 800, 'size' => 'L']))
                ->push(['choices' => [['message' => ['content' => 'জি, ৭৫০ টাকা।']]]]),
            'shop.example/*' => Http::response(['data' => [['name' => 'Blue shirt', 'price' => 750]]]),
        ]);

        $answer = $this->ask();

        $this->assertSame('জি, ৭৫০ টাকা।', $answer->text);
        $this->assertStringContainsString('blue shirt', $answer->lookups[0]);
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://shop.example/api/products?') && $request->method() === 'GET'
            && $request->data() === ['per_page' => '5', 'search' => 'blue shirt', 'filter[max_price]' => '800', 'size' => 'L'] && $request->hasHeader('X-Key', 'shop-secret'));

        $toAi = Http::recorded(fn ($request) => str_contains($request->url(), 'googleapis'))->map(fn ($pair) => $pair[0])->values();
        $schema = json_decode($toAi[0]->body(), true)['tools'][0]['function']['parameters'];
        $this->assertSame(['search', 'filter_max_price', 'size'], array_keys($schema['properties']));
        $this->assertSame(['type' => 'string', 'description' => 'Meaning of size', 'enum' => ['M', 'L']], $schema['properties']['size']);
        $this->assertSame(['search'], $schema['required']);
        $this->assertSame('sig', $toAi[1]['messages'][2]['tool_calls'][0]['extra_content']['google']['thought_signature']);
        $this->assertStringContainsString('750', $toAi[1]['messages'][3]['content']);
        $this->assertStringNotContainsString('shop-secret', $toAi[0]->body().$toAi[1]->body());
        $this->assertStringNotContainsString('per_page', $toAi[0]->body());
    }

    public function test_failing_shop_is_reported_to_the_ai_and_the_admin(): void
    {
        $api = $this->api();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()->push($this->toolCall($api, ['search' => 'x']))->push(['choices' => [['message' => ['content' => '[HANDOFF] একটু পরে জানাচ্ছি।']]]]),
            'shop.example/*' => Http::response('down', 500),
        ]);

        $this->assertTrue($this->ask()->needsPerson);
        $this->assertStringContainsString('HTTP 500', Setting::get('ai_last_error'));
    }

    public function test_ai_must_answer_after_a_few_rounds_of_looking_up(): void
    {
        $api = $this->api();
        Http::fake([
            'generativelanguage.googleapis.com/*' => fn ($request) => $request['tool_choice'] === 'none'
                ? Http::response(['choices' => [['message' => ['content' => 'পাইনি']]]])
                : Http::response($this->toolCall($api, ['search' => 'x'])),
            'shop.example/*' => fn () => Http::response([]),
        ]);

        $this->assertSame('পাইনি', $this->ask()->text);
        $this->assertCount(3, Http::recorded(fn ($request) => str_contains($request->url(), 'shop.example')));
    }

    public function test_switched_off_api_is_not_offered(): void
    {
        $this->api(['is_active' => false]);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'hi']]]])]);

        $this->ask();

        Http::assertSent(fn ($request) => ! isset($request['tools']));
    }

    public function test_values_from_the_ai_are_checked_before_the_shop_is_called(): void
    {
        $api = $this->api();
        Http::fake();

        foreach ([[], ['search' => 'x', 'size' => 'XXL'], ['search' => 'x', 'filter_max_price' => 'cheap']] as $arguments) {
            try {
                app(AiApiClient::class)->call($api, $arguments);
                $this->fail('Accepted '.json_encode($arguments));
            } catch (AiException) {
                Http::assertNothingSent();
            }
        }
    }

    public function test_value_in_the_address_cannot_leave_its_place(): void
    {
        $api = $this->api(['url' => 'https://shop.example/orders/{id}', 'parameters' => [$this->parameter('id')]]);
        Http::fake(['*' => fn () => Http::response(['ok' => true])]);

        app(AiApiClient::class)->call($api, ['id' => '../admin?x=1']);

        Http::assertSent(fn ($request) => $request->url() === 'https://shop.example/orders/..%2Fadmin%3Fx%3D1');
        $this->expectException(AiException::class);
        app(AiApiClient::class)->call($api, ['id' => '..']);
    }

    public function test_long_results_are_shortened_and_web_pages_refused(): void
    {
        $api = $this->api();
        Http::fake(['*' => Http::sequence()
            ->push(array_fill(0, 30, ['name' => '<b>Shirt</b>', 'text' => str_repeat('a', 5000), 'empty' => null]))
            ->push('<html>shop</html>')]);

        $result = json_decode(app(AiApiClient::class)->call($api, ['search' => 'x']), true);
        $this->assertSame([11, 'Shirt', '[20 more not shown]'], [count($result), $result[0]['name'], $result[10]]);
        $this->assertArrayNotHasKey('empty', $result[0]);

        $this->expectExceptionMessage('JSON');
        app(AiApiClient::class)->call($api, ['search' => 'x']);
    }

    public function test_admin_adds_edits_tests_and_deletes_an_api(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $form = ['name' => 'Shop', 'purpose' => 'Finds', 'url' => 'https://shop.example/api', 'header_name' => 'Authorization', 'header_value' => 'Bearer shop-secret', 'is_active' => 1,
            'parameters' => [7 => ['name' => 'q', 'type' => 'text', 'meaning' => 'Words', 'required' => 1], 9 => ['name' => 'token', 'type' => 'fixed', 'value' => 'hidden-token']]];

        $this->post('/ai/apis', $form)->assertSessionHasNoErrors();
        $api = AiApi::sole();
        $this->assertSame([['q', true], ['token', false]], array_map(fn ($row) => [$row['name'], $row['required']], $api->parameters));
        $stored = json_encode(DB::table('ai_apis')->first());
        $this->assertStringNotContainsString('shop-secret', $stored);
        $this->assertStringNotContainsString('hidden-token', $stored);
        $this->get(route('ai.apis.edit', $api))->assertOk()->assertSee('Words')->assertDontSee('shop-secret');
        $this->get('/ai')->assertOk()->assertSee('Shop');

        $this->put(route('ai.apis.update', $api), [...$form, 'header_value' => '', 'name' => 'New name'])->assertSessionHasNoErrors();
        $this->assertSame(['New name', 'Bearer shop-secret'], [$api->refresh()->name, $api->header_value]);

        Http::fake(['*' => Http::response(['name' => 'Blue shirt'])]);
        $this->followingRedirects()->post(route('ai.apis.test', $api), ['values' => ['q' => 'blue']])->assertOk()->assertSee('Blue shirt');

        $this->delete(route('ai.apis.destroy', $api));
        $this->assertModelMissing($api);
    }

    public function test_incomplete_or_unsafe_apis_are_refused(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $valid = ['name' => 'Shop', 'purpose' => 'Finds', 'url' => 'https://shop.example/api'];
        $row = fn (array $row): array => [...$valid, 'parameters' => [$row]];

        $this->post('/ai/apis', [...$valid, 'url' => 'http://shop.example/api'])->assertSessionHasErrors('url');
        $this->post('/ai/apis', [...$valid, 'url' => 'https://shop.example/api?q=1'])->assertSessionHasErrors('url');
        $this->post('/ai/apis', [...$valid, 'url' => 'https://shop.example/{id}'])->assertSessionHasErrors('url');
        $this->post('/ai/apis', $row(['name' => 'q', 'type' => 'text']))->assertSessionHasErrors('parameters.0.meaning');
        $this->post('/ai/apis', $row(['name' => 'q', 'type' => 'choice', 'meaning' => 'x']))->assertSessionHasErrors('parameters.0.choices');
        $this->post('/ai/apis', $row(['name' => 'q', 'type' => 'fixed']))->assertSessionHasErrors('parameters.0.value');
        $this->assertDatabaseEmpty('ai_apis');
    }

    public function test_only_admins_reach_the_api_pages(): void
    {
        $api = $this->api();
        $this->actingAs(User::factory()->create());

        $this->get('/ai/apis/create')->assertForbidden();
        $this->get(route('ai.apis.edit', $api))->assertForbidden();
        $this->post(route('ai.apis.test', $api))->assertForbidden();
        $this->delete(route('ai.apis.destroy', $api))->assertForbidden();
    }
}
