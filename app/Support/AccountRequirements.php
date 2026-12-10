<?php

namespace App\Support;

use App\Models\AccountRequirement;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Pendências na conta: criar (com e-mail para o jogador), resolver pelo jogador, cancelar pela equipe e vencer.
 * Troca de nome vencida vira namelock no Canary (o servidor recusa o login do personagem até ele trocar).
 */
class AccountRequirements
{
    /**
     * @param  array{type: string, player_id?: int|null, message: string, due_days: int, source_ticket_id?: int|null}  $data
     */
    public static function create(Account $account, array $data, Account $staff): AccountRequirement
    {
        $playerName = $data['type'] === 'rename_character'
            ? DB::connection('canary')->table('players')->where('id', $data['player_id'])->value('name')
            : null;

        $requirement = AccountRequirement::create([
            'account_id' => $account->id,
            'type' => $data['type'],
            'player_id' => $playerName ? $data['player_id'] : null,
            'player_name' => $playerName,
            'message' => $data['message'],
            'due_at' => now()->addDays($data['due_days']),
            'source_ticket_id' => $data['source_ticket_id'] ?? null,
            'created_by' => $staff->id,
        ]);

        StaffAuditLog::record('requirement.create', ['type' => 'account', 'id' => $account->id, 'label' => $account->name], $data['message'], array_filter([
            'type' => $requirement->typeLabel(), 'character' => $playerName, 'due_at' => $requirement->due_at->format('d/m/Y H:i'),
            'ticket_id' => $requirement->source_ticket_id,
        ]), Worlds::default(), $staff);

        self::mail($account, 'Nova pendência na sua conta',
            "A equipe pediu uma ação na sua conta: {$requirement->typeLabel()}".($playerName ? " ({$playerName})" : '').".\n\n"
            ."{$requirement->message}\n\nPrazo: {$requirement->due_at->format('d/m/Y H:i')}. {$requirement->consequence()}\n\n"
            .route('account.requirements'));

        return $requirement;
    }

    public static function cancel(AccountRequirement $requirement, Account $staff): void
    {
        $requirement->update(['status' => 'cancelled', 'cancelled_by' => $staff->id, 'resolved_at' => now()]);
        self::removeNamelock($requirement);

        StaffAuditLog::record('requirement.cancel', ['type' => 'account', 'id' => $requirement->account_id, 'label' => $requirement->account?->name],
            null, ['type' => $requirement->typeLabel(), 'character' => $requirement->player_name], Worlds::default(), $staff);
    }

    public static function acknowledge(AccountRequirement $requirement): void
    {
        $requirement->update(['status' => 'done', 'resolved_at' => now(), 'resolution' => 'Lida e confirmada pelo jogador.']);
    }

    /** Troca o nome do personagem da pendência. Devolve a mensagem de erro, ou null se trocou. */
    public static function rename(AccountRequirement $requirement, string $newName): ?string
    {
        $db = DB::connection('canary');
        if ($db->table('players_online')->where('player_id', $requirement->player_id)->exists()) {
            return 'Saia do jogo com este personagem antes de trocar o nome.';
        }
        if ($db->table('character_auctions')->where('player_id', $requirement->player_id)->whereIn('status', [1, 2])->exists()) {
            return 'Este personagem está no Char Bazaar. Espere o leilão terminar para trocar o nome.';
        }
        if ($error = CharacterCreator::nameErrorPt($newName)) {
            return $error;
        }

        $oldName = (string) $db->table('players')->where('id', $requirement->player_id)->value('name');
        $db->table('players')->where('id', $requirement->player_id)->update(['name' => $newName]);
        self::removeNamelock($requirement);
        $requirement->update(['status' => 'done', 'resolved_at' => now(), 'resolution' => "Nome trocado: {$oldName} → {$newName}"]);

        return null;
    }

    /** Pendências de 2FA de contas que já ligaram a verificação em duas etapas. */
    public static function syncTwoFactor(?int $accountId = null): void
    {
        AccountRequirement::pending()->where('type', 'enable_two_factor')
            ->when($accountId, fn ($q) => $q->where('account_id', $accountId))
            ->get()
            ->filter(fn (AccountRequirement $r) => TwoFactor::method($r->account_id) !== null)
            ->each(fn (AccountRequirement $r) => $r->update(['status' => 'done', 'resolved_at' => now(), 'resolution' => 'Verificação em duas etapas ativada.']));
    }

    /** Aplica a consequência das pendências vencidas (uma vez só). Devolve quantas venceram agora. */
    public static function expire(): int
    {
        $expired = 0;
        AccountRequirement::overdue()->whereNull('expired_at')->orderBy('id')->each(function (AccountRequirement $requirement) use (&$expired) {
            if ($requirement->type === 'rename_character' && $requirement->player_id) {
                self::namelock($requirement);
            }
            $requirement->update(['expired_at' => now()]);
            $expired++;
        });

        return $expired;
    }

    /**
     * O Canary pede um personagem em `namelocked_by`: usa um personagem de quem criou a pendência
     * e, se essa conta não tiver nenhum, o próprio personagem bloqueado.
     */
    private static function namelock(AccountRequirement $requirement): void
    {
        $db = DB::connection('canary');
        if (! $db->table('players')->where('id', $requirement->player_id)->exists()) {
            return;
        }
        $by = $db->table('players')->where('account_id', $requirement->created_by)->min('id') ?? $requirement->player_id;

        $db->table('player_namelocks')->updateOrInsert(['player_id' => $requirement->player_id], [
            'reason' => mb_substr("Pendência #{$requirement->id}: nome não trocado no prazo", 0, 255),
            'namelocked_at' => time(), 'namelocked_by' => $by,
        ]);
    }

    /** Tira só o namelock que a própria pendência aplicou. */
    private static function removeNamelock(AccountRequirement $requirement): void
    {
        if ($requirement->type === 'rename_character' && $requirement->player_id && $requirement->expired_at) {
            DB::connection('canary')->table('player_namelocks')->where('player_id', $requirement->player_id)
                ->where('reason', 'like', "Pendência #{$requirement->id}:%")->delete();
        }
    }

    /** Sem derrubar a ação da equipe se o servidor de e-mail falhar. */
    private static function mail(Account $account, string $subject, string $text): void
    {
        if (! $account->email) {
            return;
        }
        $server = config('app.name');
        try {
            Mail::raw($text."\n\nEste é um aviso automático. Resolva pelo site, não por e-mail.", function ($m) use ($account, $server, $subject) {
                $m->to($account->email)->subject("{$server} - {$subject}");
            });
        } catch (Throwable $e) {
            Log::warning("Falha ao enviar e-mail de pendência para a conta #{$account->id}: {$e->getMessage()}");
        }
    }
}
