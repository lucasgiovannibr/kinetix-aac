<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffPermission;
use App\Models\News;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Criar ou editar uma notícia pelo painel da equipe. */
class SaveNewsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(StaffPermission::NewsManage->value);
    }

    /** Endereço vazio vira o título em formato de URL ("Nova Season" → "nova-season"). */
    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));
        $this->merge(['slug' => Str::slug($slug !== '' ? $slug : (string) $this->input('title')) ?: null]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $news = $this->route('news');

        return [
            'type' => ['required', Rule::in(array_keys(News::TYPES))],
            // Dicas não têm categoria (o campo some do formulário).
            'category' => ['nullable', 'required_unless:type,hint', Rule::in(array_keys(News::CATEGORIES))],
            'title' => ['required', 'string', 'max:150'],
            'image' => ['nullable', 'string', 'max:255', 'regex:#^(/|https?://)#i'],
            'slug' => ['nullable', 'string', 'max:160', Rule::unique('news', 'slug')->ignore($news?->id)],
            'summary' => ['nullable', 'required_unless:type,article', 'string', 'max:2000'],
            'body' => ['nullable', 'required_if:type,article', 'string', 'max:200000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', Rule::when($this->filled('published_at'), 'after:published_at')],
            'compendium' => ['nullable', Rule::in(array_keys(News::COMPENDIUM))],
            // Grupo: outra notícia do Compendium que não está dentro de um grupo (um nível só).
            'compendium_parent_id' => ['nullable', 'integer', Rule::notIn([$news?->id]),
                Rule::exists('news', 'id')->whereNotNull('compendium')->whereNull('compendium_parent_id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['body' => 'texto'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'summary.required_unless' => 'Escreva o resumo: é o texto que aparece na lista.',
            'body.required_if' => 'Escreva o texto da notícia.',
            'expires_at.after' => 'O fim da exibição precisa ser depois da data de publicação.',
            'image.regex' => 'Use um caminho do site (começando em /) ou um endereço completo (https://...).',
            'slug.unique' => 'Já existe uma notícia com esse endereço. Escolha outro.',
            'compendium_parent_id.exists' => 'Escolha um grupo que esteja no Compendium e não esteja dentro de outro grupo.',
            'compendium_parent_id.not_in' => 'A notícia não pode ser o grupo dela mesma.',
        ];
    }

    /**
     * Valores prontos para gravar: rascunho não tem data; publicada sem data é publicada agora.
     *
     * @return array<string, mixed>
     */
    public function newsData(): array
    {
        $data = $this->safe()->except(['status']);
        $data['published_at'] = $this->input('status') === 'draft' ? null : ($this->date('published_at') ?? now());
        $data['expires_at'] = $this->date('expires_at');

        // Fora do Compendium não há grupo; dentro de um grupo, a categoria é a do grupo.
        $data['compendium'] ??= null;
        $parent = $data['compendium'] ? News::find($data['compendium_parent_id'] ?? null) : null;
        $data['compendium_parent_id'] = $parent?->id;
        $data['compendium'] = $parent?->compendium ?? $data['compendium'];

        return $data;
    }
}
