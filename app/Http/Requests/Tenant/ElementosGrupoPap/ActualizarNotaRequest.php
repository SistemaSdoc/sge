<?php

namespace App\Http\Requests\Tenant\ElementosGrupoPap;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Inertia\Inertia;

class ActualizarNotaRequest extends FormRequest
{
    /** Determina se o utilizador está autorizado a atualizar a nota. */
    public function authorize(): bool
    {
        return true;
    }

    /** Arredonda a nota para o inteiro mais próximo antes da validação. */
    protected function prepareForValidation(): void
    {
        $nota = $this->input('nota_individual');

        if (! is_numeric($nota)) {
            return;
        }

        $nota = (float) $nota;

        if ($nota < 0 || $nota > 20) {
            return;
        }

        $this->merge([
            'nota_individual' => number_format(round($nota, 0, PHP_ROUND_HALF_UP), 0, '.', ''),
        ]);
    }

    /**
     * Define as regras de validação da nota individual.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nota_individual' => 'required|numeric|min:0|max:20|integer',
        ];
    }

    /**
     * Devolve as mensagens de validação em português europeu.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nota_individual.required' => 'A nota individual é obrigatória.',
            'nota_individual.numeric' => 'A nota individual tem de ser um número.',
            'nota_individual.min' => 'A nota individual não pode ser inferior a 0.',
            'nota_individual.max' => 'A nota individual não pode ser superior a 20.',
            'nota_individual.integer' => 'A nota individual tem de ser um número inteiro.',
        ];
    }

    /**
     * Envia o primeiro erro como aviso flash e regressa à página anterior.
     *
     * @param  Validator  $validator  Validador que contém os erros encontrados.
     *
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator): never
    {
        Inertia::flash('toast', [
            'type' => 'error',
            'message' => $validator->errors()->first(),
        ]);

        throw new HttpResponseException(back());
    }
}
