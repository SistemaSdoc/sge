<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSolicitacaoTutelaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('tenant');

        return $user?->instituicao?->tipo === 'colegio'
            && $user->hasAnyRole(['Director', 'Subdirector', 'Secretaria']);
    }

    public function rules(): array
    {
        return [
            'turma_aluno_ids' => ['required', 'array', 'min:1'],
            'turma_aluno_ids.*' => ['required', 'uuid', 'distinct', Rule::exists('turma_aluno', 'id')],
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }
}
