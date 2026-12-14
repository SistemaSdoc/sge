
import { Link } from '@inertiajs/react';
import { index as professorProvas } from '@/routes/tenant/dashboard/professor/provas';
import { Button } from '@/components/ui/button';

export function PrazosAlertaProfessor({ prazos = [] }) {
  if (!Array.isArray(prazos) || prazos.length === 0) return null;

  const totalPendentes = prazos.length;
  const totalExpirados = prazos.filter((p) => p.expirado).length;

  const temPrazoUrgente = prazos.some(
    (p) => p.urgente && !p.expirado
  );

  return (
    <div className="flex flex-col gap-3 border bg-card p-4 text-card-foreground shadow-sm sm:flex-row sm:items-center sm:justify-between">
      {/* Lado esquerdo: contador + texto */}
      <div className="flex min-w-0 items-center gap-3">
        <div
          className={
            'flex size-10 shrink-0 items-center justify-center ' +
            (temPrazoUrgente
              ? 'bg-destructive/15 text-destructive'
              : 'bg-muted text-foreground')
          }
        >
          <span className="text-base font-bold tabular-nums">
            {totalPendentes}
          </span>
        </div>

        <div className="min-w-0">
          <p className="text-sm leading-tight font-semibold">
            Há prazos pendentes de submissão de propostas de provas
          </p>

          <div className="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
            {temPrazoUrgente && (
              <span className="font-medium text-destructive">
                Há prazos urgentes
              </span>
            )}

            {totalExpirados > 0 && (
              <span>
                {totalExpirados}{' '}
                {totalExpirados === 1 ? 'expirado' : 'expirados'}
              </span>
            )}
          </div>
        </div>
      </div>

      {/* Lado direito: botão */}
      <Button
        variant="outline"
        size="sm"
        className="shrink-0"
        asChild
      >
        <Link href={professorProvas.url()}>
          Ver página de provas
        </Link>
      </Button>
    </div>
  );
}
