<?php

namespace App\Http\Requests;

use App\Support\Guilds;
use Illuminate\Foundation\Http\FormRequest;

/** Rank e título de um membro da guilda. A permissão sobre o membro é checada no controller (GuildPolicy). */
class UpdateGuildMemberRequest extends FormRequest
{
    /** Erros num bag próprio: a tela tem um formulário por membro com os mesmos nomes de campo. */
    protected $errorBag = 'member';

    /** Sem old(): cada linha da tela volta a mostrar o rank e o título salvos daquele membro. */
    protected $dontFlash = ['rank', 'nick'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rank' => ['nullable', 'integer'],
            'nick' => ['nullable', 'string', 'max:'.Guilds::NICK_MAX, 'regex:/^[A-Za-z0-9 ]*$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['nick.regex' => 'Use só letras sem acento, números e espaços no título.'];
    }
}
