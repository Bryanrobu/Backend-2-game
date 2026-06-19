<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\Request;

class MoveController extends Controller
{
    public function store(Request $request, Game $game)
    {
        $request->validate([
            'column' => 'required|integer|min:0|max:' . (Game::COLUMNS - 1),
        ]);

        $userId = $request->user()->id;

        $myColor = $game->colorFor($userId);

        if ($myColor !== $game->turnColor()) {
            return back()->with('error', 'It is not your turn.');
        }

        $column = $request->input('column');
        $row = $game->moves()->where('column', $column)->count();

        if ($row >= Game::ROWS) {
            return back()->with('error', 'That column is full.');
        }

        $game->moves()->create([
            'user_id' => $userId,
            'row' => $row,
            'column' => $column,
        ]);

        $board = $game->fresh()->board();

        if ($this->hasFourInARow($board, $myColor)) {
            $game->update(['is_finished' => true, 'winner_id' => $userId]);
        }

        return redirect()->route('games.show', $game);
    }
    private function hasFourInARow(array $board, int $color)
    {
        for ($row = 0; $row < Game::ROWS; $row++) {
            for ($col = 0; $col < Game::COLUMNS; $col++) {
                if ($board[$row][$col] !== $color) {
                    continue;
                }

                if ($col + 3 < Game::COLUMNS
                    && $board[$row][$col + 1] === $color
                    && $board[$row][$col + 2] === $color
                    && $board[$row][$col + 3] === $color) {
                    return true;
                }

                if ($row + 3 < Game::ROWS
                    && $board[$row + 1][$col] === $color
                    && $board[$row + 2][$col] === $color
                    && $board[$row + 3][$col] === $color) {
                    return true;
                }

                if ($row + 3 < Game::ROWS && $col + 3 < Game::COLUMNS
                    && $board[$row + 1][$col + 1] === $color
                    && $board[$row + 2][$col + 2] === $color
                    && $board[$row + 3][$col + 3] === $color) {
                    return true;
                }

                if ($row + 3 < Game::ROWS && $col - 3 >= 0
                    && $board[$row + 1][$col - 1] === $color
                    && $board[$row + 2][$col - 2] === $color
                    && $board[$row + 3][$col - 3] === $color) {
                    return true;
                }
            }
        }

        return false;
    }
}
