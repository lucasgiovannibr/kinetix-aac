<?php

namespace App\Http\Requests;

use App\Policies\GuildPolicy;
use App\Support\Guilds;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Rank extra da guilda: nome e nível (vice ou membro). Nome repetido e limite de ranks são checados no controller. */
class StoreGuildRankRequest extends FormRequest
{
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
            'rank_name' => ['required', 'string', 'max:'.Guilds::RANK_NAME_MAX, 'regex:/^[A-Za-z0-9 -]+$/'],
            'rank_level' => ['required', 'integer', Rule::in([GuildPolicy::VICE, GuildPolicy::MEMBER])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['rank_name.regex' => 'Use só letras sem acento, números, espaços e hífen no nome do rank.'];
    }
}
