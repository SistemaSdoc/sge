<?php

namespace App\Services\Tenant;

use App\Models\Central\CursoTuteladoShared;
use App\Models\Tenant\SubmissaoProva;
use App\Models\Tenant\User;
use App\Notifications\PropinaEmAtrasoNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class NotificacaoService
{
    public function __construct(
        private readonly VerificadorPropinaService $verificador,
    ) {}

    public function pagina(User $user): LengthAwarePaginator
    {
        $this->limparNotificacoesResolvidas($user);

        return $user->notifications()
            ->latest()
            ->paginate(20);
    }

    /** @return Collection<int, DatabaseNotification> */
    public function sino(User $user): Collection
    {
        $this->limparNotificacoesResolvidas($user);

        return $user->notifications()
            ->latest()
            ->limit(20)
            ->get();
    }

    public function naoLidas(User $user): int
    {
        return $user->unreadNotifications()->count();
    }

    /**
     * Formata uma notificação para apresentação em listas.
     */
    public function formatarNotificacao(DatabaseNotification $notificacao): array
    {
        $data = $this->obterDados($notificacao);

        $tipo = $data['tipo'] ?? 'geral';

        $detalhes = $this->detalhesPorTipo($tipo, $data);

        $base = [
            'id' => $notificacao->id,
            'tipo' => $tipo,
            'titulo' => $detalhes['titulo'] ?? $data['titulo'] ?? 'Notificação',
            'mensagem' => $detalhes['mensagem'] ?? $data['mensagem'] ?? '',
            'lida' => $notificacao->read_at !== null,
            'criada_em' => $notificacao->created_at?->diffForHumans() ?? '',
            'url' => $detalhes['url'] ?? $data['url'] ?? null,
        ];

        return array_merge($base, $detalhes);
    }

    /**
     * Serializa uma notificação para o frontend.
     *
     * Quando $detalhada = true, devolve todos os dados
     * originais e os detalhes formatados por tipo.
     */
    public function serializar(
        DatabaseNotification $notification,
        bool $detalhada = false,
    ): array {
        $data = $this->obterDados($notification);

        if (($data['tipo'] ?? null) === 'submissao_avaliada') {
            $data = $this->completarDadosSubmissaoAvaliada($data);
        }

        $tipo = $data['tipo'] ?? null;

        $centralConnection = config(
            'tenancy.database.central_connection',
            config('database.default'),
        );

        /*
         * Recuperar a referência central quando necessário.
         */
        if (
            in_array(
                $tipo,
                [
                    'solicitacao_tutela',
                    'troca_tutela',
                    'conversao_tutela_propria',
                ],
                true,
            )
            && empty($data['curso_tutelado_shared_id'])
        ) {
            $resolvedSharedId = $this->resolverSharedIdDaNotificacao(
                $notification,
                $centralConnection,
            );

            if ($resolvedSharedId) {
                $data['curso_tutelado_shared_id'] = $resolvedSharedId;
            }
        }

        /*
         * Actualizar o estado da solicitação de tutela.
         */
        if (
            $tipo === 'solicitacao_tutela'
            && ! empty($data['curso_tutelado_shared_id'])
        ) {
            $data['status'] = CursoTuteladoShared::on($centralConnection)
                ->whereKey($data['curso_tutelado_shared_id'])
                ->value('status');
        }

        /*
         * Actualizar o estado da troca de tutela.
         */
        if ($tipo === 'troca_tutela' && ! isset($data['status'])) {
            $data['status'] = ! empty($data['curso_tutelado_shared_id'])
                ? CursoTuteladoShared::on($centralConnection)
                    ->whereKey($data['curso_tutelado_shared_id'])
                    ->value('status')
                : 'pendente_troca';
        }

        /*
         * Normalizar o tipo de conversão pendente.
         */
        if (
            $tipo === 'conversao_tutela_propria_resultado'
            && ($data['resultado'] ?? null) === 'pendente'
        ) {
            $data['tipo'] = 'conversao_tutela_propria_pendente';
        }

        /*
         * Gerar os detalhes usando os dados reais,
         * antes de aplicar o estado padrão.
         */
        $tipoFinal = $data['tipo'] ?? 'geral';

        $detalhes = $this->detalhesPorTipo($tipoFinal, $data);

        /*
         * Manter o estado padrão usado pelas notificações
         * de tutela, sem interferir nas notificações de prova.
         */
        if (
            in_array(
                $tipoFinal,
                [
                    'solicitacao_tutela',
                    'troca_tutela',
                    'conversao_tutela_propria',
                    'conversao_tutela_propria_pendente',
                ],
                true,
            )
        ) {
            $data['status'] ??= 'pendente';
        }

        /*
         * Juntar dados originais e detalhes formatados.
         * Os campos formatados têm prioridade.
         */
        $dadosCompletos = array_merge($data, $detalhes);

        return [
            'id' => $notification->id,
            'tipo' => $tipoFinal,
            'titulo' => $detalhes['titulo']
                ?? $data['titulo']
                ?? 'Notificação',
            'mensagem' => $detalhes['mensagem']
                ?? $data['mensagem']
                ?? '',
            'dados' => $detalhada ? $dadosCompletos : [],
            'lida' => $notification->read_at !== null,
            'criada_em' => $notification->created_at?->diffForHumans() ?? '',
            'criada_em_iso' => $notification->created_at?->toISOString(),
            'url' => $detalhes['url'] ?? $data['url'] ?? null,
        ];
    }

    private function completarDadosSubmissaoAvaliada(array $data): array
    {
        $disciplinaEmFalta = blank($data['disciplina'] ?? null)
            || $data['disciplina'] === 'Não identificada';
        $classeEmFalta = blank($data['classe'] ?? null)
            || $data['classe'] === 'Não identificada';

        if (
            empty($data['submissao_id'])
            || (! $disciplinaEmFalta && ! $classeEmFalta)
        ) {
            return $data;
        }

        $submissao = SubmissaoProva::query()
            ->with([
                'disciplina',
                'classe',
                'prazo.disciplina',
                'prazo.classe',
                'turma.cursoClasseTurno.cursoClasse.classe',
            ])
            ->find($data['submissao_id']);

        if (! $submissao) {
            return $data;
        }

        if ($disciplinaEmFalta) {
            $disciplina = $submissao->disciplina?->nome
                ?? $submissao->prazo?->disciplina?->nome;

            if (blank($disciplina)) {
                $disciplinas = app(ProvaService::class)
                    ->mapearDisciplinasPorSubmissao(collect([$submissao]))[$submissao->id] ?? [];
                $disciplina = implode(', ', $disciplinas);
            }

            if (filled($disciplina)) {
                $data['disciplina'] = $disciplina;
            }
        }

        if ($classeEmFalta) {
            $classe = $submissao->classe?->nome
                ?? $submissao->turma?->cursoClasseTurno?->cursoClasse?->classe?->nome
                ?? $submissao->prazo?->classe?->nome;

            if (filled($classe)) {
                $data['classe'] = $classe;
            }
        }

        $data['mensagem'] = null;

        return $data;
    }

    /**
     * Obtém os dados guardados na notificação.
     */
    private function obterDados(DatabaseNotification $notification): array
    {
        $data = $notification->data;

        if (is_string($data)) {
            $data = json_decode($data, true) ?? [];
        }

        return is_array($data) ? $data : [];
    }

    public function resolverSharedIdDaNotificacao(
        DatabaseNotification $notification,
        string $centralConnection,
    ): ?string {
        $data = $this->obterDados($notification);

        return CursoTuteladoShared::on($centralConnection)
            ->where('curso_nome', $data['curso_nome'] ?? '')
            ->where(
                'tenant_tutor_id',
                (string) tenancy()->tenant->getTenantKey(),
            )
            ->latest('updated_at')
            ->value('id');
    }

    /**
     * Constrói os detalhes de apresentação de cada tipo.
     */
    private function detalhesPorTipo(string $tipo, array $data): array
    {
        return match ($tipo) {
            'criado' => [
                'titulo' => 'Novo prazo de prova',
                'mensagem' => ($data['titulo'] ?? 'Novo prazo')
                    .' — '.($data['disciplina'] ?? 'Todas')
                    .' ('.($data['classe'] ?? 'Todas').')',

                'prazo_id' => $data['prazo_id'] ?? null,
                'prazo_titulo' => $data['titulo'] ?? null,
                'disciplina' => $data['disciplina'] ?? null,
                'classe' => $data['classe'] ?? null,
                'data_limite' => $data['data_limite'] ?? null,
                'periodo' => $data['periodo'] ?? null,
            ],

            'prorrogado' => [
                'titulo' => 'Prazo prorrogado',
                'mensagem' => 'A data limite foi actualizada para '
                    .($data['data_limite'] ?? 'uma nova data').'.',

                'prazo_id' => $data['prazo_id'] ?? null,
                'prazo_titulo' => $data['titulo'] ?? null,
                'disciplina' => $data['disciplina'] ?? null,
                'classe' => $data['classe'] ?? null,
                'data_limite' => $data['data_limite'] ?? null,
            ],

            'a_expirar' => [
                'titulo' => 'Prazo a expirar',
                'mensagem' => 'Faltam menos de 30 minutos para o prazo terminar.',

                'prazo_id' => $data['prazo_id'] ?? null,
                'prazo_titulo' => $data['titulo'] ?? null,
                'disciplina' => $data['disciplina'] ?? null,
                'classe' => $data['classe'] ?? null,
                'data_limite' => $data['data_limite'] ?? null,
            ],

            'expirado' => [
                'titulo' => 'Prazo expirado',
                'mensagem' => 'O prazo já não aceita submissões.',

                'prazo_id' => $data['prazo_id'] ?? null,
                'prazo_titulo' => $data['titulo'] ?? null,
                'disciplina' => $data['disciplina'] ?? null,
                'classe' => $data['classe'] ?? null,
                'data_limite' => $data['data_limite'] ?? null,
            ],

            'fechado' => [
                'titulo' => 'Prazo encerrado',
                'mensagem' => 'O prazo foi encerrado manualmente pelo diretor.',

                'prazo_id' => $data['prazo_id'] ?? null,
                'prazo_titulo' => $data['titulo'] ?? null,
                'disciplina' => $data['disciplina'] ?? null,
                'classe' => $data['classe'] ?? null,
                'data_limite' => $data['data_limite'] ?? null,
            ],

            'justificativa_avaliada' => [
                'titulo' => ($data['status'] ?? null) === 'aceita'
                    ? 'Justificativa aceite'
                    : 'Justificativa recusada',

                'mensagem' => 'A sua justificativa para "'
                    .($data['prazo_titulo'] ?? 'prazo não identificado')
                    .'" foi '
                    .($data['status_label'] ?? $data['status'] ?? 'avaliada')
                    .'.',

                'justificativa_id' => $data['justificativa_id'] ?? null,
                'prazo_id' => $data['prazo_id'] ?? null,
                'prazo_titulo' => $data['prazo_titulo'] ?? null,
                'professor_nome' => $data['professor_nome'] ?? null,
                'disciplina' => $data['disciplina'] ?? null,
                'classe' => $data['classe'] ?? null,
                'turma' => $data['turma'] ?? null,
                'status' => $data['status'] ?? null,
                'status_label' => $data['status_label'] ?? null,
                'parecer_diretor' => $data['parecer_diretor'] ?? null,
                'nova_data_limite' => $data['nova_data_limite'] ?? null,
            ],

            'submissao_avaliada' => [
                'titulo' => ($data['estado'] ?? null) === 'aprovado'
                    ? 'Submissão aprovada'
                    : 'Submissão rejeitada',

                'mensagem' => $this->mensagemSubmissaoAvaliada($data),

                'submissao_id' => $data['submissao_id'] ?? null,
                'prazo_id' => $data['prazo_id'] ?? null,
                'prazo_titulo' => $data['prazo_titulo'] ?? null,
                'professor_nome' => $data['professor_nome'] ?? null,
                'estado' => $data['estado'] ?? null,
                'estado_label' => $data['estado_label'] ?? null,
                'parecer_diretor' => $data['parecer_diretor'] ?? null,
                'versao' => $data['versao'] ?? null,
                'turma' => $data['turma'] ?? null,
                'disciplina' => $data['disciplina'] ?? null,
                'classe' => $data['classe'] ?? null,
                'data_submissao' => $data['data_submissao'] ?? null,
                'data_avaliacao' => $data['data_avaliacao'] ?? null,
                'comentario_professor' => $data['comentario_professor'] ?? null,
            ],

            /*
             * O cálculo das estatísticas não é feito aqui.
             * São apresentados os valores já recebidos no payload.
             */
            'prazo_expirado' => [
                'titulo' => 'Prazo expirado',

                'mensagem' => ($data['titulo'] ?? 'Prazo de prova')
                    .' — '.($data['submeteram'] ?? 0)
                    .'/'.($data['total_professores'] ?? 0)
                    .' professores submeteram.',

                'prazo_id' => $data['prazo_id'] ?? null,
                'prazo_titulo' => $data['titulo'] ?? null,
                'disciplina' => $data['disciplina'] ?? null,
                'classe' => $data['classe'] ?? null,
                'turma' => $data['turma'] ?? null,
                'data_limite' => $data['data_limite'] ?? null,

                'stats' => [
                    'total' => $data['total_professores'] ?? 0,
                    'submeteram' => $data['submeteram'] ?? 0,
                    'nao_submeteram' => $data['nao_submeteram'] ?? 0,
                    'justificaram' => $data['justificaram'] ?? 0,
                ],
            ],

            'justificativa_enviada' => [
                'titulo' => 'Nova justificativa recebida',

                'mensagem' => ($data['professor_nome'] ?? 'Professor')
                    .' enviou uma justificativa para "'
                    .($data['prazo_titulo'] ?? 'prazo não identificado')
                    .'".',

                'justificativa_id' => $data['justificativa_id'] ?? null,
                'prazo_id' => $data['prazo_id'] ?? null,
                'prazo_titulo' => $data['prazo_titulo'] ?? null,
                'professor_nome' => $data['professor_nome'] ?? null,
                'disciplina' => $data['disciplina'] ?? null,
                'classe' => $data['classe'] ?? null,
                'turma' => $data['turma'] ?? null,
                'motivo' => $data['motivo'] ?? null,
                'data_submissao' => $data['data_submissao'] ?? null,
                'data_limite' => $data['data_limite'] ?? null,
            ],

            'nova_submissao' => [
                'titulo' => 'Nova submissão recebida',

                'mensagem' => ($data['professor_nome'] ?? 'Professor')
                    .' submeteu a prova "'
                    .($data['prazo_titulo'] ?? 'prazo não identificado')
                    .'".',

                'submissao_id' => $data['submissao_id'] ?? null,
                'prazo_id' => $data['prazo_id'] ?? null,
                'prazo_titulo' => $data['prazo_titulo'] ?? null,
                'professor_nome' => $data['professor_nome'] ?? null,
                'disciplina' => $data['disciplina'] ?? null,
                'classe' => $data['classe'] ?? null,
                'turma' => $data['turma'] ?? null,
                'versao' => $data['versao'] ?? null,
                'data_submissao' => $data['data_submissao'] ?? null,
                'observacao' => $data['observacao'] ?? null,
            ],

            'propina_atraso' => [
                'titulo' => 'Propina em atraso',
                'mensagem' => 'Tem propinas em atraso. Regularize para continuar a aceder.',
                'meses' => $data['meses'] ?? [],
                'valor_total' => $data['valor_total'] ?? null,
            ],

            'perfil_incompleto' => [
                'titulo' => 'Alerta! Complete o seu perfil',
                'mensagem' => 'O seu acesso está limitado. Preencha os dados obrigatórios para continuar.',
                'url' => '/dashboard/settings/profile',
            ],

            default => [
                'titulo' => $data['titulo'] ?? 'Notificação',
                'mensagem' => $data['mensagem'] ?? '',
            ],
        };
    }

    private function mensagemSubmissaoAvaliada(array $data): string
    {
        $mensagem = $data['mensagem'] ?? (
            ($data['estado'] ?? null) === 'aprovado'
                ? 'A sua submissão para "'.($data['prazo_titulo'] ?? 'Prazo de prova').'" foi aprovada.'
                : 'A sua submissão para "'.($data['prazo_titulo'] ?? 'Prazo de prova').'" foi rejeitada. Consulte o parecer do director.'
        );

        if (str_contains($mensagem, 'Disciplina:')) {
            return $mensagem;
        }

        if (array_intersect(['disciplina', 'classe', 'turma'], array_keys($data)) === []) {
            return $mensagem;
        }

        return rtrim($mensagem).' Disciplina: '.($data['disciplina'] ?? 'Não identificada')
            .'; Classe: '.($data['classe'] ?? 'Não identificada')
            .'; Turma: '.($data['turma'] ?? 'Não identificada').'.';
    }

    private function limparNotificacoesResolvidas(User $user): void
    {
        $aluno = $user->aluno;

        if (! $aluno) {
            return;
        }

        $pendenciasAtuais = $this->verificador->pendenciasDoAluno($aluno);

        $assinaturaAtual = md5(
            count($pendenciasAtuais)
                .'-'
                .collect($pendenciasAtuais)->sum('valor'),
        );

        $notificacoesPropina = $user->notifications()
            ->where('type', PropinaEmAtrasoNotification::class)
            ->get();

        foreach ($notificacoesPropina as $notificacao) {
            $assinaturaNotificacao = $notificacao->data['assinatura'] ?? null;

            $resolvida = empty($pendenciasAtuais)
                || $assinaturaNotificacao !== $assinaturaAtual;

            if ($resolvida) {
                Log::debug(
                    '[NotificacaoService] a apagar notificação resolvida',
                    [
                        'user_id' => $user->id,
                        'notificacao_id' => $notificacao->id,
                        'assinatura_notificacao' => $assinaturaNotificacao,
                        'assinatura_atual' => $assinaturaAtual,
                    ],
                );

                $notificacao->delete();
            }
        }
    }
}
