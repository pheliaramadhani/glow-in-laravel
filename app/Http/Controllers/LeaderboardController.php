<?php

namespace App\Http\Controllers;

use App\Services\LeaderboardService;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function index(Request $request)
    {
        $limit = (int) $request->get('limit', 50);

        return response()->json(LeaderboardService::ranked($limit));
    }

    public function page()
    {
        $all = LeaderboardService::ranked(PHP_INT_MAX);

        $myRank = '-';
        $myPoints = 0;
        foreach ($all as $idx => $row) {
            if ($row->id === auth()->id()) {
                $myRank = $idx + 1;
                $myPoints = $row->points;
                break;
            }
        }

        $leaders = $all->take(20)->values();

        return view('leaderboard.index', compact('leaders', 'myRank', 'myPoints'));
    }
}
