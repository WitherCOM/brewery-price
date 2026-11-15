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
            'profit' => $user->profit
        ]);
    }
}
