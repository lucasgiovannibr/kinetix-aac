<?php

namespace App\Support;

use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\Ticket;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pedido de recuperação de conta feito por quem perdeu o acesso (sem login). Vira um ticket da categoria Conta,
 * com o contato por e-mail e um link secreto; a equipe confere as provas antes de mexer no acesso.
 */
class RecoveryClaim
{
    /**
     * Abre o pedido. Não revela se a conta existe: sem conta encontrada, o ticket fica com account_id 0.
     *
     * @param  array{account: string, characters: string, created?: ?string, order_id?: ?int, contact_email: string, body: string}  $data
     * @param  array<int, UploadedFile>  $files
     */
    public static function open(array $data, array $files): Ticket
    {
        $account = Account::where('name', $data['account'])->orWhere('email', $data['account'])->first();

        $ticket = DB::transaction(function () use ($data, $files, $account) {
            $ticket = Ticket::create([
                'account_id' => $account?->id ?? 0,
                'category' => 'account',
                'priority' => Ticket::defaultPriority('account'),
                'subject' => 'Recuperação de conta: '.Str::limit($data['account'], 40, ''),
                'status' => 'open',
                'last_reply_at' => now(),
                'guest_email' => $data['contact_email'],
                'access_token' => Str::random(48),
                'details' => array_filter([
                    'claimed_account' => $data['account'],
                    'claimed_characters' => $data['characters'],
                    'claimed_created' => $data['created'] ?? null,
                    'claimed_order' => isset($data['order_id']) ? '#'.$data['order_id'] : null,
                ]),
            ]);
            $ticket->messages()->create(['from_staff' => false, 'author' => 'Visitante', 'body' => $data['body']])->storeAttachments($files);

            return $ticket;
        });

        TicketMail::recoveryOpened($ticket);
        if ($account?->email) {
            TicketMail::recoveryAlert($ticket, $account->email);
        }

        return $ticket;
    }

    /**
     * Confere as provas do pedido com a conta (para a equipe).
     *
     * @return array{passed: int, checks: list<array{label: string, ok: ?bool, note: ?string}>}
     */
    public static function check(Ticket $ticket): array
    {
        $details = (array) $ticket->details;
        $account = $ticket->account_id ? Account::find($ticket->account_id) : null;

        $names = collect(preg_split('/[,;\n]+/', (string) ($details['claimed_characters'] ?? '')))->map(fn ($n) => trim($n))->filter()->unique()->values();
        $matched = $account
            ? DB::connection('canary')->table('players')->where('account_id', $account->id)->whereIn('name', $names)->pluck('name')
            : collect();

        $created = $details['claimed_created'] ?? null;
        $createdOk = null;
        if ($created) {
            $createdOk = $account && $account->creation > 0
                && abs(Carbon::parse($created.'-01')->diffInMonths(Carbon::createFromTimestamp((int) $account->creation)->startOfMonth())) <= 1;
        }

        $orderId = isset($details['claimed_order']) ? (int) ltrim($details['claimed_order'], '#') : null;
        $orderOk = $orderId ? ($account !== null && ShopOrder::whereKey($orderId)->where('account_id', $account->id)->exists()) : null;

        $sameEmail = $account?->email && strcasecmp($account->email, (string) $ticket->guest_email) === 0;

        $checks = [
            ['label' => 'Conta', 'ok' => $account !== null, 'note' => $account ? "Encontrada: {$account->name}" : 'Nenhuma conta com esse nome ou e-mail.'],
            ['label' => 'Personagens', 'ok' => $names->isNotEmpty() && $matched->count() === $names->count(),
                'note' => "{$matched->count()} de {$names->count()} conferem".($matched->isNotEmpty() ? ': '.$matched->implode(', ') : '').'.'],
            ['label' => 'Mês de criação', 'ok' => $createdOk, 'note' => $created && $account?->creation ? 'Conta criada em '.Carbon::createFromTimestamp((int) $account->creation)->format('m/Y').'.' : null],
            ['label' => 'Pedido da loja', 'ok' => $orderOk, 'note' => null],
            ['label' => 'E-mail de contato', 'ok' => $sameEmail ? true : null,
                'note' => $sameEmail ? 'É o e-mail atual da conta: o jogador pode usar "Perdeu a conta?".' : 'Diferente do e-mail atual da conta.'],
        ];

        return ['passed' => count(array_filter($checks, fn ($c) => $c['ok'] === true)), 'checks' => $checks];
    }
}
