<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MediosBilling\UsageEventKind;
use App\Models\UsageEvent;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsageEvent>
 */
class UsageEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'kind' => UsageEventKind::PostText,
            'meta' => ['agent' => 'PostWritingAssistant'],
            'created_at' => now(),
        ];
    }
}
