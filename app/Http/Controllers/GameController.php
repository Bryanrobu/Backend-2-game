<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\User;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function index(Request $request)
    {
        $games = $request->user()
            ->games()
            ->with(['players', 'winner'])
            ->latest()
            ->get();

        return view('games.index', compact('games'));
    }

    public function store(Request $request)
    {
        $game = Game::create();

        $game->players()->attach($request->user()->id, ['player_color' => 1]);

        return redirect()->route('games.show', $game)
            ->with('status', 'Game created, invite an opponent.');
    }

    public function show(Request $request, Game $game)
    {
        abort_unless($game->hasPlayer($request->user()->id), 403);

        $board = $game->board();
        $myColor = $game->colorFor($request->user()->id);
        $turnColor = $game->turnColor();

        $availableUsers = collect();
        if ($game->players->count() < 2) {
            $availableUsers = User::where('id', '!=', $request->user()->id)->get();
        }

        return view('games.show', compact('game', 'board', 'myColor', 'turnColor', 'availableUsers'));
    }
}
