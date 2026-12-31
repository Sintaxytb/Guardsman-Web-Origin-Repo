<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Imskyyc\RbxcloudPhp\GameService;

class EnsureGameAPIHasAuthorization
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $placeId = (string) $request->header("Roblox-Id");
        $group = $placeId === "" ? null : $this->findGroup($placeId);

        if ($group == null) {
            return $this->refuse();
        }

        $placeDetails = GameService::getPlaceDetails($placeId, (string) config("guardsman.roblox_cookie"));

        // ROBLOX answers with an error object when the cookie is missing or expired
        if (!is_array($placeDetails) || !isset($placeDetails[0]->builderId)) {
            Log::warning("ROBLOX did not return the details of place $placeId. Check ROBLOX_USER_COOKIE.");

            return $this->refuse();
        }

        // verify owner of place id
        if ($placeDetails[0]->builderId != $group->group_id) {
            return $this->refuse();
        }

        $request->headers->set("X-GUARDSMAN-GAME-NAME", $placeDetails[0]->name);
        $request->headers->set("X-GUARDSMAN-PLACE-ID", $placeDetails[0]->placeId);

        return $next($request);
    }

    /** Finds the group whose whitelist contains the place, whether listed as an id or as {"place_id": id}. */
    private function findGroup(string $placeId)
    {
        foreach (DB::select("SELECT * FROM `groups`") as $group) {
            foreach (json_decode($group->games, true) ?? [] as $game) {
                if ((string) (is_array($game) ? $game["place_id"] ?? "" : $game) === $placeId) {
                    return $group;
                }
            }
        }

        return null;
    }

    private function refuse()
    {
        return response([
            "success" => false,
            "message" => "ENOAUTH"
        ], 401);
    }
}
