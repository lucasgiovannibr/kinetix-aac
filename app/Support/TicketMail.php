<?php

namespace App\Support;

use App\Models\Canary\Account;
use App\Models\Ticket;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * E-mails do suporte em texto simples (como o código da 2FA). Vão para o e-mail da conta ou, num pedido de
 * recuperação sem login, para o contato informado, com o link secreto do ticket.
 */
class TicketMail
{
    /** A equipe respondeu: avisa o jogador com o link do ticket e, se for o caso, o prazo do fechamento automático. */
    public static function replied(Ticket $ticket): void
    {
        $closing = $ticket->autoClosesAt();
        $text = "A equipe respondeu o seu ticket #{$ticket->id} ({$ticket->subject}).\n\n"
            .($ticket->isClosed()
                ? "O ticket foi fechado. Conte para nós como foi o atendimento: a avaliação fica no fim da conversa.\n\n"
                : 'Leia a resposta e continue a conversa pelo site'.($closing ? ". Sem resposta sua, o ticket fecha sozinho em {$closing->locale('pt_BR')->diffForHumans(syntax: true)}" : '').".\n\n")
            .$ticket->playerUrl();

        self::send($ticket, "Resposta no ticket #{$ticket->id}", $text);
    }

    /** O ticket fechou sozinho por falta de resposta do jogador. */
    public static function autoClosed(Ticket $ticket, int $days): void
    {
        self::send($ticket, "Ticket #{$ticket->id} fechado",
            "O seu ticket #{$ticket->id} ({$ticket->subject}) foi fechado porque ficou {$days} dias sem resposta depois do retorno da equipe.\n\n"
            ."Se ainda precisar de ajuda, abra um novo ticket.\n\n".$ticket->playerUrl());
    }

    /** Pedido de recuperação aberto: o visitante recebe o link para acompanhar. */
    public static function recoveryOpened(Ticket $ticket): void
    {
        self::send($ticket, "Pedido de recuperação #{$ticket->id}",
            "Recebemos o seu pedido de recuperação de conta (#{$ticket->id}). A equipe vai conferir as informações e responder por este link:\n\n"
            .$ticket->playerUrl()."\n\nNão compartilhe este link: quem tiver o link vê e responde o pedido.");
    }

    /**
     * Aviso ao e-mail atual da conta de que alguém pediu para recuperá-la (sem dizer o contato informado).
     * Se o dono não pediu, ele fica sabendo e pode proteger a conta.
     */
    public static function recoveryAlert(Ticket $ticket, string $ownerEmail): void
    {
        if (strcasecmp($ownerEmail, (string) $ticket->guest_email) === 0) {
            return;
        }

        self::deliver($ticket, $ownerEmail, 'Pedido de recuperação da sua conta',
            "Alguém abriu um pedido para recuperar o acesso à sua conta (#{$ticket->id}). A equipe só libera o acesso depois de conferir provas de propriedade.\n\n"
            ."Se foi você, aguarde a resposta no e-mail informado no pedido. Se não foi, troque a sua senha, ative a verificação em duas etapas e gere uma Recovery Key:\n\n"
            .route('account.manage'));
    }

    /** Envia para o contato do ticket (e-mail da conta ou do visitante). */
    private static function send(Ticket $ticket, string $subject, string $text): void
    {
        $email = $ticket->guest_email ?? Account::whereKey($ticket->account_id)->value('email');
        if ($email) {
            self::deliver($ticket, $email, $subject, $text);
        }
    }

    /** Sem derrubar a ação da equipe se o servidor de e-mail falhar (o ticket já está salvo no site). */
    private static function deliver(Ticket $ticket, string $email, string $subject, string $text): void
    {
        $server = config('app.name');
        try {
            Mail::raw($text."\n\nEste é um aviso automático. Responda pelo site, não por e-mail.", function ($m) use ($email, $server, $subject) {
                $m->to($email)->subject("{$server} - {$subject}");
            });
        } catch (Throwable $e) {
            Log::warning("Falha ao enviar e-mail do ticket #{$ticket->id}: {$e->getMessage()}");
        }
    }
}
