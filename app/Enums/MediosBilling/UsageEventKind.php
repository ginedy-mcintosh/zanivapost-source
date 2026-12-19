<?php

declare(strict_types=1);

namespace App\Enums\MediosBilling;

use App\Ai\Agents\IdeaGenerator;
use App\Ai\Agents\MediaAltTextGenerator;
use App\Ai\Agents\PostContentShortener;
use App\Ai\Agents\PostWritingAssistant;

/**
 * What a row in `usage_events` counts. Every current kind is one successful
 * AI agent run; a new agent is counted as `ai_other` until it gets its own case.
 */
enum UsageEventKind: string
{
    case PostText = 'ai_post_text';
    case CaptionShortening = 'ai_caption_shortening';
    case Idea = 'ai_idea';
    case ImageAltText = 'ai_image_alt_text';
    case Other = 'ai_other';

    public static function forAgent(object $agent): self
    {
        return match ($agent::class) {
            PostWritingAssistant::class => self::PostText,
            PostContentShortener::class => self::CaptionShortening,
            IdeaGenerator::class => self::Idea,
            MediaAltTextGenerator::class => self::ImageAltText,
            default => self::Other,
        };
    }

    /** @return list<self> */
    public static function aiRuns(): array
    {
        return self::cases();
    }
}
