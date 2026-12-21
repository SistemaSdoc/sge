<?php

namespace App\Http\Requests\Central;

use App\Models\Central\TipoDocumento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TipoDocumentoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('web')?->hasRole('SuperAdmin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'codigo' => $this->isMethod('post')
                ? [
                    'required',
                    'string',
                    'max:100',
                    'regex:/^[a-z][a-z0-9_]*$/',
                    Rule::unique('tipos_documentos', 'codigo'),
                ]
                : ['prohibited'],
            'nome' => ['required', 'string', 'max:255'],
            'categoria' => ['required', Rule::in(array_keys(TipoDocumento::CATEGORIAS))],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'ativo' => ['required', 'boolean'],
        ];
    }
}
