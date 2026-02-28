<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserPreferenceController extends Controller
{
    /**
     * GET /api/preferences
     * Returns the authenticated user's preferences.
     */
    public function show(Request $request): JsonResponse
    {
        $preferences = $request->user()->preference ?? new UserPreference();

        return response()->json(['data' => $preferences]);
    }

    /**
     * PUT /api/preferences
     * Creates or updates the authenticated user's preferences.
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'preferred_sources'    => 'nullable|array',
            'preferred_sources.*'  => 'string|in:newsapi,guardian,nytimes',
            'preferred_categories' => 'nullable|array',
            'preferred_categories.*' => 'string|max:100',
            'preferred_authors'    => 'nullable|array',
            'preferred_authors.*'  => 'string|max:255',
        ]);

        $preferences = UserPreference::updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return response()->json([
            'message' => 'Preferences updated successfully.',
            'data'    => $preferences,
        ]);
    }

    /**
     * DELETE /api/preferences
     * Resets the authenticated user's preferences.
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->user()->preference?->delete();

        return response()->json(['message' => 'Preferences reset successfully.']);
    }
}
