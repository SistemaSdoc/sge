import { index as dashboardIndex } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { index as bancaUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { index as integrantesUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/ElementoGrupoPapController';
import {
  index as gruposPapIndex,
  show as visaoGeralUrl,
} from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapController';
import documentosUrl from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapDocumentosController';
import historicoUrl from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapHistoricoController';
import { index as temaUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { show as trabalhoUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/TrabalhoPapController';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarHeader,
} from '@/components/ui/sidebar';
import type { NavGroup, PapGroup } from '@/types';

type PapRouteUrl = (id: string | number) => { url: string };

export function obterNavGroups(grupo: PapGroup): NavGroup[] {
  if (!grupo.id) {
    return [];
  }

  const obterItem = (
    key: string,
    title: string,
    icon: string,
    routeUrl: PapRouteUrl,
    shortTitle?: string,
  ) => ({
    key,
    title,
    href: routeUrl(grupo.id as string | number).url,
    icon,
    ...(shortTitle ? { short_title: shortTitle } : {}),
  });
  const podeVerBanca = grupo.can?.verBanca !== false;
  const podeVerListaGrupos = grupo.can?.verListaGrupos !== false;

  return [
    {
      label: 'Grupo',
      items: [
        obterItem(
          'visaoGeral',
          'Visão geral',
          'LayoutGrid',
          visaoGeralUrl as PapRouteUrl,
          'Início',
        ),
        obterItem('tema', 'Tema', 'BookOpen', temaUrl as PapRouteUrl, 'Tema'),
        obterItem(
          'trabalho',
          'Trabalho',
          'FileText',
          trabalhoUrl as PapRouteUrl,
          'Trabalho',
        ),
        obterItem(
          'integrantes',
          'Integrantes',
          'Users',
          integrantesUrl as PapRouteUrl,
          'Membros',
        ),
        ...(podeVerBanca
          ? [
              obterItem(
                'banca',
                'Banca & Defesa',
                'ClipboardList',
                bancaUrl as PapRouteUrl,
              ),
            ]
          : []),
        obterItem(
          'documentos',
          'Documentos',
          'FileText',
          documentosUrl as PapRouteUrl,
        ),
        obterItem(
          'historico',
          'Histórico',
          'Clock4',
          historicoUrl as PapRouteUrl,
        ),
        {
          key: 'listaGrupos',
          title: podeVerListaGrupos
            ? 'Voltar à lista de grupos'
            : 'Voltar ao início',
          href: podeVerListaGrupos
            ? gruposPapIndex['/dashboard/pap']().url
            : dashboardIndex().url,
          icon: 'ArrowLeft',
        },
      ],
    },
  ];
}

export function PapGroupSidebar({ grupo }: { grupo: PapGroup }) {
  return (
    <Sidebar collapsible="icon" variant="sidebar">
      <SidebarHeader className="h-16 shrink-0 justify-center border-b border-sidebar-border px-4 py-0">
        <div className="min-w-0">
          <p
            className="truncate text-sm font-semibold group-data-[collapsible=icon]:hidden"
            title={grupo.nome ?? 'Grupo PAP'}
          >
            {grupo.nome ?? 'Grupo PAP'}
          </p>

          <p className="mt-1 truncate text-xs text-muted-foreground group-data-[collapsible=icon]:hidden">
            {grupo.turma?.nome ?? 'Turma'}
          </p>
        </div>
      </SidebarHeader>

      <SidebarContent>
        <NavMain groups={obterNavGroups(grupo)} />
      </SidebarContent>

      <SidebarFooter>
        <NavUser />
      </SidebarFooter>
    </Sidebar>
  );
}
