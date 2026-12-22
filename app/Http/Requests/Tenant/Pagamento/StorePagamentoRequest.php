<?php

namespace App\Http\Requests\Tenant\Pagamento;

use App\Models\Tenant\Aluno;
use App\Models\Tenant\ItemPagavel;
use App\Models\Tenant\PagamentoItem;
use App\Models\Tenant\SolicitacaoDocumento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePagamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // $this->user()->can('create', \App\Models\Pagamento::class);
    }

    public function rules(): array
    {
        return [
            'aluno_id' => ['required', 'uuid', 'exists:alunos,id'],
            'data_pagamento' => ['required', 'date'],
            'metodo' => ['required', Rule::in(['dinheiro', 'transferencia', 'multicaixa', 'outro'])],
            'referencia' => ['nullable', 'string', 'max:100'],
            'observacoes' => ['nullable', 'string', 'max:500'],
            'voltar_para_pedidos_documentos' => ['sometimes', 'boolean'],
            'solicitacao_documento_id' => ['nullable', 'uuid', 'exists:solicitacoes_documentos,id'],

            'itens' => ['required', 'array', 'min:1'],
            'itens.*.item_pagavel_id' => ['required', 'uuid', 'exists:itens_pagaveis,id'],
            'itens.*.ano' => ['required', 'integer', 'min:2000', 'max:2100'],
            'itens.*.meses' => ['nullable', 'array'],
            'itens.*.meses.*' => ['integer', 'min:1', 'max:12'],
            'itens.*.valor' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'aluno_id.required' => 'Selecione o aluno.',
            'itens.required' => 'Adicione pelo menos um item ao pagamento.',
            'itens.min' => 'Adicione pelo menos um item ao pagamento.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->filled('solicitacao_documento_id')) {
                $solicitacaoDocumentoValida = SolicitacaoDocumento::query()
                    ->whereKey($this->input('solicitacao_documento_id'))
                    ->where('aluno_id', $this->input('aluno_id'))
                    ->where('instituicao_origem_id', $this->user('tenant')?->instituicao_id)
                    ->whereNotIn('status', [
                        SolicitacaoDocumento::STATUS_REJEITADO,
                        SolicitacaoDocumento::STATUS_ENTREGUE,
                    ])
                    ->where(function ($query): void {
                        $query->whereNull('estado_pagamento')
                            ->orWhere('estado_pagamento', '!=', 'pago');
                    })
                    ->exists();

                if (! $solicitacaoDocumentoValida) {
                    $validator->errors()->add(
                        'solicitacao_documento_id',
                        'O pedido de documento não está pendente para este aluno e instituição.'
                    );
                }
            }

            foreach ($this->input('itens', []) as $index => $linha) {
                $item = ItemPagavel::find($linha['item_pagavel_id'] ?? null);

                if (! $item) {
                    continue;
                }

                if ($item->instituicao_id !== $this->user('tenant')?->instituicao_id) {
                    $validator->errors()->add(
                        "itens.$index.item_pagavel_id",
                        'O item seleccionado não pertence à instituição actual.'
                    );

                    continue;
                }

                $aluno = Aluno::query()
                    ->whereKey($this->input('aluno_id'))
                    ->whereHas('user', fn ($query) => $query->where('instituicao_id', $item->instituicao_id))
                    ->exists();

                if (! $aluno) {
                    $validator->errors()->add('aluno_id', 'O aluno não pertence à instituição actual.');

                    continue;
                }

                $item->load('documento');

                if (
                    $item->tipo === 'documento'
                    && $this->filled('solicitacao_documento_id')
                    && $item->consultaSolicitacaoDocumentoPendente(
                        $this->input('aluno_id'),
                        $item->instituicao_id,
                    )->whereKey($this->input('solicitacao_documento_id'))->doesntExist()
                ) {
                    $validator->errors()->add(
                        "itens.$index.item_pagavel_id",
                        'Este emolumento não corresponde ao pedido de documento seleccionado.'
                    );

                    continue;
                }

                $solicitacaoPendente = $item
                    ->consultaSolicitacaoDocumentoPendente(
                        $this->input('aluno_id'),
                        $item->instituicao_id,
                    )
                    ->exists();

                if ($item->frequencia === 'mensal' && empty($linha['meses'])) {
                    $validator->errors()->add(
                        "itens.$index.meses",
                        "Selecione pelo menos um mês para o item '{$item->nome}'."
                    );

                    continue;
                }

                if ($solicitacaoPendente) {
                    if ($item->frequencia === 'mensal') {
                        $validator->errors()->add(
                            "itens.$index",
                            'A taxa de um pedido de documento não pode ser mensal.'
                        );
                    }

                    continue;
                }

                $meses = $item->frequencia === 'mensal' ? $linha['meses'] : [0];

                foreach ($meses as $mes) {
                    $jaExiste = PagamentoItem::query()
                        ->where('aluno_id', $this->input('aluno_id'))
                        ->where('item_pagavel_id', $item->id)
                        ->where('ano', $linha['ano'])
                        ->where('mes', $mes)
                        ->whereHas('pagamento')
                        ->exists();

                    if ($jaExiste) {
                        $validator->errors()->add(
                            "itens.$index.meses",
                            "O item '{$item->nome}' já foi pago para o período indicado."
                        );
                    }
                }

                if ($item->frequencia === 'unico') {
                    $jaPagouAlgumaVez = PagamentoItem::query()
                        ->where('aluno_id', $this->input('aluno_id'))
                        ->where('item_pagavel_id', $item->id)
                        ->whereHas('pagamento')
                        ->exists();

                    if ($jaPagouAlgumaVez) {
                        $validator->errors()->add(
                            "itens.$index",
                            "O item '{$item->nome}' é de pagamento único e já foi pago anteriormente."
                        );
                    }
                }
            }
        });
    }
}
