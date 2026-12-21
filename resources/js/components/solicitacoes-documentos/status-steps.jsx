import { Check } from 'lucide-react';
import { solicitacaoDocumentoStatusLabels } from '@/utils/solicitacao-documento-status';

const studentSteps = [
  'aguarda_pagamento',
  'aguarda_aprovacao',
  'em_processamento',
  'pronto',
  'entregue',
];
const statusSteps = studentSteps;
const compactStatusLabels = {
  aguarda_pagamento: 'Pagamento',
  aguarda_aprovacao: 'Aprovação',
  em_processamento: 'Preparação',
  pronto_tutela: 'Tutela',
  solicitado_tutela: 'Solicitado',
  emitido: 'Emitido',
  recebido_colegio: 'Recebido',
  disponivel: 'Disponível',
  pronto: 'Disponível',
  entregue: 'Entregue',
};
const tutelaSteps = [
  'aguarda_pagamento',
  'aguarda_aprovacao',
  'pronto_tutela',
  'solicitado_tutela',
  'emitido',
  'recebido_colegio',
  'disponivel',
  'entregue',
];

const stepEvents = {
  aguarda_pagamento: [['solicitacao', 'pendente']],
  aguarda_aprovacao: [['pagamento', 'pago']],
  em_processamento: [['solicitacao', 'aprovado']],
  pronto: [
    ['emissao', 'pronto'],
    ['emissao', 'emitido'],
    ['tutela', 'disponivel'],
  ],
  pronto_tutela: [['pagamento', 'pago'], ['solicitacao', 'aprovado']],
  solicitado_tutela: [['tutela', 'solicitado']],
  emitido: [['tutela', 'emitido']],
  recebido_colegio: [['tutela', 'recebido_colegio']],
  disponivel: [['tutela', 'disponivel']],
  entregue: [['levantamento', 'entregue']],
};

const legacyStepDates = {
  aguarda_pagamento: 'created_at',
  aguarda_aprovacao: 'data_pagamento_confirmado',
  em_processamento: 'data_aprovacao',
  pronto: 'data_pronto',
  pronto_tutela: 'data_aprovacao',
  solicitado_tutela: 'encaminhado_em',
  emitido: 'data_emissao',
  recebido_colegio: 'data_recebimento_colegio',
  disponivel: 'data_pronto',
  entregue: 'data_levantamento',
};

function dateForStep(step, solicitacao) {
  const candidates = stepEvents[step] ?? [];
  const events = solicitacao?.eventos ?? [];
  const event = [...events].reverse().find((item) =>
    candidates.some(
      ([flow, state]) => item.fluxo === flow && item.estado === state,
    ),
  );

  return event?.ocorrido_em ?? solicitacao?.[legacyStepDates[step]] ?? null;
}

export default function SolicitacaoStatusSteps({
  status,
  solicitacao,
  className = '',
  isStudent = false,
}) {
  if (status === 'rejeitado' || (!isStudent && status === 'devolvido')) {
    return (
      <div className={className} role="status">
        <span className="inline-flex rounded-full bg-red-100 px-3 py-1 text-sm font-medium text-red-800 dark:bg-red-950 dark:text-red-200">
          {solicitacaoDocumentoStatusLabels[status]}
        </span>
      </div>
    );
  }

  const isTutela = !isStudent && Boolean(solicitacao?.tutela_externa);
  const steps = isStudent ? studentSteps : isTutela ? tutelaSteps : statusSteps;
  const currentStepIndex = Math.max(steps.indexOf(status), 0);
  const completeTutelaStep = (step) => {
    const foiAprovado = Boolean(solicitacao?.data_aprovacao);
    const foiPago = solicitacao?.estado_pagamento === 'pago';
    const estadoTutela = solicitacao?.estado_tutela;

    return {
      pendente: status !== 'pendente' || foiAprovado || foiPago,
      aprovado: foiAprovado,
      pago: foiPago,
      aguarda_pagamento: foiPago || foiAprovado,
      aguarda_aprovacao: foiAprovado,
      pronto_tutela: foiAprovado && foiPago,
      solicitado_tutela: [
        'solicitado',
        'emitido',
        'recebido_colegio',
        'disponivel',
        'entregue',
      ].includes(estadoTutela),
      emitido: [
        'emitido',
        'recebido_colegio',
        'disponivel',
        'entregue',
      ].includes(estadoTutela),
      recebido_colegio: ['recebido_colegio', 'disponivel', 'entregue'].includes(
        estadoTutela,
      ),
      disponivel: ['disponivel', 'entregue'].includes(estadoTutela),
      entregue: estadoTutela === 'entregue',
    }[step];
  };

  return (
    <ol
      aria-label="Etapas da solicitação"
      className={`grid grid-cols-2 gap-3 sm:grid-cols-3 ${className}`}
    >
      {steps.map((step, index) => {
        const isComplete = isTutela
          ? completeTutelaStep(step)
          : index < currentStepIndex;
        const isCurrent = index === currentStepIndex;
        const eventDate = dateForStep(step, solicitacao);

        return (
          <li
            key={step}
            aria-current={isCurrent ? 'step' : undefined}
            className="flex min-w-0 items-center gap-2"
          >
            <span
              aria-hidden="true"
              className={`flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold ${
                isComplete
                  ? 'bg-emerald-600 text-white'
                  : isCurrent
                    ? 'bg-primary text-primary-foreground'
                    : 'border border-border text-muted-foreground'
              }`}
            >
              {isComplete ? <Check className="size-3.5" /> : index + 1}
            </span>
            <span className="min-w-0">
              <span
                aria-label={solicitacaoDocumentoStatusLabels[step]}
                title={solicitacaoDocumentoStatusLabels[step]}
                className={`block whitespace-nowrap text-xs ${
                  isCurrent
                    ? 'font-semibold text-foreground'
                    : isComplete
                      ? 'text-foreground'
                      : 'text-muted-foreground'
                }`}
              >
                {compactStatusLabels[step] ?? solicitacaoDocumentoStatusLabels[step]}
              </span>
              {eventDate && (
                <span className="block whitespace-nowrap text-[10px] text-muted-foreground">
                  {eventDate}
                </span>
              )}
            </span>
          </li>
        );
      })}
    </ol>
  );
}
