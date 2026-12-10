<?php

namespace App\Console\Commands;

use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Support\AccountLookup;
use App\Support\Worlds;
use Illuminate\Console\Command;

/**
 * Equipe do painel pelo terminal. Serve para criar o primeiro administrador (depois, o painel cuida disso).
 *
 *   php artisan ot:staff grant minhaconta --role=admin
 *   php artisan ot:staff grant fulano --role=gamemaster --world=auroria --world=belaria
 *   php artisan ot:staff revoke fulano
 *   php artisan ot:staff list
 */
class ManageStaff extends Command
{
    protected $signature = 'ot:staff
        {action : grant, revoke ou list}
        {account? : Número, nome ou e-mail da conta}
        {--role= : admin, community_manager, gamemaster ou support}
        {--world=* : Mundo(s) onde o cargo vale (vazio = todos)}';

    protected $description = 'Dá, tira ou lista os cargos da equipe no painel do site';

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'list' => $this->list(),
            'grant' => $this->grant(),
            'revoke' => $this->revoke(),
            default => $this->fail('Ação inválida: use grant, revoke ou list.'),
        };
    }

    private function list(): int
    {
        $members = StaffMember::with('account')->orderBy('role')->get();
        $this->table(['Conta', 'Cargo', 'Mundos'], $members->map(fn (StaffMember $m) => [
            $m->account?->name ?? "#{$m->account_id}", $m->role->label(), $m->worldsLabel(),
        ]));

        return self::SUCCESS;
    }

    private function grant(): int
    {
        $account = $this->account();
        $role = StaffRole::tryFrom((string) $this->option('role'));
        if (! $role) {
            $this->error('Informe --role: '.implode(', ', array_column(StaffRole::cases(), 'value')).'.');

            return self::FAILURE;
        }

        $worlds = array_values(array_unique(array_map('strtolower', (array) $this->option('world'))));
        foreach ($worlds as $slug) {
            if (! Worlds::find($slug)) {
                $this->error("Mundo desconhecido: {$slug}. Mundos: ".Worlds::all()->pluck('slug')->implode(', ').'.');

                return self::FAILURE;
            }
        }

        $member = StaffMember::updateOrCreate(['account_id' => $account->id], ['role' => $role, 'worlds' => $worlds ?: null]);
        StaffAuditLog::record('staff.grant', ['type' => 'account', 'id' => $account->id, 'label' => $account->name],
            data: ['role' => $role->value, 'worlds' => $member->worlds, 'via' => 'console']);
        $this->info("{$account->name} agora é {$role->label()} (mundos: {$member->worldsLabel()}).");

        return self::SUCCESS;
    }

    private function revoke(): int
    {
        $account = $this->account();
        $member = StaffMember::where('account_id', $account->id)->first();
        if (! $member) {
            $this->warn("{$account->name} não faz parte da equipe.");

            return self::SUCCESS;
        }

        $member->delete();
        StaffAuditLog::record('staff.revoke', ['type' => 'account', 'id' => $account->id, 'label' => $account->name],
            data: ['role' => $member->role->value, 'via' => 'console']);
        $this->info("{$account->name} saiu da equipe.");

        return self::SUCCESS;
    }

    private function account(): Account
    {
        $account = AccountLookup::find((string) $this->argument('account'));

        if (! $account) {
            $this->fail('Conta não encontrada. Informe o número, o nome ou o e-mail da conta.');
        }

        return $account;
    }
}
