<?php

declare(strict_types=1);

use App\Enums\MediosBilling\UsageEventKind;
use App\Enums\Post\Status as PostStatus;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\UsageEvent;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

const MEDIOSBILLING_TEST_KEY = 'test-usage-key-placeholder-0123456789abcdef';

/**
 * The signature MediosBilling sends: HMAC-SHA256 over method, request target,
 * timestamp, nonce and the SHA-256 of the body, joined by newlines.
 */
function mediosBillingSignature(string $key, string $method, string $target, string $timestamp, string $nonce, string $body = ''): string
{
    return hash_hmac('sha256', implode("\n", [$method, $target, $timestamp, $nonce, hash('sha256', $body)]), $key);
}

/**
 * Sends a signed GET to the usage API. Every header can be overridden or
 * dropped (null) to build the failure cases.
 *
 * @param  array<string, string|null>  $overrides
 */
function mediosBillingGet(mixed $test, string $target, array $overrides = [], ?string $signWith = null, ?string $signTarget = null): TestResponse
{
    $timestamp = $overrides['X-Timestamp'] ?? (string) now()->getTimestamp();
    $nonce = $overrides['X-Nonce'] ?? Str::random(32);
    $key = $signWith ?? MEDIOSBILLING_TEST_KEY;

    $headers = array_filter([
        'Accept' => 'application/json',
        'Authorization' => 'Bearer '.MEDIOSBILLING_TEST_KEY,
        'X-Timestamp' => $timestamp,
        'X-Nonce' => $nonce,
        'X-Signature' => mediosBillingSignature($key, 'GET', $signTarget ?? $target, $timestamp, $nonce),
        ...$overrides,
    ], fn (?string $value): bool => $value !== null);

    return $test->withHeaders($headers)->get($target);
}

function mediosBillingUsageUrl(string $from = '2026-11-01', string $to = '2026-11-30', array $extra = []): string
{
    return '/api/billing/v1/usage?'.http_build_query(['from' => $from, 'to' => $to, ...$extra]);
}

/**
 * A workspace on its own account, with an owner who is also the account owner.
 */
function mediosBillingWorkspace(string $name, string $email, string $createdAt): Workspace
{
    $owner = User::factory()->create(['email' => $email]);
    $owner->account->update(['owner_id' => $owner->id]);

    $workspace = Workspace::factory()->create(['user_id' => $owner->id, 'account_id' => $owner->account_id, 'name' => $name]);
    $workspace->forceFill(['created_at' => Carbon::parse($createdAt)])->saveQuietly();

    return $workspace;
}

beforeEach(function (): void {
    config()->set('mediosbilling.usage_api.key', MEDIOSBILLING_TEST_KEY);
    Carbon::setTestNow('2026-12-19 12:00:00');
});

afterEach(function (): void {
    Carbon::setTestNow();
});

