<?php

namespace App\Http\Requests\Tenant\ItemPagavel;

use App\Enums\TipoDocumentoCodigo;
use App\Models\Central\TipoDocumento as TipoDocumentoCatalogo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreItemPagavelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isInstituto = auth()->user()->instituicao?->tipo === 'instituto';

        return [
            'nome' => ['required', 'string', 'max:255'],
            'tipo' => $isInstituto ? ['nullable'] : ['required', Rule::in(['financeiro', 'documento'])],
            'valor' => $isInstituto ? ['nullable'] : ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'frequencia' => $isInstituto ? ['nullable'] : ['required', Rule::in(['mensal', 'anual', 'unico'])],
            'subtipo' => [
                Rule::requiredIf($this->input('tipo') === 'documento'),
                'nullable',
                Rule::in(TipoDocumentoCodigo::suportados()),
                Rule::exists(TipoDocumentoCatalogo::class, 'codigo')->where('ativo', true),
                Rule::unique('documentos', 'subtipo')
                    ->where('instituicao_id', auth()->user()->instituicao_id),
            ],
            'descricao' => ['nullable', 'string', 'max:255'],
            'curso_classe_id' => ['nullable', 'uuid', 'exists:curso_classe,id'],
            'ativo' => ['boolean'],
            'multa_dias_tolerancia' => ['nullable', 'integer', 'min:1', 'max:31'],
            'multa_valor' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('subtipo') === TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value) {
            $this->merge(['subtipo' => TipoDocumentoCodigo::DECLARACAO_SEM_NOTAS->value]);
        }
    }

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
            'subtipo.unique' => 'Já existe este documento.',
        ];
    }
}
