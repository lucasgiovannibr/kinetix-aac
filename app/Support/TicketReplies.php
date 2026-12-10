<?php

namespace App\Support;

/**
 * Respostas prontas da fila de tickets. {jogador} vira o nome da conta e {ticket} o número do ticket.
 * A equipe escolhe uma no painel, o texto entra na caixa de resposta e pode ser editado antes de enviar.
 */
class TicketReplies
{
    /** @var array<string, string> rótulo => texto */
    public const ALL = [
        'Saudação' => "Olá, {jogador}!\n\nObrigado por entrar em contato.",
        'Precisamos de mais detalhes' => "Olá, {jogador}!\n\nPara analisarmos o seu caso, precisamos de mais detalhes: o nome do personagem, o dia e a hora aproximados do ocorrido e, se possível, uma captura de tela.\n\nAssim que você responder, damos continuidade.",
        'Denúncia recebida' => "Olá, {jogador}!\n\nRecebemos a sua denúncia e ela foi encaminhada para análise. Por questão de privacidade, não informamos as punições aplicadas a outros jogadores.\n\nObrigado por ajudar a manter o jogo justo.",
        'Bug confirmado' => "Olá, {jogador}!\n\nConfirmamos o problema relatado e ele já foi encaminhado para correção. Avisaremos pelo changelog quando for resolvido.\n\nObrigado pelo relato!",
        'Doação: verificando' => "Olá, {jogador}!\n\nEstamos verificando o seu pagamento com a operadora. Esse processo pode levar até 48 horas úteis. Assim que tivermos retorno, respondemos aqui no ticket {ticket}.",
        'Doação: entregue' => "Olá, {jogador}!\n\nO seu pedido foi conferido e as Coins já estão na sua conta. Se não aparecerem no jogo, faça logout e login novamente.",
        'Resolvido' => "Olá, {jogador}!\n\nO seu caso foi resolvido. Se precisar de mais alguma coisa, é só abrir um novo ticket.\n\nBom jogo!",
    ];

    /**
     * Respostas com os dados do ticket já preenchidos.
     *
     * @return array<string, string>
     */
    public static function for(string $playerName, int $ticketId): array
    {
        return array_map(fn (string $text) => strtr($text, ['{jogador}' => $playerName, '{ticket}' => '#'.$ticketId]), self::ALL);
    }
}
