<?php

declare(strict_types=1);

namespace App\Enums\Integration;

use App\Enums\AccessToken\McpClient;

enum Integration: string
{
    case ChatGpt = 'chatgpt';
    case Claude = 'claude';
    case N8n = 'n8n';
    case Zapier = 'zapier';
    case Mcp = 'mcp';

    /**
     * @return list<self>
     */
    public static function available(): array
    {
        return collect(self::cases())
            ->filter(fn (self $integration): bool => $integration->isAvailable())
            ->values()
            ->all();
    }

    /**
     * The official apps only talk to TryPost Cloud; a self-hosted install connects through its own MCP server.
     */
    public function isAvailable(): bool
    {
        if ($this === self::Mcp) {
            return true;
        }

        if ($this->comingSoon()) {
            return false;
        }

        return ! config('trypost.self_hosted');
    }

    /**
     * ZanivaPost is not listed in the ChatGPT, Claude, n8n or Zapier directories yet. Their cards say
     * "Coming soon" and their pages are not served, so no link leads to another product's listing.
     */
    public function comingSoon(): bool
    {
        return $this !== self::Mcp;
    }

    /**
     * @return list<self>
     */
    public static function comingSoonList(): array
    {
        return collect(self::cases())
            ->filter(fn (self $integration): bool => $integration->comingSoon())
            ->values()
            ->all();
    }

    public function usesApiKey(): bool
    {
        return match ($this) {
            self::N8n, self::Zapier => true,
            self::ChatGpt, self::Claude, self::Mcp => false,
        };
    }

    public function follows(McpClient $client): bool
    {
        return match ($this) {
            self::ChatGpt => $client === McpClient::ChatGpt,
            self::Claude => $client === McpClient::Claude,
            self::Mcp => true,
            self::N8n, self::Zapier => false,
        };
    }
}
