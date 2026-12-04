import { Check } from 'lucide-react';
import { solicitacaoDocumentoStatusLabels } from '@/utils/solicitacao-documento-status';

const statusSteps = ['pendente', 'aprovado', 'pago', 'pronto', 'entregue'];
const studentSteps = [
  'pendente',
  'aprovado',
  'em_preparacao',
  'pronto',
  'entregue',
];
const tutelaSteps = [
  'pendente',
  'aprovado',
  'pago',
  'pronto_tutela',
  'solicitado_tutela',
  'emitido',
  'recebido_colegio',
  'disponivel',
  'entregue',
];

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
      className={`grid grid-cols-2 gap-3 ${
        isStudent
          ? 'sm:grid-cols-3'
          : isTutela
            ? 'sm:grid-cols-3 lg:grid-cols-5'
            : 'sm:grid-cols-5'
      } ${className}`}
    >
      {steps.map((step, index) => {
        const isComplete = isTutela
          ? completeTutelaStep(step)
          : index < currentStepIndex;
        const isCurrent = index === currentStepIndex;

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
            <span
              className={`min-w-0 text-xs break-words ${
                isCurrent
                  ? 'font-semibold text-foreground'
                  : isComplete
                    ? 'text-foreground'
                    : 'text-muted-foreground'
              }`}
            >
              {solicitacaoDocumentoStatusLabels[step]}
            </span>
          </li>
        );
      })}
    </ol>
  );
}
