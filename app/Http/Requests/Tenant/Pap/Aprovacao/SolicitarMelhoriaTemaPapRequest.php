<?php

namespace App\Http\Requests\Tenant\Pap\Aprovacao;

use App\Models\Tenant\TemaPapRevisao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Valida a recomendação de melhoria de uma proposta PAP.
 */
class SolicitarMelhoriaTemaPapRequest extends FormRequest
{
    /**
     * Mantém a autorização no controller, conforme o padrão actual do módulo.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Devolve as regras da recomendação de melhoria.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'recomendacao' => ['nullable', 'string', 'min:10', 'max:2000'],
            'correcoes' => [
                'required',
                'array:'.implode(',', array_keys(TemaPapRevisao::CAMPOS_CORRECAO)),
            ],
        ];

        foreach (array_keys(TemaPapRevisao::CAMPOS_CORRECAO) as $campo) {
            $rules["correcoes.{$campo}"] = ['nullable', 'string', 'min:10', 'max:2000'];
        }

        return $rules;
    }

    /**
     * Exige pelo menos uma correção por campo.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('correcoes')) {
                    return;
                }

                $temCorrecao = collect($this->input('correcoes', []))
                    ->contains(fn ($comentario): bool => is_string($comentario) && trim($comentario) !== '');

                if (! $temCorrecao) {
                    $validator->errors()->add(
                        'correcoes',
                        'Indique pelo menos uma correção numa secção do tema.',
                    );
                }
            },
        ];
    }

    /**
     * Devolve as mensagens específicas do pedido de melhoria.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recomendacao.string' => 'As recomendações de melhoria devem ser um texto.',
            'recomendacao.min' => 'As recomendações devem ter pelo menos 10 caracteres.',
            'recomendacao.max' => 'As recomendações não podem exceder 2000 caracteres.',
            'correcoes.required' => 'Indique pelo menos uma correção numa secção do tema.',
            'correcoes.array' => 'As correções enviadas não são válidas.',
            'correcoes.*.string' => 'Cada correção deve ser um texto.',
            'correcoes.*.min' => 'Cada correção deve ter pelo menos 10 caracteres.',
            'correcoes.*.max' => 'Cada correção não pode exceder 2000 caracteres.',
        ];
    }
}
