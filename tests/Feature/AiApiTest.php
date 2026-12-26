<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Models\AiApi;
use App\Models\AiInstruction;
use App\Models\Conversation;
use App\Models\Setting;
use App\Models\User;
use App\Services\AiAnswer;
use App\Services\AiApiClient;
use App\Services\AiAssistant;
use App\Services\AiException;
use App\Services\AiImages;
use App\Services\Inbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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
                app(AiApiClient::class)->call($api, $arguments, new AiImages);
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

        app(AiApiClient::class)->call($api, ['id' => '../admin?x=1'], new AiImages);

        Http::assertSent(fn ($request) => $request->url() === 'https://shop.example/orders/..%2Fadmin%3Fx%3D1');
        $this->expectException(AiException::class);
        app(AiApiClient::class)->call($api, ['id' => '..'], new AiImages);
    }

    public function test_long_results_are_shortened_and_web_pages_refused(): void
    {
        $api = $this->api();
        Http::fake(['*' => Http::sequence()
            ->push(array_fill(0, 30, ['name' => '<b>Shirt</b>', 'text' => str_repeat('a', 5000), 'empty' => null]))
            ->push('<html>shop</html>')]);

        $result = json_decode(app(AiApiClient::class)->call($api, ['search' => 'x'], new AiImages), true);
        $this->assertSame([11, 'Shirt', '[20 more not shown]'], [count($result), $result[0]['name'], $result[10]]);
        $this->assertArrayNotHasKey('empty', $result[0]);

        $this->expectExceptionMessage('JSON');
        app(AiApiClient::class)->call($api, ['search' => 'x'], new AiImages);
    }

    /** @return array<string, mixed> Shaped like a real shop's answer */
    private function shopAnswer(): array
    {
        return ['data' => [[
            'title' => 'Check Shirt', 'buying_price' => 1250, 'selling_price' => 2250, 'shipping_cost' => 60,
            'thumbnail_image' => ['urls' => ['large' => 'https://shop.example/large.webp', 'thumb' => 'https://shop.example/thumb.webp']],
            'variants' => [['sku' => 'M', 'costPrice' => '1250.00', 'stock' => 4]],
        ]], 'meta' => ['total' => 1]];
    }

    public function test_ai_sees_everything_until_fields_are_described(): void
    {
        $result = json_decode(app(AiApiClient::class)->present($this->api(), $this->shopAnswer(), new AiImages), true);

        $this->assertSame([1250, 2250], [$result['data'][0]['buying_price'], $result['data'][0]['selling_price']]);
    }

    public function test_described_fields_are_all_the_ai_sees_and_come_with_their_meaning(): void
    {
        $api = $this->api(['fields' => [
            ['path' => 'data.*.title', 'kind' => 'data', 'meaning' => 'Product name'],
            ['path' => 'data.*.variants.*.stock', 'kind' => 'data', 'meaning' => 'Pieces left'],
            ['path' => 'data.*.thumbnail_image.urls.large', 'kind' => 'image', 'meaning' => 'Photo'],
        ]]);
        $client = app(AiApiClient::class);

        $this->assertSame(
            ['data' => [['title' => 'Check Shirt', 'thumbnail_image' => ['urls' => ['large' => 'img_1']], 'variants' => [['stock' => 4]]]]],
            json_decode($client->present($api, $this->shopAnswer(), new AiImages), true),
        );
        $this->assertStringContainsString('data.*.title: Product name', $client->describe($api)['function']['description']);
        $this->assertStringContainsString('Nothing found', $client->present($api, ['data' => []], new AiImages));
    }

    public function test_fields_of_an_answer_are_listed_once_with_a_sample(): void
    {
        $fields = collect(app(AiApiClient::class)->fieldsIn($this->shopAnswer()))->keyBy('path');

        $this->assertSame('Check Shirt', $fields['data.*.title']['sample']);
        $this->assertSame('image', $fields['data.*.thumbnail_image.urls.large']['kind']);
    }

    private function answerWithPicture(string $image): Conversation
    {
        Storage::fake();
        $api = $this->api();
        foreach (['ai_enabled' => '1', 'ai_channels' => 'whatsapp', 'whatsapp_token' => 'wt', 'whatsapp_phone_number_id' => '111'] as $key => $value) {
            Setting::put($key, $value);
        }
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()->push($this->toolCall($api, ['search' => 'shirt']))
                ->push(['choices' => [['message' => ['content' => 'এই যে শার্টটা, দাম ২২৫০ টাকা। [IMAGE: img_1] [IMAGE: img_9]']]]]),
            'shop.example/api/*' => Http::response($this->shopAnswer()),
            'shop.example/large.webp' => Http::response($image),
            '*/111/media' => Http::response(['id' => 'M1']),
            '*/111/messages' => fn () => Http::response(['messages' => [['id' => uniqid('w', true)]]]),
        ]);
        $inbox = app(Inbox::class);
        $conversation = $inbox->conversation(Channel::WhatsApp, '88017', ['phone' => '88017']);
        $inbox->record($conversation, 'in', 'in1', now(), ['type' => 'text', 'body' => 'শার্ট দেখান']);

        return $conversation->refresh();
    }

    public function test_product_picture_is_sent_as_a_jpeg_before_the_text(): void
    {
        $conversation = $this->answerWithPicture(UploadedFile::fake()->image('shirt.webp', 2000, 1000)->getContent());

        $sent = $conversation->messages()->where('direction', 'out')->orderBy('id')->get();
        $this->assertSame([['image', 'Check Shirt | SKU: M | ২,২৫০ টাকা', 'sent'], ['text', 'এই যে শার্টটা, দাম ২২৫০ টাকা।', 'sent']], $sent->map(fn ($m) => [$m->type, $m->body, $m->status])->all());
        $size = getimagesizefromstring(Storage::get($sent[0]->media_path));
        $this->assertSame([1600, 800, 'image/jpeg'], [$size[0], $size[1], $size['mime']]);
        $this->assertNull($conversation->ai_status);
        $this->assertSame('Check Shirt', json_decode($sent[0]->about, true)['title']);
        $this->assertStringNotContainsString('img_', $sent[0]->about);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/111/messages') && ($request['image']['caption'] ?? null) === 'Check Shirt | SKU: M | ২,২৫০ টাকা');
    }

    public function test_question_about_a_sent_picture_reaches_the_ai_with_its_product(): void
    {
        $conversation = $this->answerWithPicture(UploadedFile::fake()->image('shirt.jpg')->getContent());
        $picture = $conversation->messages()->where('type', 'image')->sole();

        $question = $conversation->messages()->create(['direction' => 'in', 'external_id' => 'q', 'reply_to' => $picture->external_id, 'body' => 'এটার দাম কত?', 'status' => 'received', 'sent_at' => now()->addSecond()]);
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => '২২৫০ টাকা']]]])]);
        app(AiAssistant::class)->answer($question->conversation);

        $asked = Http::recorded()[0][0]['messages'];
        $this->assertStringStartsWith('[in reply to: [photo of {"title":"Check Shirt"', end($asked)['content']);
        $this->assertStringContainsString('2250', end($asked)['content']);
    }

    /** @return array<string, mixed> The customer's question as the AI gets it */
    private function askAbout(Conversation $conversation, string $quotedId): array
    {
        $conversation->messages()->create(['direction' => 'in', 'external_id' => 'q', 'reply_to' => $quotedId, 'body' => 'এটার দাম কত?', 'status' => 'received', 'sent_at' => now()->addSecond()]);
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'জি']]]])]);
        app(AiAssistant::class)->answer($conversation);
        $asked = Http::recorded()[0][0]['messages'];

        return end($asked);
    }

    public function test_ai_sees_the_quoted_picture_itself_when_its_product_is_not_known(): void
    {
        $conversation = $this->answerWithPicture(UploadedFile::fake()->image('shirt.jpg')->getContent());
        $picture = $conversation->messages()->where('type', 'image')->sole();
        $picture->update(['about' => null, 'body' => null]);

        $question = $this->askAbout($conversation, $picture->external_id);

        $this->assertSame(['type' => 'text', 'text' => '[in reply to: [photo]] এটার দাম কত?'], $question['content'][0]);
        $this->assertSame('data:image/jpeg;base64,'.base64_encode(Storage::get($picture->media_path)), $question['content'][1]['image_url']['url']);
    }

    public function test_ai_is_told_when_the_quoted_message_cannot_be_found(): void
    {
        $conversation = $this->answerWithPicture(UploadedFile::fake()->image('shirt.jpg')->getContent());

        $this->assertSame('[in reply to: unknown message] এটার দাম কত?', $this->askAbout($conversation, 'gone')['content']);
    }

    public function test_pictures_are_matched_to_their_own_product(): void
    {
        $images = new AiImages;
        $photo = fn (string $file): string => $images->name("https://shop.example/$file.jpg");

        $images->learnFrom(['data' => [
            ['title' => 'Hoodie', 'photo' => $photo('a'), 'variants' => [['size' => 'M', 'photo' => $photo('b')]]],
            ['title' => 'Shirt', 'photo' => $photo('c')],
        ]]);
        $images->learnFrom(['title' => 'Cap', 'pictures' => [['large' => $photo('d')]]]);

        $this->assertSame(['Hoodie', 'Hoodie', 'Shirt', 'Cap'], array_map(fn (string $name) => json_decode($images->about($name), true)['title'], ['img_1', 'img_2', 'img_3', 'img_4']));
    }

    public function test_name_code_and_price_come_first_and_variant_codes_stand_in_for_a_missing_one(): void
    {
        $images = new AiImages;
        $photo = fn (string $file): string => $images->name("https://shop.example/$file.jpg");

        $images->learnFrom(['data' => [
            ['description' => str_repeat('long ', 200), 'photo' => $photo('a'), 'price' => 850, 'sku' => 'H-1', 'title' => 'Hoodie', 'variants' => [['sku' => 'H-1-M']]],
            ['title' => 'Shirt', 'photo' => $photo('b'), 'variants' => [['sku' => 'S-RED', 'photo' => $photo('c')], ['sku' => 'S-BLUE']]],
        ]]);
        $images->learnFrom(['data' => ['name' => 'Cap', 'variants' => [['sku' => 'C-1', 'photo' => $photo('d')]]]]);

        $this->assertStringStartsWith('{"title":"Hoodie","sku":"H-1","price":850,', $images->about('img_1'));
        $this->assertSame(
            ['Hoodie | SKU: H-1 | ৮৫০ টাকা', 'Shirt | SKU: S-RED, S-BLUE', 'Shirt | SKU: S-RED', 'Cap | SKU: C-1'],
            array_map($images->caption(...), ['img_1', 'img_2', 'img_3', 'img_4']),
        );
    }

    public function test_caption_leaves_out_a_price_that_is_not_certain_and_never_shows_a_purchase_price(): void
    {
        $caption = function (array $prices): string {
            $images = new AiImages;
            $images->learnFrom([['title' => 'Cap', 'photo' => $images->name('https://shop.example/a.jpg'), ...$prices]]);

            return $images->caption('img_1');
        };

        $this->assertSame('Cap', $caption(['buying_price' => 500, 'costPrice' => '400']));
        $this->assertSame('Cap', $caption(['price' => 900, 'sale_price' => 700]));
        $this->assertSame('Cap', $caption(['price' => 900, 'discount_percent' => 10]));
        $this->assertSame('Cap', $caption(['variants' => [['price' => 900], ['price' => 950]]]));
        $this->assertSame('Cap | ৯০০ টাকা', $caption(['price' => '900.00', 'discount' => 0]));
    }

    public function test_unusable_picture_still_sends_the_text_and_calls_a_person(): void
    {
        $conversation = $this->answerWithPicture('<html>not a picture</html>');

        $this->assertSame(['text'], $conversation->messages()->where('direction', 'out')->pluck('type')->all());
        $this->assertSame('handoff', $conversation->ai_status);
    }

    public function test_admin_adds_edits_tests_and_deletes_an_api(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $form = ['name' => 'Shop', 'purpose' => 'Finds', 'url' => 'https://shop.example/api', 'header_name' => 'Authorization', 'header_value' => 'Bearer shop-secret', 'is_active' => 1,
            'parameters' => [7 => ['name' => 'q', 'type' => 'text', 'meaning' => 'Words', 'required' => 1], 9 => ['name' => 'token', 'type' => 'fixed', 'value' => 'hidden-token']],
            'fields' => [3 => ['path' => 'name', 'kind' => 'data', 'meaning' => 'Product name']]];

        $this->post('/ai/apis', $form)->assertSessionHasNoErrors();
        $api = AiApi::sole();
        $this->assertSame([['q', true], ['token', false]], array_map(fn ($row) => [$row['name'], $row['required']], $api->parameters));
        $this->assertSame([['path' => 'name', 'kind' => 'data', 'meaning' => 'Product name']], $api->fields);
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
        $this->post('/ai/apis', [...$valid, 'fields' => [['path' => 'data.*.variants.*.', 'kind' => 'data', 'meaning' => 'x']]])->assertSessionHasErrors('fields.0.path');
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