describe('authentication', function (): void {
    test('an unset key never authenticates and is logged once', function () {
        config()->set('mediosbilling.usage_api.key', null);
        Log::spy();

        mediosBillingGet($this, mediosBillingUsageUrl(), signWith: '')
            ->assertUnauthorized()
            ->assertExactJson(['name' => 'unauthorized', 'message' => 'Unauthenticated.']);
        mediosBillingGet($this, mediosBillingUsageUrl(), ['Authorization' => 'Bearer '], signWith: '')->assertUnauthorized();

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message): bool => str_contains($message, 'MEDIOSBILLING_USAGE_KEY is not configured'))
            ->once();
    });

    test('an empty configured key never authenticates, even with an empty bearer and a signature made with it', function () {
        config()->set('mediosbilling.usage_api.key', '');

        mediosBillingGet($this, mediosBillingUsageUrl(), ['Authorization' => 'Bearer '], signWith: '')->assertUnauthorized();
        mediosBillingGet($this, mediosBillingUsageUrl(), ['Authorization' => null], signWith: '')->assertUnauthorized();
    });

    test('a request without the key is rejected', function () {
        mediosBillingGet($this, mediosBillingUsageUrl(), ['Authorization' => null])->assertUnauthorized();
    });

    test('a wrong key is rejected even when the signature matches that key', function () {
        $wrongKey = 'wrong-key-placeholder-0123456789abcdef0123';

        mediosBillingGet($this, mediosBillingUsageUrl(), ['Authorization' => 'Bearer '.$wrongKey], signWith: $wrongKey)->assertUnauthorized();
    });

    test('a non-ASCII key header is a 401, not a 500', function () {
        mediosBillingGet($this, mediosBillingUsageUrl(), ['Authorization' => "Bearer cl\u{00e9}-\u{00f1}"])->assertUnauthorized();
    });

    test('a missing, malformed or wrong signature is rejected', function () {
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Signature' => null])->assertUnauthorized();
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Signature' => 'not-hex'])->assertUnauthorized();
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Signature' => str_repeat('0', 64)])->assertUnauthorized();
    });

    test('a signature over a different query string is rejected', function () {
        mediosBillingGet($this, mediosBillingUsageUrl(to: '2026-11-15'), signTarget: mediosBillingUsageUrl())->assertUnauthorized();
    });

    test('a stale or future timestamp is rejected', function () {
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Timestamp' => (string) now()->subSeconds(301)->getTimestamp()])->assertUnauthorized();
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Timestamp' => (string) now()->addSeconds(301)->getTimestamp()])->assertUnauthorized();
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Timestamp' => 'yesterday'])->assertUnauthorized();
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Timestamp' => null])->assertUnauthorized();
    });

    test('a timestamp inside the 300 second window is accepted', function () {
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Timestamp' => (string) now()->subSeconds(299)->getTimestamp()])->assertOk();
    });

    test('a replayed nonce is rejected', function () {
        $headers = ['X-Nonce' => 'replayed-nonce-0123456789abcdef', 'X-Timestamp' => (string) now()->getTimestamp()];

        mediosBillingGet($this, mediosBillingUsageUrl(), $headers)->assertOk();
        mediosBillingGet($this, mediosBillingUsageUrl(), $headers)->assertUnauthorized();
    });

    test('a malformed nonce is rejected', function () {
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Nonce' => 'short'])->assertUnauthorized();
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Nonce' => str_repeat('a', 20).'/..'])->assertUnauthorized();
        mediosBillingGet($this, mediosBillingUsageUrl(), ['X-Nonce' => null])->assertUnauthorized();
    });

    test('a nonce store that is down fails closed', function () {
        config()->set('database.redis.client', 'predis');
        config()->set('database.redis.mediosbilling_unreachable', ['host' => '127.0.0.1', 'port' => 1, 'database' => 0, 'timeout' => 0.2]);
        config()->set('cache.stores.mediosbilling_unreachable', ['driver' => 'redis', 'connection' => 'mediosbilling_unreachable']);
        config()->set('mediosbilling.usage_api.nonce_cache_store', 'mediosbilling_unreachable');

        mediosBillingGet($this, mediosBillingUsageUrl())
            ->assertStatus(Response::HTTP_SERVICE_UNAVAILABLE)
            ->assertExactJson(['name' => 'service_unavailable', 'message' => 'Service temporarily unavailable.']);
    });

    test('the usage key does not open the workspace API', function () {
        $this->withHeaders(['Accept' => 'application/json', 'Authorization' => 'Bearer '.MEDIOSBILLING_TEST_KEY])
            ->get(route('api.workspace.show'))
            ->assertUnauthorized();
    });

    test('a workspace API key does not open the usage API', function () {
        config()->set('trypost.self_hosted', true);
        $token = createApiTestToken()['plain_token'];

        $this->withHeaders(['Accept' => 'application/json', 'Authorization' => 'Bearer '.$token])
            ->get(route('api.workspace.show'))
            ->assertOk();

        mediosBillingGet($this, mediosBillingUsageUrl(), ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
        mediosBillingGet($this, mediosBillingUsageUrl(), ['Authorization' => 'Bearer '.$token], signWith: $token)->assertUnauthorized();
    });

    test('the routes are rate limited and kept out of the workspace API namespace', function () {
        foreach (['mediosbilling.usage.index', 'mediosbilling.usage.show'] as $name) {
            $route = Route::getRoutes()->getByName($name);

            expect($route->gatherMiddleware())->toContain('throttle:60,1')
                ->and($route->gatherMiddleware())->not->toContain('auth:api')
                ->and($route->getName())->not->toStartWith('api.');
        }
    });
});

