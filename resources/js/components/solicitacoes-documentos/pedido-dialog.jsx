import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';

function Campo({ rotulo, children, className = '' }) {
  return (
    <div className={className}>
      <p className="text-xs text-muted-foreground">{rotulo}</p>
      <div className="mt-0.5 text-sm wrap-break-word">{children}</div>
    </div>
  );
}

// Modal único de um pedido de documento (instituto, colégio, tutela e aluno).
// Estrutura fixa: cabeçalho, caixa de estado, dados do pedido, acções.
// O que muda de perfil para perfil entra por props:
//   estado    badge do estado            nota     frase curta sobre o estado
//   passos    stepper (cada perfil tem o seu)    aviso   texto a vermelho
//   instituicao / curso    só aparecem se forem passados
//   extras    [{ rotulo, valor, largo? }]  campos específicos (vazios não aparecem)
//   titulo / descricao   substituem o título e a linha sob o título
//   semAluno  esconde o campo Aluno (o aluno a ver o seu próprio pedido)
//   children  botões de acção e PDF
export default function PedidoDialog({
  pedido,
  onClose,
  estado,
  nota = null,
  passos = null,
  aviso = null,
  instituicao,
  instituicaoLabel = 'Instituição',
  curso,
  mostrarCursoVazio = false,
  extras = [],
  titulo = null,
  descricao = null,
  semAluno = false,
  className = 'sm:max-w-xl',
  children,
}) {
  const cursoDetalhe =
    pedido?.curso_nome?.trim() ||
    (curso === '—' && !mostrarCursoVazio ? null : curso);

  return (
    <Dialog
      open={Boolean(pedido)}
      onOpenChange={(aberto) => {
        if (!aberto) {
          onClose();
        }
      }}
    >
      {pedido && (
        <DialogContent className={`max-h-[85vh] overflow-y-auto ${className}`}>
          <DialogHeader>
            <DialogTitle>{titulo ?? pedido.tipo_label}</DialogTitle>
            <DialogDescription>
              {descricao ??
                `Pedido de ${pedido.aluno ?? 'aluno'} · processo ${
                  pedido.numero_processo ?? 'a gerar'
                }`}
            </DialogDescription>
          </DialogHeader>

          <div className="space-y-3 border bg-muted/30 p-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
              {estado}
              {nota && (
                <span className="text-xs text-muted-foreground">{nota}</span>
              )}
            </div>
            {passos}
            {aviso && <p className="text-xs text-red-600">{aviso}</p>}
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            {!semAluno && (
              <Campo rotulo="Aluno">
                <span className="font-medium">{pedido.aluno ?? 'Aluno'}</span>
                {pedido.numero_estudante && (
                  <span className="text-muted-foreground">
                    {' '}
                    · {pedido.numero_estudante}
                  </span>
                )}
              </Campo>
            )}

            {instituicao !== undefined && (
              <Campo rotulo={instituicaoLabel}>{instituicao}</Campo>
            )}
            {(cursoDetalhe || mostrarCursoVazio) && (
              <Campo rotulo="Curso">{cursoDetalhe ?? '—'}</Campo>
            )}

            <Campo rotulo="Pedido em">{pedido.created_at ?? '—'}</Campo>

            {extras
              .filter((extra) => extra.valor)
              .map((extra) => (
                <Campo
                  key={extra.rotulo}
                  rotulo={extra.rotulo}
                  className={extra.largo ? 'sm:col-span-2' : ''}
                >
                  {extra.valor}
                </Campo>
              ))}

            <Campo rotulo="Motivo" className="sm:col-span-2">
              {pedido.motivo ?? '—'}
            </Campo>
            {pedido.observacoes && (
              <Campo rotulo="Observações" className="sm:col-span-2">
                {pedido.observacoes}
              </Campo>
            )}
          </div>

          {children}
        </DialogContent>
      )}
    </Dialog>
  );
}
