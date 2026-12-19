<?php

declare(strict_types=1);

use App\Ai\Agents\IdeaGenerator;
use App\Ai\Agents\MediaAltTextGenerator;
use App\Ai\Agents\PostContentShortener;
use App\Ai\Agents\PostWritingAssistant;
use App\Enums\Ai\PostAssistantMode;
use App\Enums\MediosBilling\UsageEventKind;
use App\Enums\SocialAccount\Platform;
use App\Enums\User\Locale;
use App\Models\Media;
use App\Models\UsageEvent;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Repurpose\CaptionAdapter;

beforeEach(function (): void {
    config()->set('trypost.self_hosted', true);

    $this->user = User::factory()->create();
    $this->workspace = Workspace::factory()->create(['user_id' => $this->user->id, 'account_id' => $this->user->account_id]);
    $this->workspace->members()->attach($this->user->id, membershipPivot('member'));
    $this->user->update(['current_workspace_id' => $this->workspace->id]);

    $this->otherWorkspace = Workspace::factory()->create();
});

test('the composer assistant records one post text run on the current workspace, without content', function () {
    PostWritingAssistant::fake(['PRIVATE-GENERATED-CAPTION']);

    $this->actingAs($this->user)
        ->postJson(route('app.posts.ai.assist'), ['mode' => 'generate', 'prompt' => 'PRIVATE-PROMPT about our launch'])
        ->assertOk();

    $event = UsageEvent::query()->sole();

    expect($event->workspace_id)->toBe($this->workspace->id)
        ->and($event->kind)->toBe(UsageEventKind::PostText)
        ->and($event->meta)->toMatchArray(['agent' => 'PostWritingAssistant', 'mode' => PostAssistantMode::Generate->value])
        ->and(array_keys($event->meta))->each->toBeIn(['agent', 'mode', 'provider', 'model', 'input_tokens', 'output_tokens'])
        ->and(json_encode($event->meta))->not->toContain('PRIVATE');
    expect(UsageEvent::query()->where('workspace_id', $this->otherWorkspace->id)->exists())->toBeFalse();
});

test('alt text generation records an image alt text run', function () {
    MediaAltTextGenerator::fake(['A chart.']);
    $asset = Media::factory()->temporaryUpload($this->workspace)->create();

    $this->actingAs($this->user)
        ->postJson(route('app.posts.ai.alt-text'), ['media_id' => $asset->id])
        ->assertOk();

    expect(UsageEvent::query()->sole())
        ->workspace_id->toBe($this->workspace->id)
        ->kind->toBe(UsageEventKind::ImageAltText);
});

test('idea generation records an idea run', function () {
    IdeaGenerator::fake([['title' => 'An idea', 'body' => 'Its body']]);

    $this->actingAs($this->user)
        ->postJson(route('app.create.ideas.generate'), ['business' => 'Bakery', 'audience' => 'Neighbours'])
        ->assertOk();

    expect(UsageEvent::query()->sole())
        ->workspace_id->toBe($this->workspace->id)
        ->kind->toBe(UsageEventKind::Idea);
});

test('caption shortening outside a request is recorded on the workspace it adapts for', function () {
    PostContentShortener::fake(['A tight caption that fits.']);

    app(CaptionAdapter::class)->adapt($this->otherWorkspace, $this->user, str_repeat('palavra ', 2000), Platform::YouTube);

    expect(UsageEvent::query()->sole())
        ->workspace_id->toBe($this->otherWorkspace->id)
        ->kind->toBe(UsageEventKind::CaptionShortening);
});

test('an AI run with no workspace context is not recorded and does not fail', function () {
    PostWritingAssistant::fake(['ok']);

    $response = (new PostWritingAssistant(PostAssistantMode::Generate, '', Locale::DEFAULT))->prompt('Hello');

    expect((string) $response)->toBe('ok')
        ->and(UsageEvent::query()->count())->toBe(0);
});

test('usage events are append only', function () {
    $event = UsageEvent::factory()->create(['workspace_id' => $this->workspace->id]);

    expect(fn () => $event->update(['kind' => UsageEventKind::Other]))->toThrow(LogicException::class);
});
