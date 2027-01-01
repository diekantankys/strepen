<?php

namespace App\Http\Controllers\Api;

use App\Helpers\Leaderboards;
use App\Models\Setting;
use Illuminate\Http\Request;

class ApiLeaderboardsController extends ApiController
{
    // Api leaderboards index route
    public function index(Request $request)
    {
        if (Setting::get('leaderboards_enabled') != 'true' && ! $request->user()->manager) {
            return response(['errors' => [
                'leaderboards' => 'The leaderboards are disabled',
            ]], 403);
        }

        // Minors don't see the gambling boards
        return Leaderboards::toApiArray(Leaderboards::get($request->input('range'), $this->getLimit($request, 10)),
            ! $request->user()->minor);
    }
}
