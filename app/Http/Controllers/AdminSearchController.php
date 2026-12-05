<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AdminSearchEntries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The header search's page list, as JSON. The header requests it with a
 * version key that changes whenever the result could (another user, role or
 * permission list, or a route change), so the browser can keep it for a day.
 */
class AdminSearchController extends Controller
{
    public function __invoke(Request $request, AdminSearchEntries $entries): JsonResponse
    {
        return response()
            ->json($entries->forUser($request->user()))
            ->header('Cache-Control', 'private, max-age=86400');
    }

    public static function urlFor(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        $access = $user->is_super_admin || $user->isPlatformAdmin()
            ? 'all'
            : implode(',', $user->permissionNames());

        $version = substr(sha1(implode('|', [
            $user->id,
            $user->role_id,
            $access,
            @filemtime(base_path('routes/web.php')),
        ])), 0, 12);

        return route('admin.search-entries', ['v' => $version]);
    }
}
