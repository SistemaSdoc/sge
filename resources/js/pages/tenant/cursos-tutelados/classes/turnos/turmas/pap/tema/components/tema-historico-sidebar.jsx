import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, FilePenLine } from 'lucide-react';
import historicoUrl from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapHistoricoController';
import { Button } from '@/components/ui/button';
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarGroup,
  SidebarHeader,
} from '@/components/ui/sidebar';
import { AprovacaoAcoes } from './aprovacao-acoes';
import { HistoricoVersaoItem } from './historico-versao-item';

export function TemaHistoricoSidebar({
  historico,
  statusAtual,
  params,
  can,
  podeEditarTema,
  urlEdicaoTema,
}) {
  const { papStatuses } = usePage().props;

  return (
    <Sidebar
      side="right"
      collapsible="none"
      className="h-full w-full border-l border-sidebar-border"
    >
      <SidebarHeader className="shrink-0 gap-3 border-b border-sidebar-border p-4">
        <div className="space-y-1">
          <h2 className="flex items-center gap-2 text-sm font-semibold">
            Versões anteriores
          </h2>

          <p className="text-xs text-muted-foreground">
            Decisões e versões registadas.
          </p>
        </div>

        <Button
          asChild
          variant="outline"
          size="sm"
          className="w-full justify-between"
        >
          <Link href={historicoUrl.url(params.grupoPap)}>
            Ver histórico completo
            <ArrowRight aria-hidden="true" className="size-3.5" />
          </Link>
        </Button>
      </SidebarHeader>

      <SidebarContent className="min-h-0 flex-1 p-0">
        <SidebarGroup className="gap-0 p-0">
          {historico.length > 0 ? (
            <div>
              {historico.map((item) => (
                <HistoricoVersaoItem key={item.id} item={item} />
              ))}
            </div>
          ) : (
            <p className="p-4 text-sm text-muted-foreground">
              Ainda não há movimentos de aprovação registados.
            </p>
          )}
        </SidebarGroup>
      </SidebarContent>

      {(podeEditarTema ||
        statusAtual === papStatuses.tema.submetido.value ||
        can?.aprovar ||
        can?.reprovar ||
        can?.solicitarMelhoria) && (
        <SidebarFooter className="shrink-0 gap-3 border-t border-sidebar-border p-4">
          <AprovacaoAcoes
            statusAtual={statusAtual}
            params={params}
            can={can}
            isSidebar
          />

          {podeEditarTema && (
            <Button asChild variant="outline" className="w-full">
              <Link href={urlEdicaoTema}>
                <FilePenLine aria-hidden="true" className="size-4" />
                {statusAtual === papStatuses.tema.rascunho.value
                  ? 'Definir tema'
                  : 'Editar documento'}
              </Link>
            </Button>
          )}
        </SidebarFooter>
      )}
    </Sidebar>
  );
}
