import {
  index as gruposPapIndex,
  show as visaoGeralUrl,
} from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapController';
import { index as temaUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { index as integrantesUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/ElementoGrupoPapController';
import { index as bancaUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { show as trabalhoUrl } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/TrabalhoPapController';
import documentosUrl from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapDocumentosController';
import historicoUrl from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapHistoricoController';
import { NavMain } from '@/components/nav-main';
import { SidebarContent, SidebarHeader } from '@/components/ui/sidebar';

function obterNavGroups(grupo) {
  if (!grupo?.id) {
    return [];
  }

  const obterItem = (key, title, icon, routeUrl, routeParams = grupo.id) => ({
    key,
    title,
    href: routeUrl(routeParams).url,
    icon,
  });

  return [
    {
      label: 'Grupo',
      items: [
        obterItem('visaoGeral', 'Visão geral', 'LayoutGrid', visaoGeralUrl),
        obterItem('tema', 'Tema', 'BookOpen', temaUrl),
        obterItem('trabalho', 'Trabalho', 'FileText', trabalhoUrl),
        obterItem('integrantes', 'Integrantes', 'Users', integrantesUrl),
        obterItem('banca', 'Banca & Defesa', 'ClipboardList', bancaUrl),
        obterItem('documentos', 'Documentos', 'FileText', documentosUrl),
        obterItem('historico', 'Histórico', 'Clock4', historicoUrl),
        {
          key: 'listaGrupos',
          title: 'Voltar à lista de grupos',
          href: gruposPapIndex['/dashboard/pap']().url,
          icon: 'ArrowLeft',
        },
      ],
    },
  ];
}

export function Sidebar({ grupo }) {
  return (
    <>
      <SidebarHeader className="h-16 shrink-0 justify-center border-b border-sidebar-border px-4 py-0">
        <div className="min-w-0">
          <p
            className="truncate text-sm font-semibold group-data-[collapsible=icon]:hidden"
            title={grupo?.nome ?? 'Grupo PAP'}
          >
            {grupo?.nome ?? 'Grupo PAP'}
          </p>

          <p className="mt-1 truncate text-xs text-muted-foreground group-data-[collapsible=icon]:hidden">
            {grupo?.turma?.nome ?? 'Turma'}
          </p>
        </div>
      </SidebarHeader>

      <SidebarContent>
        <NavMain groups={obterNavGroups(grupo)} />
      </SidebarContent>
    </>
  );
}
