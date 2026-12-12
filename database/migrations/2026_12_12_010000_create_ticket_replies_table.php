<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Mensagens prontas do suporte, editáveis no painel. Começa com as que antes ficavam fixas no código. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_replies', function (Blueprint $t) {
            $t->id();
            $t->string('title', 60)->unique();
            $t->text('body');
            $t->string('category', 20)->nullable()->index();
            $t->unsignedInteger('uses')->default(0);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });

        $now = now();
        DB::table('ticket_replies')->insert(array_map(fn (array $reply) => [
            'title' => $reply[0], 'category' => $reply[1], 'body' => $reply[2], 'created_at' => $now, 'updated_at' => $now,
        ], [
            ['Saudação', null, "Olá, {jogador}!\n\nObrigado por entrar em contato."],
            ['Precisamos de mais detalhes', null, "Olá, {jogador}!\n\nPara analisarmos o seu caso, precisamos de mais detalhes: o nome do personagem, o dia e a hora aproximados do ocorrido e, se possível, uma captura de tela.\n\nAssim que você responder, damos continuidade."],
            ['Denúncia recebida', 'report', "Olá, {jogador}!\n\nRecebemos a sua denúncia e ela foi encaminhada para análise. Por questão de privacidade, não informamos as punições aplicadas a outros jogadores.\n\nObrigado por ajudar a manter o jogo justo."],
            ['Bug confirmado', 'bug', "Olá, {jogador}!\n\nConfirmamos o problema relatado e ele já foi encaminhado para correção. Avisaremos pelo changelog quando for resolvido.\n\nObrigado pelo relato!"],
            ['Doação: verificando', 'payment', "Olá, {jogador}!\n\nEstamos verificando o seu pagamento com a operadora. Esse processo pode levar até 48 horas úteis. Assim que tivermos retorno, respondemos aqui no ticket {ticket}."],
            ['Doação: entregue', 'payment', "Olá, {jogador}!\n\nO seu pedido foi conferido e as Coins já estão na sua conta. Se não aparecerem no jogo, faça logout e login novamente."],
            ['Resolvido', null, "Olá, {jogador}!\n\nO seu caso foi resolvido. Se precisar de mais alguma coisa, é só abrir um novo ticket.\n\nBom jogo!"],
        ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_replies');
    }
};
