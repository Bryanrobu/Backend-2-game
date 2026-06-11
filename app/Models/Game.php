<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    const ROWS = 6;
    const COLUMNS = 7;

    protected $fillable = ['is_finished', 'winner_id'];

    protected $casts = [
        'is_finished' => 'boolean',
    ];

    public function moves()
    {
        return $this->hasMany(Move::class);
    }

    public function players()
    {
        return $this->belongsToMany(User::class, 'users_games')
            ->withPivot('player_color');
    }

    public function winner()
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function invitations()
    {
        return $this->hasMany(Invitation::class);
    }

    public function colorFor($userId)
    {
        $player = $this->players->firstWhere('id', $userId);

        return $player ? (int) $player->pivot->player_color : null;
    }

    public function hasPlayer($userId)
    {
        return $this->players->contains('id', $userId);
    }

    public function turnColor()
    {
        if ($this->is_finished || $this->players->count() < 2) {
            return null;
        }

        return $this->moves()->count() % 2 === 0 ? 1 : 2;
    }

    public function board()
    {
        // Start with an empty board.
        $board = array_fill(0, self::ROWS, array_fill(0, self::COLUMNS, 0));

        // Fill in each move with the color of the player who made it.
        foreach ($this->moves as $move) {
            $board[$move->row][$move->column] = $this->colorFor($move->user_id);
        }

        return $board;
    }
}