describe('usage', function (): void {
    beforeEach(function (): void {
        $this->acme = mediosBillingWorkspace('Acme', 'owner@acme.test', '2026-01-10 09:00:00');
        $this->globex = mediosBillingWorkspace('Globex', 'owner@globex.test', '2026-02-10 09:00:00');

        $inNovember = Carbon::parse('2026-11-10 10:00:00');
        $inOctober = Carbon::parse('2026-10-31 23:59:59');

        $post = fn (Workspace $workspace, array $attributes = []) => Post::factory()->state([
            'workspace_id' => $workspace->id,
            'user_id' => $workspace->user_id,
            'content' => 'PRIVATE-POST-CONTENT '.$workspace->name,
            ...$attributes,
        ]);

        // Acme: 3 scheduled in November (1 still waiting, 1 published, 1 failed), 1 draft, 1 imported, 1 scheduled in October.
        $post($this->acme)->scheduled()->create(['scheduled_at' => $inNovember]);
        $post($this->acme)->published()->create(['scheduled_at' => $inNovember, 'published_at' => $inNovember]);
        $post($this->acme)->failed()->create(['scheduled_at' => $inNovember, 'publication_updated_at' => $inNovember]);
        $post($this->acme)->draft()->create(['scheduled_at' => $inNovember]);
        $post($this->acme)->imported()->create(['scheduled_at' => $inNovember, 'published_at' => $inNovember]);
        $post($this->acme)->published()->create(['scheduled_at' => $inOctober, 'published_at' => $inOctober]);

        // Globex: 1 published on the last second of November, 2 failed (one in December).
        $post($this->globex)->published()->create(['scheduled_at' => Carbon::parse('2026-11-30 23:59:59'), 'published_at' => Carbon::parse('2026-11-30 23:59:59')]);
        $post($this->globex)->failed()->create(['scheduled_at' => $inNovember, 'publication_updated_at' => $inNovember]);
        $post($this->globex)->failed()->create(['scheduled_at' => Carbon::parse('2026-12-01 00:00:00'), 'publication_updated_at' => Carbon::parse('2026-12-01 00:00:00')]);

        SocialAccount::factory()->instagram()->create(['workspace_id' => $this->acme->id, 'access_token' => 'PRIVATE-ACCESS-TOKEN']);
        SocialAccount::factory()->instagram()->create(['workspace_id' => $this->acme->id]);
        SocialAccount::factory()->x()->create(['workspace_id' => $this->acme->id]);
        SocialAccount::factory()->facebook()->disconnected()->create(['workspace_id' => $this->acme->id]);
        SocialAccount::factory()->linkedin()->create(['workspace_id' => $this->globex->id]);

        UsageEvent::factory()->count(2)->create(['workspace_id' => $this->acme->id, 'kind' => UsageEventKind::PostText, 'created_at' => $inNovember]);
        UsageEvent::factory()->create(['workspace_id' => $this->acme->id, 'kind' => UsageEventKind::ImageAltText, 'created_at' => $inNovember]);
        UsageEvent::factory()->create(['workspace_id' => $this->acme->id, 'kind' => UsageEventKind::Idea, 'created_at' => $inOctober]);
        UsageEvent::factory()->create(['workspace_id' => $this->globex->id, 'kind' => UsageEventKind::CaptionShortening, 'created_at' => $inNovember]);
    });

    test('lists each workspace with its own counts for the period', function () {
        $response = mediosBillingGet($this, mediosBillingUsageUrl())->assertOk();

        $response->assertJsonPath('meta.period', ['from' => '2026-11-01', 'to' => '2026-11-30', 'timezone' => 'UTC'])
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.workspace_id', $this->acme->id)
            ->assertJsonPath('data.1.workspace_id', $this->globex->id);

        expect($response->json('data.0'))->toMatchArray([
            'workspace_id' => $this->acme->id,
            'name' => 'Acme',
            'owner_email' => 'owner@acme.test',
            'created_at' => '2026-01-10T09:00:00Z',
            'posts_scheduled' => 3,
            'posts_published' => 1,
            'posts_failed' => 1,
            'platforms_connected' => ['total' => 3, 'by_platform' => ['instagram' => 2, 'x' => 1]],
            'ai_content_runs' => ['total' => 3, 'by_kind' => [
                'ai_post_text' => 2,
                'ai_caption_shortening' => 0,
                'ai_idea' => 0,
                'ai_image_alt_text' => 1,
                'ai_other' => 0,
            ]],
        ]);

        expect($response->json('data.1'))->toMatchArray([
            'workspace_id' => $this->globex->id,
            'owner_email' => 'owner@globex.test',
            'posts_scheduled' => 2,
            'posts_published' => 1,
            'posts_failed' => 1,
            'platforms_connected' => ['total' => 1, 'by_platform' => ['linkedin' => 1]],
            'ai_content_runs' => ['total' => 1, 'by_kind' => [
                'ai_post_text' => 0,
                'ai_caption_shortening' => 1,
                'ai_idea' => 0,
                'ai_image_alt_text' => 0,
                'ai_other' => 0,
            ]],
        ]);
    });

    test('shows one workspace without counting another workspace', function () {
        mediosBillingGet($this, '/api/billing/v1/usage/'.$this->globex->id.'?from=2026-11-01&to=2026-11-30')
            ->assertOk()
            ->assertJsonPath('data.workspace_id', $this->globex->id)
            ->assertJsonPath('data.posts_scheduled', 2)
            ->assertJsonPath('data.posts_published', 1)
            ->assertJsonPath('data.posts_failed', 1)
            ->assertJsonPath('data.platforms_connected', ['total' => 1, 'by_platform' => ['linkedin' => 1]])
            ->assertJsonPath('data.ai_content_runs.total', 1)
            ->assertJsonPath('meta.period.from', '2026-11-01');
    });

    test('the date range filters every count', function () {
        $response = mediosBillingGet($this, mediosBillingUsageUrl('2026-10-01', '2026-10-31'))->assertOk();

        expect($response->json('data.0'))->toMatchArray([
            'posts_scheduled' => 1,
            'posts_published' => 1,
            'posts_failed' => 0,
        ])->and($response->json('data.0.ai_content_runs.total'))->toBe(1)
            ->and($response->json('data.0.ai_content_runs.by_kind.ai_idea'))->toBe(1)
            ->and($response->json('data.1.posts_scheduled'))->toBe(0)
            ->and($response->json('data.1.ai_content_runs.total'))->toBe(0);

        $december = mediosBillingGet($this, mediosBillingUsageUrl('2026-12-01', '2026-12-01'))->assertOk();
        expect($december->json('data.1.posts_failed'))->toBe(1)
            ->and($december->json('data.1.posts_published'))->toBe(0);
    });

    test('connected platforms are the current state, whatever the period', function () {
        mediosBillingGet($this, mediosBillingUsageUrl('2020-01-01', '2020-01-31'))
            ->assertOk()
            ->assertJsonPath('data.0.platforms_connected.total', 3);
    });

    test('reports the account plan and subscription status without payment details', function () {
        subscribeAccount($this->acme->account, ['stripe_id' => 'sub_PRIVATE_STRIPE_ID', 'stripe_price' => 'price_PRIVATE']);

        $response = mediosBillingGet($this, mediosBillingUsageUrl())->assertOk();

        expect($response->json('data.0.account'))->toBe([
            'id' => $this->acme->account_id,
            'plan' => null,
            'subscription_status' => 'active',
            'trial_ends_at' => null,
        ])->and($response->getContent())->not->toContain('PRIVATE_STRIPE')
            ->and($response->getContent())->not->toContain('price_PRIVATE');
    });

    test('the output carries no customer content, tokens or secrets', function () {
        $list = mediosBillingGet($this, mediosBillingUsageUrl())->assertOk();
        $one = mediosBillingGet($this, '/api/billing/v1/usage/'.$this->acme->id.'?from=2026-11-01&to=2026-11-30')->assertOk();

        foreach ([$list, $one] as $response) {
            expect($response->getContent())
                ->not->toContain('PRIVATE-POST-CONTENT')
                ->not->toContain('PRIVATE-ACCESS-TOKEN')
                ->not->toContain('access_token')
                ->not->toContain('content"');
        }

        expect(array_keys($list->json('data.0')))->toBe([
            'workspace_id', 'name', 'owner_email', 'created_at', 'account',
            'posts_scheduled', 'posts_published', 'posts_failed', 'platforms_connected', 'ai_content_runs',
        ]);
    });

    test('paginates the list', function () {
        $first = mediosBillingGet($this, mediosBillingUsageUrl(extra: ['per_page' => 1]))->assertOk();
        $second = mediosBillingGet($this, mediosBillingUsageUrl(extra: ['per_page' => 1, 'page' => 2]))->assertOk();

        $first->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.workspace_id', $this->acme->id)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 2);
        $second->assertJsonCount(1, 'data')->assertJsonPath('data.0.workspace_id', $this->globex->id);
    });

    test('an unknown or malformed workspace id is a 404', function () {
        mediosBillingGet($this, '/api/billing/v1/usage/'.Str::uuid7().'?from=2026-11-01&to=2026-11-30')
            ->assertNotFound()
            ->assertExactJson(['name' => 'not_found', 'message' => 'Workspace not found.']);
        mediosBillingGet($this, '/api/billing/v1/usage/not-a-uuid?from=2026-11-01&to=2026-11-30')->assertNotFound();
    });

    test('validates the period and page size', function (array $query, string $field) {
        mediosBillingGet($this, '/api/billing/v1/usage?'.http_build_query($query))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field]);
    })->with([
        'missing from' => [['to' => '2026-11-30'], 'from'],
        'missing to' => [['from' => '2026-11-01'], 'to'],
        'bad date' => [['from' => '2026-13-01', 'to' => '2026-11-30'], 'from'],
        'to before from' => [['from' => '2026-11-30', 'to' => '2026-11-01'], 'to'],
        'range too long' => [['from' => '2025-01-01', 'to' => '2026-11-30'], 'to'],
        'page size too big' => [['from' => '2026-11-01', 'to' => '2026-11-30', 'per_page' => 101], 'per_page'],
    ]);

    test('a draft or pending approval post is never counted as scheduled', function () {
        Post::factory()->pendingApproval()->create(['workspace_id' => $this->globex->id, 'scheduled_at' => Carbon::parse('2026-11-11 10:00:00')]);

        mediosBillingGet($this, mediosBillingUsageUrl())
            ->assertOk()
            ->assertJsonPath('data.1.posts_scheduled', 2);

        expect(Post::query()->where('workspace_id', $this->globex->id)->where('status', PostStatus::PendingApproval)->count())->toBe(1);
    });
});
