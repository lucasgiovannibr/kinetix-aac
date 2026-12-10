<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffPermission;
use App\Models\Changelog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Criar ou editar uma versão do Changelog pelo painel da equipe. */
class SaveChangelogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(StaffPermission::NewsManage->value);
    }

    /** Versão sem o "v" ganha um ("14.7" → "v14.7"); alterações sem linhas vazias nem espaços sobrando. */
    protected function prepareForValidation(): void
    {
        $version = trim((string) $this->input('version'));
        $lines = array_filter(array_map('trim', preg_split('/\R/', (string) $this->input('entries'))), fn ($line) => $line !== '');

        $this->merge([
            'version' => $version !== '' && ctype_digit($version[0]) ? 'v'.$version : $version,
            'entries' => implode("\n", $lines),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(Changelog::TYPES))],
            'version' => ['required', 'string', 'max:20',
                Rule::unique('changelogs', 'version')->where('type', $this->input('type'))->ignore($this->route('changelog')?->id)],
            'entries' => ['required', 'string', 'max:20000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['version' => 'versão', 'entries' => 'alterações'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['version.unique' => 'Já existe essa versão nesta categoria.'];
    }

    /**
     * Valores prontos para gravar: rascunho não tem data; publicada sem data é publicada agora.
     *
     * @return array<string, mixed>
     */
    public function changelogData(): array
    {
        $data = $this->safe()->only(['type', 'version', 'entries']);
        $data['published_at'] = $this->input('status') === 'draft' ? null : ($this->date('published_at') ?? now());

        return $data;
    }
}
