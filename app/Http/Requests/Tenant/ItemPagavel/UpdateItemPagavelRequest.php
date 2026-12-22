<?php

namespace App\Http\Requests\Tenant\ItemPagavel;

use App\Enums\TipoDocumentoCodigo;
use App\Models\Central\TipoDocumento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateItemPagavelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isInstituto = auth()->user()->instituicao?->tipo === 'instituto';

        return [
            'nome' => 'sometimes|required|string|max:255',
            'descricao' => 'nullable|string|max:255',
            'curso_classe_id' => ['nullable', 'uuid', 'exists:curso_classe,id'], // ← estava comentado/ausente
            'tipo' => $isInstituto
                ? ['nullable']
                : ['required', Rule::in(['financeiro', 'documento'])],
            'subtipo' => [
                Rule::requiredIf($this->input('tipo') === 'documento'),
                'nullable',
                Rule::in(TipoDocumentoCodigo::suportados()),
                Rule::exists(TipoDocumento::class, 'codigo')->where('ativo', true),
                Rule::unique('documentos', 'subtipo')
                    ->where('instituicao_id', auth()->user()->instituicao_id)
                    ->ignore($this->route('itemPagavel')?->documento?->id),
            ],
            'valor' => $isInstituto ? ['nullable'] : 'sometimes|required|numeric|min:0',
            'frequencia' => $isInstituto ? ['nullable'] : 'sometimes|required|in:unico,mensal,anual',
            'multa_dias_tolerancia' => 'nullable|integer|min:1|max:31',
            'multa_valor' => 'nullable|numeric|min:0',
            'ativo' => 'sometimes|boolean',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('subtipo') === TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value) {
            $this->merge(['subtipo' => TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value]);
        }
    }

    // public function withValidator(Validator $validator): void
    // {
    //     $validator->after(function (Validator $validator) {
    //         $item = $this->route('itemPagavel'); // ← era 'item_pagavel', estava errado

    //         if ($item && $item->exists && $this->input('frequencia') !== $item->frequencia) {
    //             if ($item->periodosPagos()->exists()) {
    //                 $validator->errors()->add(
    //                     'frequencia',
    //                     'Não é possível alterar a frequência de um item que já possui pagamentos registados.'
    //                 );
    //             }
    //         }
    //     });
    // }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do item é obrigatório.',
            'tipo.required' => 'Selecciona o tipo do item.',
            'tipo.in' => 'Tipo inválido. Use financeiro ou documento.',
            'valor.required' => 'O valor é obrigatório.',
            'valor.min' => 'O valor não pode ser negativo.',
            'frequencia.required' => 'Selecione a frequência de pagamento.',
            'frequencia.in' => 'Frequência inválida. Use mensal, anual ou único.',
            'curso_classe_id.exists' => 'Curso/classe inválido.',
            'subtipo.required' => 'Seleccione o subtipo do documento.',
            'subtipo.in' => 'Subtipo inválido.',
            'subtipo.unique' => 'Já existe um documento deste subtipo para esta instituição.',
        ];
    }
}
