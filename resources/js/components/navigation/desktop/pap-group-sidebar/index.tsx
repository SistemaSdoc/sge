import { index as dashboardIndex } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { index as gruposPapIndex } from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapController';
import { LegacyNavMain } from '@/components/navigation/shared/nav-main';
import { NavUser } from '@/components/navigation/shared/nav-user';
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarHeader,
} from '@/components/ui/sidebar';
import type { NavGroup, PapGroup } from '@/types';
import { urlGrupoPap } from '@/utils/pap-group-routes';

export function obterNavGroups(grupo: PapGroup): NavGroup[] {
  if (!grupo.id) {
    return [];
  }

  const routeContext = grupo.routeContext ?? 'instituicao';
  const routeParams = grupo.params ?? { grupoPap: grupo.id };
  const obterItem = (
    key: string,
    title: string,
    icon: string,
    section: string,
    shortTitle?: string,
  ) => ({
    key,
    title,
    href: urlGrupoPap(section, routeContext, routeParams),
    icon,
    ...(shortTitle ? { short_title: shortTitle } : {}),
  });
  const podeVerBanca = grupo.can?.verBanca !== false;
  const podeVerListaGrupos = grupo.can?.verListaGrupos !== false;

  return [
    {
      id: 'pap_grupo',
      label: 'Grupo',
      items: [
        obterItem(
          'visaoGeral',
          'Visão geral',
          'LayoutGrid',
          'overview',
          'Início',
        ),
        obterItem('tema', 'Tema', 'BookOpen', 'tema', 'Tema'),
        obterItem('trabalho', 'Trabalho', 'FileText', 'trabalho', 'Trabalho'),
        obterItem(
          'integrantes',
          'Integrantes',
          'Users',
          'integrantes',
          'Membros',
        ),
        ...(podeVerBanca
          ? [obterItem('banca', 'Banca & Defesa', 'ClipboardList', 'banca')]
          : []),
        obterItem('documentos', 'Documentos', 'FileText', 'documentos'),
        obterItem('historico', 'Histórico', 'Clock4', 'historico'),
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
        <LegacyNavMain groups={obterNavGroups(grupo)} />
      </SidebarContent>

      <SidebarFooter>
        <NavUser />
      </SidebarFooter>
    </Sidebar>
  );
}
