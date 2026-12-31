<?php

namespace App\Http\Middleware;

use App\Http\Controllers\StoredUsersController;
use Closure;
use Illuminate\Http\Request;

class EnsureUserHasPermission
{
    /**
     * Lets the request through when the user has one of the given permission nodes, as in
     * "permission:moderate:search,administrate:manage-group".
     */
    public function handle(Request $request, Closure $next, string ...$nodes)
    {
        $permissions = app(StoredUsersController::class)->getUserById($request->user()->id)->permissions;

        foreach ($nodes as $node) {
            if ($permissions[$node] ?? false) {
                return $next($request);
            }
        }

        return response([
            "success" => false,
            "status" => "ENOPERMS",
            "message" => "ENOPERMS"
        ], 403);
    }
}
