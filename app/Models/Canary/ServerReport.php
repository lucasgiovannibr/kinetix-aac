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

    public const TYPE_HIRELING = 3;

    public const TYPE_TEXT = 4;

    /** Como cada tipo de denúncia aparece para a equipe. */
    public const TYPES = [
        self::TYPE_NAME => 'Nome de personagem',
        self::TYPE_STATEMENT => 'Fala no chat',
        self::TYPE_BOT => 'Bot ou programa não autorizado',
        self::TYPE_HIRELING => 'Nome de hireling',
        self::TYPE_TEXT => 'Texto escrito (carta, livro ou placa)',
    ];

    /** REPORT_REASON_* do Canary: o motivo que o jogador escolheu na janela de denúncia. */
    public const REASONS = [
        0 => 'Nome impróprio',
        1 => 'Nome mal formatado',
        2 => 'Nome com propaganda',
        3 => 'Nome inadequado',
        4 => 'Nome que viola as regras',
        5 => 'Fala ofensiva',
        6 => 'Spam',
        7 => 'Propaganda na fala',
        8 => 'Fala inadequada em canal público',
        9 => 'Idioma não permitido no canal',
        10 => 'Divulgação de dados pessoais',
        11 => 'Outra violação das regras',
        12 => 'Abuso de bug',
        13 => 'Programa não autorizado',
        14 => 'Fingir influência na equipe',
        15 => 'Assédio a donos de casa',
        16 => 'Informação falsa à equipe',
        17 => 'Compartilhar ou trocar conta',
        18 => 'Roubo de conta ou de dados',
        19 => 'Ataque ao serviço',
        20 => 'Violação do contrato de serviço',
    ];

    /** bug_category do cliente (BUG_CATEGORY_* do Canary). */
    public const BUG_MAP = 0;

    public const BUG_TYPO = 1;

    public const BUG_TECHNICAL = 2;

    public const BUG_TYPES = [
        self::BUG_MAP => 'Erro no mapa',
        self::BUG_TYPO => 'Erro de texto (digitação)',
        self::BUG_TECHNICAL => 'Problema técnico',
        3 => 'Outro',
    ];

    protected function casts(): array
    {
        return ['report_type' => 'integer', 'reason' => 'integer', 'bug_category' => 'integer', 'created_at' => 'integer'];
    }
}
