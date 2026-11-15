<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'brewfather_user_id' => ['required', 'string', 'max:255'],
            'brewfather_api_key' => [$user->brewfather_api_key ? 'nullable' : 'required', 'string', 'max:255'],
        ]);

        $user->update([
            'brewfather_user_id' => $data['brewfather_user_id'],
            'brewfather_api_key' => $data['brewfather_api_key'] ?? $user->brewfather_api_key,
        ]);

        return redirect()->route('dashboard')->with('success', 'Brewfather credentials saved.');
    }

    public function updateProfit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'profit' => ['required', 'numeric', 'min:0'],
        ]);

        $request->user()->update(['profit' => $data['profit']]);

        return redirect()->route('dashboard')->with('success', 'Profit saved.');
    }
}
