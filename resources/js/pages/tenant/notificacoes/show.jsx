import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

import {
  Breadcrumb,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbList,
  BreadcrumbPage,
  BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';

import { NotificacaoItem } from '@/components/notificacao-item';

import {
  index,
  aprovarTutela,
  rejeitarTutela,
} from '@/actions/App/Http/Controllers/Tenant/NotificacaoController';
import { setMobileHeader } from '@/utils/mobile-header';

// ============================================================
// CAMPOS TÉCNICOS QUE NÃO DEVEM SER APRESENTADOS
// ============================================================

const CAMPOS_OCULTOS = new Set([
  'tipo',
  'titulo',
  'mensagem',
  'intro',
  'linhas',
  'diretrizes',
  'fecho',
  'assinatura',
  'url',
  'comentario',
  'data',
  'dados',
  'prazos',
  'grupo_pap_id',
  'troca_tutela_final',
  'curso_tutelado_shared_id',
  'curso_tutelado_shared_anterior_id',
  'tenant_tutor_anterior_id',
  'tenant_tutelado_id',
  'resultado',
]);

// ============================================================
// LABELS DOS CAMPOS
// ============================================================

const LABELS = {
  prazo_titulo: 'Prazo',
  titulo: 'Título',
  disciplina: 'Disciplina',
  classe: 'Classe',
  turma: 'Turma',
  versao: 'Versão',
  professor_nome: 'Professor',
  motivo: 'Motivo da justificativa',
  parecer_diretor: 'Parecer do diretor',
  estado: 'Estado',
  estado_label: 'Estado',
  status_label: 'Estado',
  data_limite: 'Data limite',
  data_submissao: 'Data da submissão',
  nova_data_limite: 'Nova data limite',
  periodo: 'Período',
  valor_total: 'Valor total',
  meses: 'Meses em atraso',
  submissao_id: 'Submissão',
  justificativa_id: 'Justificativa',
  prazo_id: 'Prazo',
  observacao: 'Observação',
  total: 'Total de atribuições',
  total_professores: 'Total de professores',
  submeteram: 'Atribuições submetidas',
  nao_submeteram: 'Atribuições não submetidas',
  justificaram: 'Atribuições com justificação',
};

function labelDe(key) {
  return (
    LABELS[key] ??
    key.replaceAll('_', ' ').replace(/\b\w/g, (c) => c.toUpperCase())
  );
}

// ============================================================
// FUNÇÕES AUXILIARES
// ============================================================

function numero(valor) {
  const resultado = Number(valor ?? 0);
  return Number.isFinite(resultado) ? resultado : 0;
}

function formatarPercentagem(valor) {
  return `${numero(valor).toLocaleString('pt-PT', {
    maximumFractionDigits: 1,
  })}%`;
}

function taxaSubmissao(submeteram, total) {
  if (total <= 0) return 0;
  return (submeteram / total) * 100;
}

// ============================================================
// VERIFICAÇÃO DOS CAMPOS GENÉRICOS
// ============================================================

function deveMostrar(key, value) {
  if (/_id$/.test(key)) return false;
  if (CAMPOS_OCULTOS.has(key)) return false;
  if (value === null || value === undefined || value === '') return false;

  if (typeof value === 'object' && !Array.isArray(value)) {
    return key === 'stats';
  }

  if (
    Array.isArray(value) &&
    value.some((item) => item !== null && typeof item === 'object')
  ) {
    return false;
  }

  if (Array.isArray(value) && value.length === 0) return false;

  return true;
}

// ============================================================
// RENDERIZAÇÃO SEGURA DOS VALORES
// ============================================================

function renderValor(value) {
  if (value === null || value === undefined || value === '') return null;

  if (Array.isArray(value)) {
    if (value.every((item) => item === null || typeof item !== 'object')) {
      return value.filter(Boolean).join(', ');
    }
    return null;
  }

  if (typeof value === 'object') return null;
  if (typeof value === 'boolean') return value ? 'Sim' : 'Não';

  return String(value);
}

// ============================================================
// LISTA DE CAMPOS (sem bordas de "card")
// ============================================================

// ============================================================
// GRELHA DE CAMPOS — compacto (2/3 colunas)
// ============================================================

function GridCampos({ dados }) {
  const camposVisiveis = Object.entries(dados).filter(([key, value]) =>
    deveMostrar(key, value),
  );

  if (camposVisiveis.length === 0) return null;

  // Separar stats dos campos normais
  const stats = dados.stats;
  const camposNormais = camposVisiveis.filter(([key]) => key !== 'stats');

  return (
    <div className="space-y-4">
      {camposNormais.length > 0 && (
        <dl className="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3">
          {camposNormais.map(([key, value]) => {
            const conteudo = renderValor(value);
            if (conteudo === null) return null;

            // Campos longos ocupam a linha toda
            const ocupaTudo =
              typeof conteudo === 'string' && conteudo.length > 40;

            return (
              <div
                key={key}
                className={ocupaTudo ? 'col-span-2 sm:col-span-3' : ''}
              >
                <dt className="text-[10px] font-medium tracking-wide text-muted-foreground uppercase">
                  {labelDe(key)}
                </dt>
                <dd className="mt-0.5 text-sm leading-snug break-words whitespace-pre-line">
                  {conteudo}
                </dd>
              </div>
            );
          })}
        </dl>
      )}

      {stats && (
        <div className="border-t pt-4">
          <EstatisticasPrazo stats={stats} />
        </div>
      )}
    </div>
  );
}

// ============================================================
// ESTATÍSTICAS (grid simples, sem card)
// ============================================================

function EstatisticasPrazo({ stats }) {
  if (!stats || typeof stats !== 'object') return null;

  const indicadores = [
    { key: 'total', label: 'Total de atribuições' },
    { key: 'submeteram', label: 'Submeteram' },
    { key: 'nao_submeteram', label: 'Não submeteram' },
    { key: 'justificaram', label: 'Com justificação' },
  ];

  return (
    <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
      {indicadores.map(({ key, label }) => (
        <div key={key}>
          <p className="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
            {label}
          </p>
          <p className="mt-1 text-xl font-semibold tabular-nums">
            {stats[key] ?? 0}
          </p>
        </div>
      ))}
    </div>
  );
}

// ============================================================
// INDICADOR SIMPLES (sem card)
// ============================================================

function Indicador({ titulo, valor, descricao }) {
  return (
    <div>
      <p className="text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
        {titulo}
      </p>
      <p className="mt-1 text-2xl font-bold tabular-nums">{valor}</p>
      {descricao && (
        <p className="mt-1 text-xs text-muted-foreground">{descricao}</p>
      )}
    </div>
  );
}

// ============================================================
// RELATÓRIO CONSOLIDADO — APENAS RESUMO
// ============================================================

function RelatorioPrazosExpirados({ dados }) {
  const prazos = Array.isArray(dados.prazos) ? dados.prazos : [];
  const totais = dados.totais ?? {};

  const total = numero(totais.total);
  const submeteram = numero(totais.submeteram);
  const naoSubmeteram = numero(totais.nao_submeteram);
  const justificaram = numero(totais.justificaram);

  const taxa =
    dados.taxa_cumprimento !== undefined
      ? numero(dados.taxa_cumprimento)
      : taxaSubmissao(submeteram, total);

  return (
    <section className="space-y-6">
      {/* RESUMO GERAL */}
      <div>
        <h2 className="text-base font-semibold">Resumo geral</h2>
        <p className="mt-1 text-sm text-muted-foreground">
          Resultado consolidado de todos os prazos de prova expirados.
        </p>
      </div>

      <div className="grid grid-cols-2 gap-4 sm:grid-cols-3">
        <Indicador
          titulo="Prazos expirados"
          valor={dados.total_prazos ?? prazos.length}
        />
        <Indicador titulo="Total de atribuições" valor={total} />
        <Indicador titulo="Atribuições submetidas" valor={submeteram} />
        <Indicador
          titulo="Atribuições não submetidas"
          valor={naoSubmeteram}
        />
        <Indicador titulo="Com justificação" valor={justificaram} />
        <Indicador
          titulo="Taxa de submissão"
          valor={formatarPercentagem(taxa)}
        />
      </div>

      {/* TAXA COM BARRA */}
      <div className="space-y-2 border-t pt-4">
        <div className="flex items-center justify-between gap-3">
          <p className="text-sm font-medium">Taxa geral de submissão</p>
          <p className="text-sm font-semibold tabular-nums">
            {formatarPercentagem(taxa)}
          </p>
        </div>

        <div
          className="h-2 w-full overflow-hidden bg-muted"
          role="progressbar"
          aria-valuenow={Math.min(100, Math.max(0, taxa))}
          aria-valuemin={0}
          aria-valuemax={100}
          aria-label="Taxa geral de submissão"
        >
          <div
            className="h-full bg-foreground transition-all"
            style={{ width: `${Math.min(100, Math.max(0, taxa))}%` }}
          />
        </div>

        <p className="text-xs text-muted-foreground">
          {submeteram} submetidas e {naoSubmeteram} não submetidas em {total}{' '}
          atribuições.
        </p>
      </div>
    </section>
  );
}

// ============================================================
// PÁGINA PRINCIPAL
// ============================================================

export default function Show({ notificacao }) {
  const [decidido, setDecidido] = useState(false);

  const dados = notificacao.dados ?? notificacao.data ?? {};
  const tipo = notificacao.tipo ?? dados.tipo ?? 'geral';

  const isRelatorioPrazos = tipo === 'prazos_expirados_relatorio';

  const isFormalPrazo = Boolean(
    dados.intro || dados.linhas || dados.diretrizes || dados.fecho,
  );

  // ==========================================================
  // NOTIFICAÇÕES DE TUTELA
  // ==========================================================

  const tiposTutela = [
    'solicitacao_tutela',
    'troca_tutela',
    'conversao_tutela_propria',
    'conversao_tutela_propria_pendente',
    'troca_tutela_rejeitada',
    'troca_tutela_resultado',
    'conversao_tutela_propria_resultado',
  ];

  const tiposQuePodemSerDecididos = [
    'solicitacao_tutela',
    'troca_tutela',
    'conversao_tutela_propria',
  ];

  const isTutelaAction = tiposTutela.includes(tipo);
  const podeDecidirTipo = tiposQuePodemSerDecididos.includes(tipo);
  const temReferenciaCentral = Boolean(dados.curso_tutelado_shared_id);

  const status = dados.status ?? 'pendente';
  const isPendente = ['pendente', 'pendente_troca'].includes(status);

  const podeDecidir =
    podeDecidirTipo && temReferenciaCentral && isPendente && !decidido;

  const isTrocaTutela = tipo === 'troca_tutela';

  // ==========================================================
  // ESTADOS DE TUTELA
  // ==========================================================

  const statusConfig = {
    pendente: { label: 'Pendente', variant: 'outline' },
    pendente_troca: {
      label: 'Pendente de aprovação da instituição atual',
      variant: 'outline',
    },
    activo: { label: 'Aprovada', variant: 'secondary' },
    aprovada: { label: 'Aprovada', variant: 'secondary' },
    aprovada_instituicao_anterior: {
      label: 'Aprovada pela instituição anterior',
      variant: 'secondary',
    },
    troca_tutela_rejeitada: {
      label: 'Troca rejeitada',
      variant: 'outline',
    },
    rejeitado: { label: 'Rejeitada', variant: 'outline' },
    rejeitada: { label: 'Rejeitada', variant: 'outline' },
    encerrado: { label: 'Encerrada', variant: 'outline' },
    conversao_tutela_propria_resultado: {
      label: 'Conversão decidida',
      variant: 'secondary',
    },
  };

  const statusAtual = statusConfig[status] ?? {
    label: 'Pendente',
    variant: 'outline',
  };

  // ==========================================================
  // TÍTULO E MENSAGEM
  // ==========================================================

  const titulo = notificacao.titulo ?? dados.titulo ?? 'Notificação';
  const mensagem = notificacao.mensagem ?? dados.mensagem ?? '';

  // ==========================================================
  // RENDERIZAÇÃO
  // ==========================================================

  setMobileHeader({
    title: notificacao.titulo ?? 'Notificação',
    backUrl: index().url,
  });
  return (
    <>
      <Head title={titulo} />

      <div className="mx-auto w-full max-w-4xl space-y-6 p-4 sm:p-6">
        {/* ─── Cabeçalho ───────────────────────────────── */}
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div className="min-w-0">
            <Breadcrumb>
              <BreadcrumbList className="flex-wrap">
                <BreadcrumbItem className="min-w-0">
                  <BreadcrumbLink asChild>
                    <Link
                      href={index().url}
                      className="line-clamp-2 text-sm font-semibold text-primary"
                    >
                      Notificações
                    </Link>
                  </BreadcrumbLink>
                </BreadcrumbItem>

                <BreadcrumbSeparator />

                <BreadcrumbItem className="min-w-0">
                  <BreadcrumbPage className="line-clamp-2 text-sm font-semibold text-secondary">
                    Detalhe
                  </BreadcrumbPage>
                </BreadcrumbItem>
              </BreadcrumbList>
            </Breadcrumb>

            <p className="mt-1 text-sm text-muted-foreground">
              {notificacao.criada_em ?? '—'}
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            {notificacao.lida && (
              <Badge variant="outline" className="text-[10px]">
                Lida
              </Badge>
            )}

            {isTutelaAction && (
              <Badge variant={statusAtual.variant} className="text-[10px]">
                {statusAtual.label}
              </Badge>
            )}

            {isRelatorioPrazos && (
              <Badge variant="outline" className="text-[10px]">
                Relatório consolidado
              </Badge>
            )}

            <Button variant="outline" size="sm" asChild>
              <Link href={index().url}>Voltar</Link>
            </Button>
          </div>
        </div>

        {/* ─── Título + mensagem ───────────────────────── */}
        <div className="space-y-2 border-b pb-4">
          <h1 className="text-xl font-semibold leading-snug break-words">
            {titulo}
          </h1>
          {mensagem && (
            <p className="text-sm leading-relaxed break-words whitespace-pre-line text-muted-foreground">
              {mensagem}
            </p>
          )}
        </div>

        {/* ─── Conteúdo específico por tipo ────────────── */}
        {isRelatorioPrazos ? (
          <RelatorioPrazosExpirados dados={dados} />
        ) : isFormalPrazo ? (
          <NotificacaoItem
            notificacao={{ ...notificacao, data: dados }}
            variant="full"
            onClick={() => {}}
          />
        ) : (
          <div className="space-y-4">
           <GridCampos dados={dados} />

            {/* Ações de tutela */}
            {podeDecidir && (
              <div className="flex flex-wrap gap-2 border-t pt-4">
                <Button
                  type="button"
                  disabled={decidido}
                  onClick={() => {
                    setDecidido(true);
                    router.post(aprovarTutela(notificacao.id).url);
                  }}
                >
                  {isTrocaTutela
                    ? 'Aprovar troca de tutela'
                    : 'Aprovar tutela'}
                </Button>
                <Button
                  type="button"
                  variant="outline"
                  disabled={decidido}
                  onClick={() => {
                    setDecidido(true);
                    router.post(rejeitarTutela(notificacao.id).url);
                  }}
                >
                  {isTrocaTutela
                    ? 'Rejeitar troca'
                    : 'Rejeitar solicitação'}
                </Button>
              </div>
            )}
          </div>
        )}
      </div>
    </>
  );
}