<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffPermission;
use App\Models\Poll;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Criar ou editar uma enquete pelo painel da equipe. As opções vêm de um campo de texto, uma por linha. */
class SavePollRequest extends FormRequest
{
    public const MAX_OPTIONS = 10;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can(StaffPermission::PollsManage->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Poll|null $poll */
        $poll = $this->route('poll');
        $optionsLocked = $poll !== null && $poll->votes()->exists();

        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            // Depois do primeiro voto as opções ficam travadas (mudar o texto mudaria o voto de quem já votou).
            'options' => $optionsLocked ? ['prohibited'] : ['required', 'string', $this->validOptions(...)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['required', 'date', $this->filled('starts_at') ? 'after:starts_at' : 'after:now'],
            'min_level' => ['nullable', 'integer', 'min:0', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ends_at.after' => 'O fim precisa ser depois do início.',
            'options.prohibited' => 'A enquete já tem votos: as opções não podem mais mudar.',
        ];
    }

    /** @return list<string> */
    public function optionList(): array
    {
        $lines = preg_split('/\R/', (string) $this->input('options'));

        return array_values(array_filter(array_map('trim', $lines), fn (string $line) => $line !== ''));
    }

    /**
     * Valores prontos para gravar (sem as opções): início vazio = agora.
     *
     * @return array<string, mixed>
     */
    public function pollData(): array
    {
        return [
            'title' => $this->input('title'),
            'description' => $this->input('description') ?: null,
            'starts_at' => $this->date('starts_at') ?? now(),
            'ends_at' => $this->date('ends_at'),
            'min_level' => (int) $this->input('min_level'),
        ];
    }

    private function validOptions(string $attribute, mixed $value, Closure $fail): void
    {
        $options = $this->optionList();

        if (count($options) < 2) {
            $fail('Escreva pelo menos 2 opções, uma por linha.');
        } elseif (count($options) > self::MAX_OPTIONS) {
            $fail('Use no máximo '.self::MAX_OPTIONS.' opções.');
        } elseif (collect($options)->contains(fn (string $option) => mb_strlen($option) > 160)) {
            $fail('Cada opção pode ter no máximo 160 caracteres.');
        } elseif (count(array_unique(array_map('mb_strtolower', $options))) !== count($options)) {
            $fail('Há opções repetidas.');
        }
    }
}
