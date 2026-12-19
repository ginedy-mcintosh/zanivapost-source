<?php

declare(strict_types=1);

namespace App\Actions\MediosBilling;

use App\Enums\MediosBilling\UsageEventKind;
use App\Enums\Post\Status as PostStatus;
use App\Models\Account;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\Subscription;
use App\Models\UsageEvent;
use App\Models\Workspace;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Usage counts per workspace for MediosBilling. Each count is one grouped
 * query with an explicit `workspace_id IN (...)` predicate over the given
 * workspaces only, so one workspace's numbers never include another's.
 * Only identifiers, names, the owner email and counts leave this class: no
 * post content, no tokens, no payment identifiers.
 */
final class BuildWorkspaceUsage
{
    /** Statuses of a post that was put on the calendar (drafts and approval requests were not). */
    private const array SCHEDULED_STATUSES = [
        PostStatus::Scheduled,
        PostStatus::Publishing,
        PostStatus::Published,
        PostStatus::Failed,
    ];

    /**
     * The relations execute() reads; eager-load them on the workspaces.
     *
     * @return array<int|string, mixed>
     */
    public static function relations(): array
    {
        return [
            'owner:id,email',
            'account:id,owner_id,plan_id,trial_ends_at',
            'account.owner:id,email',
            'account.plan:id,slug',
            'account.subscriptions' => fn (HasMany $subscriptions): HasMany => $subscriptions->where('type', Account::SUBSCRIPTION_NAME),
        ];
    }

    /**
     * @param  Collection<int, Workspace>  $workspaces
     * @return list<array<string, mixed>>
     */
    public static function execute(Collection $workspaces, CarbonInterface $from, CarbonInterface $until): array
    {
        $ids = $workspaces->pluck('id')->map(fn (mixed $id): string => (string) $id)->all();

        if ($ids === []) {
            return [];
        }

        $scheduled = self::countPerWorkspace(Post::query()
            ->createdInTryPost()
            ->whereIn('posts.status', self::SCHEDULED_STATUSES)
            ->whereBetween('posts.scheduled_at', [$from, $until]), $ids);
        $published = self::countPerWorkspace(Post::query()->createdInTryPost()->wentOutBetween($from, $until), $ids);
        $failed = self::countPerWorkspace(Post::query()->createdInTryPost()->publicationRefusedBetween($from, $until), $ids);

        $channels = SocialAccount::query()
            ->connected()
            ->whereIn('social_accounts.workspace_id', $ids)
            ->countChannelsBy('social_accounts.workspace_id', 'social_accounts.platform')
            ->get()
            ->groupBy('workspace_id');

        $aiRuns = UsageEvent::query()
            ->countPerWorkspaceAndKind($ids, $from, $until)
            ->get()
            ->groupBy('workspace_id');

        return $workspaces->map(fn (Workspace $workspace): array => [
            'workspace_id' => $workspace->id,
            'name' => $workspace->name,
            'owner_email' => $workspace->owner?->email ?? $workspace->account?->owner?->email,
            'created_at' => $workspace->created_at?->toIso8601ZuluString(),
            'account' => self::account($workspace),
            'posts_scheduled' => $scheduled[$workspace->id] ?? 0,
            'posts_published' => $published[$workspace->id] ?? 0,
            'posts_failed' => $failed[$workspace->id] ?? 0,
            'platforms_connected' => self::platforms($channels->get($workspace->id, collect())),
            'ai_content_runs' => self::aiRuns($aiRuns->get($workspace->id, collect())),
        ])->values()->all();
    }

    /**
     * @param  Builder<Post>  $posts
     * @param  list<string>  $ids
     * @return array<string, int>
     */
    private static function countPerWorkspace(Builder $posts, array $ids): array
    {
        return $posts->whereIn('posts.workspace_id', $ids)
            ->countPostsBy('posts.workspace_id')
            ->toBase()
            ->pluck('total', 'workspace_id')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
    }

    /**
     * @return array{id: string|null, plan: string|null, subscription_status: string|null, trial_ends_at: string|null}
     */
    private static function account(Workspace $workspace): array
    {
        $account = $workspace->account;
        /** @var Subscription|null $subscription */
        $subscription = $account?->subscriptions->first();

        return [
            'id' => $account?->id,
            'plan' => $account?->plan?->slug?->value,
            'subscription_status' => $subscription?->stripe_status,
            'trial_ends_at' => $account?->trial_ends_at?->toIso8601ZuluString(),
        ];
    }

    /**
     * @param  Collection<int, SocialAccount>  $rows
     * @return array{total: int, by_platform: object} by_platform is an object so an empty one encodes as {}
     */
    private static function platforms(Collection $rows): array
    {
        $byPlatform = $rows
            ->mapWithKeys(fn (SocialAccount $row): array => [$row->platform->value => (int) $row->getAttribute('total')])
            ->sortKeys()
            ->all();

        return ['total' => array_sum($byPlatform), 'by_platform' => (object) $byPlatform];
    }

    /**
     * @param  Collection<int, UsageEvent>  $rows
     * @return array{total: int, by_kind: array<string, int>}
     */
    private static function aiRuns(Collection $rows): array
    {
        $counted = $rows->mapWithKeys(fn (UsageEvent $row): array => [$row->kind->value => (int) $row->getAttribute('total')]);

        $byKind = collect(UsageEventKind::aiRuns())
            ->mapWithKeys(fn (UsageEventKind $kind): array => [$kind->value => $counted->get($kind->value, 0)])
            ->all();

        return ['total' => array_sum($byKind), 'by_kind' => $byKind];
    }
}
