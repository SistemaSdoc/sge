import { router } from '@inertiajs/react';
import { store as aprovarComoCoordenacaoColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/Coordenacao/AprovarTrabalhoPapController';
import { store as solicitarCorrecaoComoCoordenacaoColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/Coordenacao/SolicitarCorrecaoTrabalhoPapController';
import { store as aprovarComoTutorColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/Tutor/AprovarTrabalhoPapController';
import { store as solicitarCorrecaoComoTutorColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Trabalho/Tutor/SolicitarCorrecaoTrabalhoPapController';
import { store as aprovarComoCoordenacaoInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/Coordenacao/AprovarTrabalhoPapController';
import { store as solicitarCorrecaoComoCoordenacaoInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/Coordenacao/SolicitarCorrecaoTrabalhoPapController';
import { store as aprovarComoTutorInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/Tutor/AprovarTrabalhoPapController';
import { store as solicitarCorrecaoComoTutorInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Trabalho/Tutor/SolicitarCorrecaoTrabalhoPapController';
import { Button } from '@/components/ui/button';
import { CardContent } from '@/components/ui/card';
import { useDialog } from '@/hooks/use-dialog';
import { ModalDecisao } from './modal-decisao';
import { getModalDecisaoConfig } from './modal-decisao-config';

const ROTAS_POR_CONTEXTO = {
  instituicao: {
    aprovarTutor: aprovarComoTutorInstituicao,
    correcaoTutor: solicitarCorrecaoComoTutorInstituicao,
    aprovarCoordenacao: aprovarComoCoordenacaoInstituicao,
    correcaoCoordenacao: solicitarCorrecaoComoCoordenacaoInstituicao,
  },
  colegio: {
    aprovarTutor: aprovarComoTutorColegio,
    correcaoTutor: solicitarCorrecaoComoTutorColegio,
    aprovarCoordenacao: aprovarComoCoordenacaoColegio,
    correcaoCoordenacao: solicitarCorrecaoComoCoordenacaoColegio,
  },
};

const PAYLOADS_POR_ACCAO = {
  aprovarTutor: (comentario) => ({ comentario: comentario || '' }),
  correcaoTutor: (comentario) => ({ comentario }),
  aprovarCoordenacao: (comentario) => ({ comentario: comentario || '' }),
  correcaoCoordenacao: (comentario) => ({ comentario }),
};

export function AcoesRevisaoTrabalho({
  params,
  contexto,
  status,
  estados,
  can,
}) {
  const { openForm, closeDialog } = useDialog();
  const rotas = ROTAS_POR_CONTEXTO[contexto];

  if (!rotas) {
    throw new Error(`Contexto de rotas do trabalho inválido: ${contexto}`);
  }

  const acaoTutor =
    status === estados.em_analise_tutor.value &&
    (can.aprovarComoTutor || can.solicitarCorrecaoComoTutor);
  const acaoCoordenacao =
    status === estados.em_analise_coordenacao.value &&
    (can.aprovarComoCoordenacao || can.solicitarCorrecaoComoCoordenacao);

  const confirmarDecisao = (tipo, comentario, ficheiroCorrecao, callbacks) => {
    const rota = rotas[tipo]?.url(params);
    const criarPayload = PAYLOADS_POR_ACCAO[tipo];

    if (!rota || !criarPayload) {
      throw new Error(`Acção de trabalho inválida: ${tipo}`);
    }

    const formData = new FormData();
    Object.entries(criarPayload(comentario)).forEach(([chave, valor]) => {
      formData.append(chave, valor);
    });

    if (ficheiroCorrecao) {
      formData.append('ficheiro', ficheiroCorrecao);
    }

    router.post(rota, formData, {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: callbacks.onSuccess,
      onError: callbacks.onError,
    });
  };

  const abrirModal = (tipo) => {
    const config = getModalDecisaoConfig(tipo);

    openForm({
      title: config.titulo,
      description: config.descricao,
      size: 'md',
      content: (
        <ModalDecisao
          action={tipo}
          onCancel={closeDialog}
          onConfirmar={(comentario, ficheiroCorrecao, callbacks) =>
            confirmarDecisao(tipo, comentario, ficheiroCorrecao, callbacks)
          }
          minimumCommentLength={10}
          validateOnSubmit
        />
      ),
    });
  };

  if (!acaoTutor && !acaoCoordenacao) {
    return null;
  }

  return (
    <CardContent className="space-y-2 p-3">
      {acaoTutor && can.solicitarCorrecaoComoTutor && (
        <Button
          type="button"
          variant="outline"
          className="w-full"
          onClick={() => abrirModal('correcaoTutor')}
        >
          Solicitar correcções
        </Button>
      )}

      {acaoTutor && can.aprovarComoTutor && (
        <Button
          type="button"
          className="w-full"
          onClick={() => abrirModal('aprovarTutor')}
        >
          Enviar à coordenação
        </Button>
      )}

      {acaoCoordenacao && can.solicitarCorrecaoComoCoordenacao && (
        <Button
          type="button"
          variant="outline"
          className="w-full"
          onClick={() => abrirModal('correcaoCoordenacao')}
        >
          Solicitar correcções
        </Button>
      )}

      {acaoCoordenacao && can.aprovarComoCoordenacao && (
        <Button
          type="button"
          className="w-full"
          onClick={() => abrirModal('aprovarCoordenacao')}
        >
          Aprovar trabalho
        </Button>
      )}
    </CardContent>
  );
}
