<?php

declare(strict_types=1);

namespace App\Http\Controllers\MediosBilling;

use App\Actions\MediosBilling\BuildWorkspaceUsage;
use App\Http\Controllers\Controller;
use App\Http\Requests\MediosBilling\UsageRequest;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Read-only usage API for the MediosBilling CRM (docs/zaniva/USAGE-API.md).
 * Reaches every workspace by design: it is a service-to-service read behind
 * VerifyUsageApiSignature, and returns counts only.
 */
class UsageController extends Controller
{
    public function index(UsageRequest $request): JsonResponse
    {
        $workspaces = Workspace::query()
            ->with(BuildWorkspaceUsage::relations())
            ->orderBy('workspaces.created_at')
            ->orderBy('workspaces.id')
            ->paginate($request->perPage());

        return response()->json([
            'data' => BuildWorkspaceUsage::execute($workspaces->getCollection(), $request->from(), $request->to()),
            'meta' => [
                'period' => $this->period($request),
                'current_page' => $workspaces->currentPage(),
                'per_page' => $workspaces->perPage(),
                'last_page' => $workspaces->lastPage(),
                'total' => $workspaces->total(),
            ],
        ]);
    }

    public function show(UsageRequest $request, string $workspace): JsonResponse
    {
        $found = Str::isUuid($workspace)
            ? Workspace::query()->with(BuildWorkspaceUsage::relations())->whereKey($workspace)->first()
            : null;

        if ($found === null) {
            return response()->json(['name' => 'not_found', 'message' => 'Workspace not found.'], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'data' => BuildWorkspaceUsage::execute(collect([$found]), $request->from(), $request->to())[0],
            'meta' => ['period' => $this->period($request)],
        ]);
    }

    /**
     * @return array{from: string, to: string, timezone: string}
     */
    private function period(UsageRequest $request): array
    {
        return [
            'from' => $request->from()->toDateString(),
            'to' => $request->to()->toDateString(),
            'timezone' => 'UTC',
        ];
    }
}
