<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffPermission;
use App\Models\Poll;
use App\Support\PollOptionImage;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/** Criar ou editar uma enquete pelo painel da equipe. As opções vêm como lista (options[n][text|description|image]), na ordem da tela. */
class SavePollRequest extends FormRequest
{
    public const MAX_OPTIONS = 10;

    /** Recompensa máxima por voto, em coins (não transferíveis). */
    public const MAX_REWARD = 1000;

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
            'options' => $optionsLocked ? ['prohibited'] : ['required', 'array', $this->validOptions(...)],
            'options.*' => ['array'],
            'options.*.text' => ['nullable', 'string'],
            'options.*.description' => ['nullable', 'string', 'max:300'],
            'options.*.image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:'.PollOptionImage::MAX_KB],
            'options.*.image_from' => ['nullable', 'integer'],
            'options.*.remove_image' => ['nullable', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['required', 'date', $this->filled('starts_at') ? 'after:starts_at' : 'after:now'],
            'min_level' => ['nullable', 'integer', 'min:0', 'max:5000'],
            // Mudar o tipo depois do primeiro voto mudaria o sentido dos votos já dados.
            'type' => $optionsLocked ? ['prohibited'] : ['required', Rule::in(array_keys(Poll::TYPES))],
            'max_choices' => ['nullable', 'integer', 'min:2', 'max:'.self::MAX_OPTIONS],
            'results_visibility' => ['required', Rule::in(array_keys(Poll::RESULTS))],
            'allow_vote_change' => ['boolean'],
            'vip_only' => ['boolean'],
            'min_account_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'correct_option' => [$this->input('type') === 'quiz' && ! $optionsLocked ? 'required' : 'nullable', 'string', 'max:40'],
            'featured' => ['boolean'],
            'reward_coins' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_REWARD],
            'reward_correct_only' => ['boolean'],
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
            'type.prohibited' => 'A enquete já tem votos: o tipo de votação não pode mais mudar.',
            'correct_option.required' => 'Marque qual opção é a resposta certa do quiz.',
        ];
    }

    /**
     * Opções preenchidas, na ordem da tela (linhas sem texto são ignoradas).
     *
     * @return list<array{text: string, description: ?string, image: ?UploadedFile, image_from: ?int, remove_image: bool, correct: bool}>
     */
    public function optionList(): array
    {
        $rows = [];
        foreach ((array) $this->input('options', []) as $key => $row) {
            $row = (array) $row;
            $text = trim((string) ($row['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $image = $this->file("options.{$key}.image");
            $rows[] = [
                'text' => $text,
                'description' => trim((string) ($row['description'] ?? '')) ?: null,
                'image' => $image instanceof UploadedFile ? $image : null,
                'image_from' => is_numeric($row['image_from'] ?? null) ? (int) $row['image_from'] : null,
                'remove_image' => filter_var($row['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'correct' => $this->input('type') === 'quiz' && (string) $key === (string) $this->input('correct_option'),
            ];
        }

        return $rows;
    }

    /** @return list<string> */
    public function optionTexts(): array
    {
        return array_column($this->optionList(), 'text');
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
            'results_visibility' => $this->input('results_visibility'),
            'allow_vote_change' => $this->boolean('allow_vote_change'),
            'vip_only' => $this->boolean('vip_only'),
            'min_account_days' => (int) $this->input('min_account_days'),
            'explanation' => $this->input('explanation') ?: null,
            'featured' => $this->boolean('featured'),
            'reward_coins' => (int) $this->input('reward_coins'),
            'reward_correct_only' => $this->boolean('reward_correct_only'),
        ] + ($this->has('type') ? [
            'type' => $this->input('type'),
            'max_choices' => $this->input('type') === 'multiple' && $this->filled('max_choices') ? (int) $this->input('max_choices') : null,
        ] : []);
    }

    private function validOptions(string $attribute, mixed $value, Closure $fail): void
    {
        $options = $this->optionTexts();
        $orphans = collect((array) $this->input('options', []))->keys()->contains(fn ($key) => trim((string) $this->input("options.{$key}.text")) === ''
            && ($this->file("options.{$key}.image") || trim((string) $this->input("options.{$key}.description")) !== ''));

        if ($orphans) {
            $fail('Toda opção com imagem ou descrição precisa de um texto.');
        } elseif ($this->input('type') === 'quiz' && $this->filled('correct_option') && ! in_array(true, array_column($this->optionList(), 'correct'), true)) {
            $fail('A resposta certa do quiz precisa ser uma opção preenchida.');
        } elseif (count($options) < 2) {
            $fail('Preencha pelo menos 2 opções.');
        } elseif (count($options) > self::MAX_OPTIONS) {
            $fail('Use no máximo '.self::MAX_OPTIONS.' opções.');
        } elseif (collect($options)->contains(fn (string $option) => mb_strlen($option) > 160)) {
            $fail('Cada opção pode ter no máximo 160 caracteres.');
        } elseif (count(array_unique(array_map('mb_strtolower', $options))) !== count($options)) {
            $fail('Há opções repetidas.');
        }
    }
}
