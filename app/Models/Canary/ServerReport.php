<?php

namespace App\Models\Canary;

/**
 * Denúncia (Ctrl+R) ou relatório de bug feito dentro do jogo. O servidor grava; o site vira ticket
 * (App\Support\ServerReports) e marca `ticket_id`.
 */
class ServerReport extends CanaryModel
{
    protected $table = 'server_reports';

    /** report_type do cliente (REPORT_TYPE_* do Canary). */
    public const TYPE_NAME = 0;

    public const TYPE_STATEMENT = 1;

    public const TYPE_BOT = 2;

    /** bug_category do cliente (BUG_CATEGORY_* do Canary). */
    public const BUG_MAP = 0;

    public const BUG_TYPO = 1;

    public const BUG_TECHNICAL = 2;

    protected function casts(): array
    {
        return ['report_type' => 'integer', 'reason' => 'integer', 'bug_category' => 'integer', 'created_at' => 'integer'];
    }
}
