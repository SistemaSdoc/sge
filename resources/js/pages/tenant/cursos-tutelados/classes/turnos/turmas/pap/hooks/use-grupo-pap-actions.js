import { router } from '@inertiajs/react';
import { destroy as destroyJurado } from '@/actions/App/Http/Controllers/Tenant/Pap/BancaJuriPapController';
import { destroy as destroyJuradoColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/BancaJuriPapController';
import {
  destroy as destroyIntegrante,
  actualizarNota as actualizarNotaAction,
} from '@/actions/App/Http/Controllers/Tenant/Pap/ElementoGrupoPapController';
import { actualizarNota as actualizarNotaColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/ElementoGrupoPapController';
import {
  edit,
  destroy as destroyGrupoPap,
} from '@/actions/App/Http/Controllers/Tenant/Pap/GrupoPapController';
import { create as createTema } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { useDialog } from '@/hooks/use-dialog';

/** Fornece as acções de gestão e avaliação de um grupo PAP. */
export function useGrupoPapActions(params, routeContext = 'instituicao') {
  const { deleteConfirm } = useDialog();

  /** Abre o formulário de edição do grupo PAP. */
  const editarGrupo = () => {
    router.visit(edit.url(params));
  };

  /** Abre o fluxo de definição do tema do grupo. */
  const definirTema = () => {
    router.visit(createTema.url(params));
  };

  /** Pede confirmação antes de remover um aluno do grupo. */
  const removerIntegrante = (elemento) => {
    deleteConfirm({
      title: 'Remover aluno do grupo?',
      description: `${elemento.nome} deixará de fazer parte deste grupo PAP.`,
      confirmLabel: 'Remover do grupo',
      confirmFn: () =>
        router.delete(
          destroyIntegrante.url({
            ...params,
            elementoGrupoPap: elemento.id,
          }),
        ),
    });
  };

  /** Pede confirmação antes de remover o grupo e os seus registos. */
  const removerGrupo = () => {
    deleteConfirm({
      title: 'Remover grupo PAP?',
      description:
        'Esta acção é irreversível. O grupo PAP e os seus registos dependentes serão removidos.',
      confirmLabel: 'Remover grupo',
      confirmFn: () =>
        router.delete(destroyGrupoPap.url(params), {
          preserveScroll: true,
        }),
    });
  };

  /** Pede confirmação antes de remover o professor da banca de defesa. */
  const removerJurado = (jurado) => {
    const rotaRemoverJurado =
      routeContext === 'colegio' ? destroyJuradoColegio : destroyJurado;

    deleteConfirm({
      title: 'Remover professor da banca de defesa?',
      description: `${jurado.nome} deixará de fazer parte da banca de defesa deste grupo PAP.`,
      confirmLabel: 'Remover da banca de defesa',
      confirmFn: () =>
        router.delete(
          rotaRemoverJurado.url({
            ...params,
            bancaJuriPap: jurado.id,
          }),
        ),
    });
  };

  /** Regista a nota individual de um elemento do grupo. */
  const actualizarNota = (payload, options = {}) => {
    const rotaActualizarNota =
      routeContext === 'colegio' ? actualizarNotaColegio : actualizarNotaAction;

    router.put(
      rotaActualizarNota.url({
        ...params,
        elementoGrupoPap: payload.elementoId,
      }),
      payload.data,
      {
        onSuccess: () => {
          options.onSuccess?.();
        },
        onError: options.onError,
      },
    );
  };

  return {
    editarGrupo,
    definirTema,
    removerIntegrante,
    removerGrupo,
    removerJurado,
    actualizarNota,
  };
}
