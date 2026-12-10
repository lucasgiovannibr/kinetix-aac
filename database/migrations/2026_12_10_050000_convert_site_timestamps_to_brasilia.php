<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabelas do site cujas datas o Laravel gravava em UTC. As do Canary ficam de fora: o servidor do jogo
     * grava no fuso do MySQL. failed_jobs também (failed_at vem do NOW() do MySQL).
     */
    private const TABLES = [
        'account_badge_hidden', 'account_connections', 'account_deletions', 'account_profiles', 'account_recovery_keys',
        'account_temp_passwords', 'account_two_factor', 'account_web_logins', 'bazaar_watches', 'changelogs',
        'character_deletions', 'character_options', 'game_code_redemptions', 'game_codes', 'guild_applications',
        'guild_events', 'guild_member_joins', 'guild_profiles', 'news', 'password_reset_tokens', 'poll_options',
        'poll_votes', 'polls', 'shop_orders', 'shop_subscriptions', 'staff_audit_logs', 'staff_members',
        'ticket_attachments', 'ticket_messages', 'tickets', 'twitch_partner_applications',
    ];

    /**
     * O site passou de UTC para o horário de Brasília (UTC-3, sem horário de verão): as datas já gravadas
     * voltam 3 horas para continuarem marcando o mesmo instante.
     */
    public function up(): void
    {
        $this->shift('DATE_SUB');
    }

    public function down(): void
    {
        $this->shift('DATE_ADD');
    }

    private function shift(string $function): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $columns = collect(Schema::getColumns($table))
                ->filter(fn (array $column) => in_array(strtolower($column['type_name']), ['datetime', 'timestamp'], true))
                ->pluck('name');

            foreach ($columns as $column) {
                DB::table($table)->whereNotNull($column)->update([$column => DB::raw("{$function}(`{$column}`, INTERVAL 3 HOUR)")]);
            }
        }
    }
};
