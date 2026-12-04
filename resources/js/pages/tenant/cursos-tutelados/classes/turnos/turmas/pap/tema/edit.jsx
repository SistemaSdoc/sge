import { useForm, usePage } from '@inertiajs/react';

import { store as reenviarTemaColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Coordenacao/ReenviarTemaPapController';
import { update as atualizarTemaColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/TemaPapController';
import { store as reenviarTemaInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Coordenacao/ReenviarTemaPapController';
import { update as atualizarTemaInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/TemaPapController';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { getStatusOption } from '@/pages/tenant/pap/config/get-status-option';
import { TemaForm } from './components/tema-form';
import PapGroupLayout from '@/layouts/pap-group/index';
import { show as mobileHeaderPapShow } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas/pap';
import { setMobileHeader } from '@/utils/mobile-header';

const STATUS_CONFIG = {
  reprovado: {
    titulo: 'Enviar Nova Proposta de Tema',
    descricao:
      'Defina a nova proposta de tema do grupo e complete os dados para submeter novamente.',
    botaoReenviar: 'Enviar Proposta',
  },
  melhoria_solicitada: {
    titulo: 'Corrigir Proposta de Tema',
    descricao:
      'Actualize a proposta de acordo com as melhorias solicitadas e reenvie-a para análise.',
    botaoReenviar: 'Corrigir e Reenviar',
  },
  melhoria_solicitada_tutor: {
    titulo: 'Corrigir Proposta de Tema',
    descricao:
      'Actualize a proposta de acordo com as melhorias solicitadas e reenvie-a para análise.',
    botaoReenviar: 'Corrigir e Reenviar',
  },
  melhoria_solicitada_coordenacao: {
    titulo: 'Corrigir Proposta de Tema',
    descricao:
      'Actualize a proposta de acordo com as melhorias solicitadas e reenvie-a para análise.',
    botaoReenviar: 'Corrigir e Reenviar',
  },
};

const ROTAS_POR_CONTEXTO = {
  instituicao: {
    atualizar: atualizarTemaInstituicao,
    reenviar: reenviarTemaInstituicao,
  },
  colegio: {
    atualizar: atualizarTemaColegio,
    reenviar: reenviarTemaColegio,
  },
};

export default function Edit() {
  const {
    grupoPap,
    papStatuses,
    routeContext,
    routeParams,
    rotaAtualizar,
    rotaReenviar,
  } = usePage().props;

  const statusKey = getStatusOption(
    grupoPap?.status_aprovacao,
    papStatuses.tema,
    'melhoria_solicitada',
  ).key;

  const config = STATUS_CONFIG[statusKey] ?? STATUS_CONFIG.melhoria_solicitada;

  const rotas = ROTAS_POR_CONTEXTO[routeContext];

  const urlAtualizar = rotas ? rotas.atualizar.url(routeParams) : rotaAtualizar;

  const urlReenviar = rotas ? rotas.reenviar.url(routeParams) : rotaReenviar;

  const { data, setData, put, post, processing, errors } = useForm({
    tema_grupo: grupoPap?.tema_grupo ?? '',
    problema: grupoPap?.problema ?? '',
    objectivo_geral: grupoPap?.objectivo_geral ?? '',
    objectivos_especificos: grupoPap?.objectivos_especificos ?? '',
    estudo_caso: grupoPap?.estudo_caso ?? '',
  });

  if (!urlAtualizar || !urlReenviar) {
    throw new Error('As rotas para corrigir o tema PAP não foram fornecidas.');
  }

  const atualizar = (event) => {
    event.preventDefault();
    put(urlAtualizar);
  };

  const reenviar = () => {
    post(urlReenviar);
  };

  const mobileHeaderPage = usePage().props;

  setMobileHeader({
    title: 'Editar tema',
    backUrl: mobileHeaderPapShow.url(
      mobileHeaderPage.grupoPap?.id ??
        mobileHeaderPage.form?.grupoPap?.id ??
        mobileHeaderPage.params?.grupoPap ??
        mobileHeaderPage.grupo?.id,
    ),
  });
  return (
    <TemaForm
      title={config.titulo}
      description={config.descricao}
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      mode="edit"
      showStudyCase={routeContext === 'instituicao'}
      submitFn={atualizar}
      actions={
        <>
          <Field>
            <Button
              type="button"
              onClick={reenviar}
              disabled={processing}
              className="w-full hover:cursor-pointer"
            >
              {processing ? 'A processar...' : config.botaoReenviar}
            </Button>

            <Button
              type="submit"
              variant="outline"
              disabled={processing}
              className="w-full hover:cursor-pointer"
            >
              {processing ? 'A salvar rascunho...' : 'Salvar como rascunho'}
            </Button>
          </Field>
        </>
      }
    />
  );
}

Edit.layout = (props) => [
  PapGroupLayout,
  {
    grupo: {
      id: props?.grupoPap?.id,
      nome: props?.grupoPap?.nome_grupo,
      turma: props?.grupoPap?.turma
        ? { nome: props.grupoPap.turma.nome }
        : null,
    },
  },
];
