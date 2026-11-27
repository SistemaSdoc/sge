import { Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { index as indesJurados } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { index as elementosUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/ElementoGrupoPapController';
import documentosUrl from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapDocumentosController';
import { index as temaUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { show as trabalhoUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/TrabalhoPapController';
import { AnimatedTrash2 } from '@/components/icons/animated-trash2';
import { Button } from '@/components/ui/button';

export function AccoesRapidas({
  grupoPap,
  trabalho,
  params,
  can,
  onEdit,
  onDefinirTema,
  onAgendarDefesa,
  onDelete,
}) {
  const { trabalho: estadosTrabalho } = usePage().props.papStatuses;
  const podeSubmeterTrabalho =
    can?.submeter &&
    trabalho &&
    [
      estadosTrabalho.pendente_entrega.value,
      estadosTrabalho.correcao_tutor.value,
      estadosTrabalho.correcao_coordenacao.value,
    ].includes(trabalho.status);

  const accoes = [
    can?.update && {
      label: 'Editar grupo',
      onClick: onEdit,
    },
    {
      label: 'Ver integrantes deste grupo',
      href: elementosUrl.url(params),
    },
    can?.banca?.create && {
      label: 'Ver integrantes da banca',
      href: indesJurados.url(params),
    },
    can?.definirTema && {
      label: 'Definir tema',
      onClick: onDefinirTema,
    },
    can?.definirData && {
      label: 'Agendar defesa',
      onClick: onAgendarDefesa,
    },
    podeSubmeterTrabalho && {
      label: 'Submeter trabalho',
      href: trabalhoUrl.url(params),
    },
    can?.delete && {
      label: 'Remover grupo',
      onClick: onDelete,
      variant: 'destructive',
      icon: AnimatedTrash2,
      iconClassName: 'size-4 shrink-0',
    },
  ].filter(Boolean);

  return (
    <section className="space-y-4">
      <h3 className="text-xs font-semibold tracking-wide uppercase">
        Acções Rápidas
      </h3>

      <div className="flex flex-col gap-2">
        {!accoes.length === 0 ? (
          <p className="text-sm text-muted-foreground">
            Não existem acções disponíveis para o seu perfil.
          </p>
        ) : (
          accoes.map(
            ({
              label,
              href,
              onClick,
              variant = 'outline',
              icon: Icon = ArrowRight,
              iconClassName,
            }) =>
              href ? (
                <Button
                  key={label}
                  variant={variant}
                  size="lg"
                  className="group w-full justify-between"
                  asChild
                >
                  <Link href={href}>
                    {label}
                    <ArrowRight
                      aria-hidden="true"
                      strokeWidth={1.75}
                      className="ml-auto size-4 shrink-0 transform-gpu text-foreground transition-transform duration-200 ease-in-out group-hover:-rotate-45 group-hover:text-secondary"
                    />
                  </Link>
                </Button>
              ) : (
                <Button
                  key={label}
                  variant={variant}
                  size="lg"
                  className="group w-full justify-between hover:cursor-pointer"
                  onClick={onClick}
                >
                  {label}
                  <Icon
                    aria-hidden="true"
                    strokeWidth={1.75}
                    className={
                      iconClassName ??
                      'ml-auto size-4 shrink-0 transform-gpu text-foreground transition-transform duration-200 ease-in-out group-hover:-rotate-45 group-hover:text-secondary'
                    }
                  />
                </Button>
              ),
          )
        )}
      </div>
    </section>
  );
}
