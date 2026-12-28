import { router } from '@inertiajs/react';
import { show } from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapController';
import { useInitials } from '@/hooks/use-initials';
import { urlGrupoPap } from '@/utils/pap-group-routes';
import { prepararAvatares } from '../avatares/preparar-avatares';

/** Resolve o URL de detalhe do grupo, no tenant local ou tutelado. */
const obterUrlGrupo = (grupo) =>
  grupo.cross_tenant
    ? urlGrupoPap('overview', 'colegio', {
        colegio: grupo.instituicao.id,
        cursoTutelado: grupo.cursoTutelado.id,
        cursoClasse: grupo.cursoClasse.id,
        cursoClasseTurno: grupo.cursoClasseTurno.id,
        turma: grupo.turma.id,
        grupoPap: grupo.id,
      })
    : show(grupo.id).url;

/** Prepara os dados e as ações apresentados no card de grupo PAP. */
export function useGrupoPapCard(grupo) {
  /** Reutiliza o helper partilhado para obter iniciais dos elementos. */
  const obterIniciais = useInitials();

  /** Indica se o grupo tem um tutor atribuído. */
  const temTutor = Boolean(grupo.professor?.nome);

  /** Indica se o grupo tem um tema definido. */
  const temProjeto = Boolean(grupo.tema_grupo?.trim());

  /** URL para abrir os detalhes do grupo. */
  const urlGrupo = obterUrlGrupo(grupo);

  /** Rótulo e indicador visual do estado de preenchimento do grupo. */
  const estado =
    temTutor && temProjeto
      ? {
          label: `Completo — tutor: ${grupo.professor.nome}`,
          className: 'bg-emerald-500',
        }
      : !temTutor && !temProjeto
        ? {
            label: 'Faltam projeto e tutor',
            className: 'bg-destructive',
          }
        : !temTutor
          ? {
              label: 'Falta atribuir um tutor',
              className: 'bg-amber-500',
            }
          : {
              label: 'Falta definir um projeto',
              className: 'bg-amber-500',
            };

  /** Abre a página de detalhes do grupo. */
  const abrirGrupo = () => router.visit(urlGrupo);

  return {
    /** Estado e indicador visual apresentados no card. */
    estado,
    /** Nome apresentado como título do grupo. */
    nomeGrupo: grupo.nome_grupo,
    /** Tema do grupo ou texto apresentado quando não está definido. */
    projeto: temProjeto ? grupo.tema_grupo : 'Projeto ainda não definido',
    /** Indica se o tema está definido. */
    temProjeto,
    /** Nome da turma ou travessão quando não está disponível. */
    nomeTurma: grupo.turma?.nome ?? '—',
    /** URL usado pelo link para abrir os detalhes do grupo. */
    hrefGrupo: urlGrupo,
    /** Avatares e contador preparados para a lista de elementos. */
    avatares: prepararAvatares(
      grupo.elementos,
      grupo.num_elementos,
      obterIniciais,
    ),
    /** Ação de navegação ao clicar no card. */
    abrirGrupo,
  };
}
