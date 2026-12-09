<?php

namespace App\Models;

use App\Models\Canary\PlayerOnline;
use App\Support\Guilds;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CharacterDeletion extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['delete_at' => 'datetime'];
    }

    /** Exclui de fato os personagens cujo prazo venceu (pula quem está online ou lidera guilda; tenta de novo depois). */
    public static function processDue(): int
    {
        $done = 0;
        foreach (static::where('delete_at', '<=', now())->get() as $row) {
            if (PlayerOnline::where('player_id', $row->player_id)->exists() || Guilds::ledBy([$row->player_id])) {
                continue;
            }
            DB::connection('canary')->table('players')->where('id', $row->player_id)->where('deletion', 0)->update(['deletion' => time()]);
            CharacterOption::where('player_id', $row->player_id)->delete();
            $row->delete();
            $done++;
        }

        return $done;
    }
}
