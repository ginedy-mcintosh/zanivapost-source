<?php

declare(strict_types=1);

namespace App\Listeners\MediosBilling;

use App\Ai\Agents\PostWritingAssistant;
use App\Enums\MediosBilling\UsageEventKind;
use App\Models\UsageEvent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Events\AgentPrompted;

/**
 * Appends one `usage_events` row per successful AI agent run, so MediosBilling
 * can read AI usage per workspace. laravel/ai fires AgentPrompted after every
 * agent call that returned; failed calls throw before it and are not counted.
 *
 * The workspace is server-derived, never taken from the request: first the
 * hidden context a background caller sets (CaptionAdapter during repurpose),
 * else the signed-in user's current workspace, which is the one every AI
 * controller and LoadWorkspaceFromToken use. Recording never breaks the AI call.
 */
class RecordAiUsage
{
    public const string WORKSPACE_CONTEXT_KEY = 'mediosbilling.usage_workspace_id';

    public function handle(AgentPrompted $event): void
    {
        rescue(function () use ($event): void {
            $agent = $event->prompt->agent;
            $workspaceId = Context::getHidden(self::WORKSPACE_CONTEXT_KEY) ?? Auth::user()?->current_workspace_id;

            if ($workspaceId === null) {
                Log::warning('AI run without a workspace context was not recorded for usage.', ['agent' => class_basename($agent)]);

                return;
            }

            UsageEvent::query()->create([
                'workspace_id' => $workspaceId,
                'kind' => UsageEventKind::forAgent($agent),
                'meta' => array_filter([
                    'agent' => class_basename($agent),
                    'mode' => $agent instanceof PostWritingAssistant ? $agent->mode->value : null,
                    'provider' => data_get($event->response, 'meta.provider'),
                    'model' => data_get($event->response, 'meta.model'),
                    'input_tokens' => data_get($event->response, 'usage.promptTokens'),
                    'output_tokens' => data_get($event->response, 'usage.completionTokens'),
                ], fn (mixed $value): bool => $value !== null),
            ]);
        });
    }
}
