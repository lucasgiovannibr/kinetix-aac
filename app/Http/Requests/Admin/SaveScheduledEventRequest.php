<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffPermission;
use App\Models\ScheduledEvent;
use App\Support\EventCalendar;
use App\Support\Worlds;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Criar ou editar um evento ou manutenção da agenda. */
class SaveScheduledEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(StaffPermission::NewsManage->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:60'],
            'description' => ['nullable', 'string', 'max:300'],
            'type' => ['required', Rule::in(array_keys(EventCalendar::TYPES))],
            'world_id' => ['nullable', 'integer', Rule::in(Worlds::all()->pluck('id')->all())],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at', 'after:now'],
            'notice_hours' => ['nullable', 'integer', Rule::in(array_keys(ScheduledEvent::NOTICE_HOURS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['ends_at.after' => 'O fim precisa ser depois do início e ainda não pode ter passado.'];
    }

    /**
     * @return array<string, mixed>
     */
    public function eventData(): array
    {
        return [
            'title' => trim((string) $this->input('title')),
            'description' => $this->input('description') ?: null,
            'type' => $this->input('type'),
            'world_id' => $this->filled('world_id') ? $this->integer('world_id') : null,
            'starts_at' => $this->date('starts_at'),
            'ends_at' => $this->date('ends_at'),
            'notice_hours' => $this->filled('notice_hours') ? $this->integer('notice_hours') : null,
        ];
    }
}
