<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $user = auth()->user();

        return Inertia::render('Dashboard', [
            'brewfather' => [
                'userId' => $user->brewfather_user_id,
                'apiKeyPreview' => $user->brewfather_api_key
                    ? '••••'.Str::substr($user->brewfather_api_key, -4)
                    : null,
            ],
            'batchCount' => Batch::count(),
            'recentBatches' => Batch::latest()
                ->limit(5)
                ->get(['id', 'name', 'created_at'])
                ->map(fn (Batch $batch) => [
                    'id' => $batch->id,
                    'name' => $batch->name,
                    'createdAt' => $batch->created_at->toDateString(),
                ]),
        ]);
    }
}
