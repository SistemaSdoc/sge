<?php

namespace App\Traits;

use App\Models\Central\CursoTuteladoShared;
use App\Models\Central\Tenant;
use App\Models\Tenant\Aluno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\ElementoGrupoPap;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\User;
use App\Notifications\Pap\AlunoAdicionadoAoGrupoNotification;
use App\Notifications\Pap\AlunoRemovidoDoGrupoNotification;
use App\Notifications\Pap\CorrecaoSolicitadaNotification;
use App\Notifications\Pap\DataDefesaDefinidaNotification;
use App\Notifications\Pap\MelhoriasSolicitadasNotification;
use App\Notifications\Pap\NotaAtribuidaNotification;
use App\Notifications\Pap\TemaAprovadoNotification;
use App\Notifications\Pap\TemaReprovadoNotification;
use App\Notifications\Pap\TemaSubmetidoAoTutorNotification;
use App\Notifications\Pap\TemaSubmetidoConfirmacaoNotification;
use App\Notifications\Pap\TemaSubmetidoCoordenacaoNotification;
use App\Notifications\Pap\TemaValidadoPeloTutorNotification;
use App\Notifications\Pap\TrabalhoAprovadoNotification;
use App\Notifications\Pap\TrabalhoSubmetidoConfirmacaoNotification;
use App\Notifications\Pap\TrabalhoSubmetidoNotification;
use App\Services\Tenant\TenantUrlGenerator;
use Closure;
use Illuminate\Notifications\Notification as NotificationInstance;
use Illuminate\Support\Facades\Notification;
use LogicException;

trait NotificaGrupoPap
{
    /**
     * Notifica o tutor de que o tema do grupo foi submetido.
     */
    protected function notificarTemaSubmetidoAoTutor(GrupoPap $grupoPap): void
    {
        $tutor = $grupoPap->professor?->user;

        if ($tutor) {
            $tutor->notify(new TemaSubmetidoAoTutorNotification($grupoPap));
        }

        // Confirmação para os alunos
        $this->notificarTemaSubmetidoConfirmacaoAlunos($grupoPap);
    }

    /**
     * Envia aos alunos a confirmação da submissão do tema.
     */
    protected function notificarTemaSubmetidoConfirmacaoAlunos(GrupoPap $grupoPap): void
    {
        $utilizadores = $grupoPap->alunos->map->user->filter();

        if ($utilizadores->isNotEmpty()) {
            Notification::send(
                $utilizadores,
                new TemaSubmetidoConfirmacaoNotification($grupoPap)
            );
        }
    }

    /**
     * Notifica os coordenadores, alunos e tutor após a validação do tema.
     */
    protected function notificarTemaValidadoPeloTutor(GrupoPap $grupoPap): void
    {
        $notification = new TemaValidadoPeloTutorNotification($grupoPap);

        $grupoPap->loadMissing('turma.cursoClasseTurno.cursoClasse.cursoTutelado');

        $cursoTutelado = $grupoPap->turma
            ?->cursoClasseTurno
            ?->cursoClasse
            ?->cursoTutelado;

        $isTutelaExterna = $cursoTutelado?->tipo_tutela === 'externa'
            && $cursoTutelado?->curso_tutelado_shared_id;

        if ($isTutelaExterna) {
            // Só o instituto tutor recebe — o colégio não coordena
            $this->notificarCoordenadoresDoFluxo(
                $grupoPap,
                $notification,
                fn (Tenant $tenantTutor): NotificationInstance => new TemaValidadoPeloTutorNotification(
                    $grupoPap,
                    $this->urlGrupoPapNaTutora($grupoPap, $tenantTutor),
                ),
            );
        } else {
            $this->notificarCoordenadoresLocais($grupoPap, $notification);
            $this->notificarGrupoDisciplinar($grupoPap, $notification);
        }

        $alunos = $grupoPap->alunos->map->user->filter();
        $tutor = $grupoPap->professor?->user;
        $destinatarios = $alunos;

        if ($tutor) {
            $destinatarios = $destinatarios->push($tutor)->unique('id');
        }

        if ($destinatarios->isNotEmpty()) {
            Notification::send($destinatarios, new TemaSubmetidoCoordenacaoNotification($grupoPap));
        }
    }

    /**
     * Envia a notificação aos coordenadores do tenant local do curso.
     */
    protected function notificarCoordenadoresLocais(
        GrupoPap $grupoPap,
        NotificationInstance $notification,
    ): void {
        $grupoPap->loadMissing(
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao'
        );

        $cursoTutelado = $grupoPap->turma
            ?->cursoClasseTurno
            ?->cursoClasse
            ?->cursoTutelado;

        if (! $cursoTutelado) {
            return;
        }

        $coordenadores = $cursoTutelado->professores()
            ->where('coordenador', 1)
            ->with('user')
            ->get()
            ->map->user
            ->filter();

        Notification::send($coordenadores, $notification);
    }

    /**
     * Envia a notificação dentro do tenant que possui os destinatários.
     *
     * @param  (Closure(Tenant): NotificationInstance)|null  $notificationForTutor
     */
    protected function notificarCoordenadoresDoFluxo(
        GrupoPap $grupoPap,
        NotificationInstance $notification,
        ?Closure $notificationForTutor = null,
    ): void {
        $grupoPap->loadMissing(
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado.instituicaoCurso.instituicao'
        );

        $cursoTutelado = $grupoPap->turma
            ?->cursoClasseTurno
            ?->cursoClasse
            ?->cursoTutelado;

        if (! $cursoTutelado) {
            return;
        }

        if ($cursoTutelado->tipo_tutela !== 'externa' || ! $cursoTutelado->curso_tutelado_shared_id) {
            $coordenadores = $cursoTutelado->professores()
                ->where('coordenador', 1)
                ->with('user')
                ->get()
                ->map->user
                ->filter();

            Notification::send($coordenadores, $notification);
            $this->notificarGrupoDisciplinar($grupoPap, $notification);

            return;
        }

        $shared = CursoTuteladoShared::query()->find($cursoTutelado->curso_tutelado_shared_id);
        $tenantTutor = $shared ? Tenant::query()->find($shared->tenant_tutor_id) : null;

        if (! $shared || ! $tenantTutor) {
            return;
        }

        // Primeiro run: recolher IDs dos coordenadores
        $coordenadoresIds = [];
        $instituicaoTutoraId = null;

        $tenantTutor->run(function () use ($shared, &$coordenadoresIds, &$instituicaoTutoraId): void {
            $cursoTutor = CursoTutelado::query()
                ->whereHas(
                    'instituicaoCurso',
                    fn ($query) => $query->where('curso_id', $shared->curso_id)
                )
                ->first();

            $instituicaoTutoraId = $cursoTutor?->instituicao_tutora_id;
            $coordenadoresIds = $cursoTutor?->professores()
                ->where('coordenador', 1)
                ->with('user')
                ->get()
                ->pluck('user.id')
                ->filter()
                ->values()
                ->toArray() ?? [];
        });

        $tenantTutor->run(function () use (
            $coordenadoresIds,
            $instituicaoTutoraId,
            $notification,
            $notificationForTutor,
            $tenantTutor
        ): void {
            $coordenadores = User::query()->whereIn('id', $coordenadoresIds)->get();
            $membrosGrupoDisciplinar = $instituicaoTutoraId
                ? User::role(['Coordenador do Grupo Disciplinar', 'Membro do Grupo Disciplinar'])
                    ->where('instituicao_id', $instituicaoTutoraId)
                    ->get()
                : collect();

            $destinatarios = $coordenadores->merge($membrosGrupoDisciplinar)->unique('id');

            if ($destinatarios->isEmpty()) {
                return;
            }

            Notification::send(
                $destinatarios,
                $notificationForTutor
                    ? $notificationForTutor($tenantTutor)
                    : $notification,
            );
        });
    }

    protected function urlGrupoPapNaTutora(GrupoPap $grupoPap, Tenant $tenantTutor): string
    {
        $domain = $tenantTutor->domains()->value('domain');

        if (! $domain) {
            throw new LogicException("O tenant tutor [{$tenantTutor->getTenantKey()}] não tem domínio registado.");
        }

        $turma = $grupoPap->turma;
        $turno = $turma->cursoClasseTurno;
        $classe = $turno->cursoClasse;
        $cursoTutelado = $classe->cursoTutelado;
        $colegio = $cursoTutelado->instituicaoCurso->instituicao;

        return app(TenantUrlGenerator::class)->route(
            'tenant.dashboard.colegios.cursos.classes.turnos.turmas.pap.show',
            [
                'colegio' => $colegio->id,
                'cursoTutelado' => $cursoTutelado->id,
                'cursoClasse' => $classe->id,
                'cursoClasseTurno' => $turno->id,
                'turma' => $turma->id,
                'grupoPap' => $grupoPap->id,
            ],
            $domain,
        );
    }

    /**
     * Notifica os destinatários sobre a submissão de um trabalho PAP.
     */
    protected function notificarTrabalhoAosCoordenadores(GrupoPap $grupoPap): void
    {
        $notification = new TrabalhoSubmetidoNotification($grupoPap);

        // Carregar cursoTutelado para verificar o tipo de tutela
        $grupoPap->loadMissing(
            'turma.cursoClasseTurno.cursoClasse.cursoTutelado'
        );

        $cursoTutelado = $grupoPap->turma
            ?->cursoClasseTurno
            ?->cursoClasse
            ?->cursoTutelado;

        $isTutelaExterna = $cursoTutelado?->tipo_tutela === 'externa'
            && $cursoTutelado?->curso_tutelado_shared_id;

        if ($isTutelaExterna) {
            // Só o instituto tutor recebe — o colégio não tem papel na coordenação
            $this->notificarCoordenadoresDoFluxo(
                $grupoPap,
                $notification,
                fn (Tenant $tenantTutor): NotificationInstance => new TrabalhoSubmetidoNotification(
                    $grupoPap,
                    $this->urlGrupoPapNaTutora($grupoPap, $tenantTutor),
                ),
            );
        } else {
            // Auto-tutela: coordenadores locais
            $this->notificarCoordenadoresLocais($grupoPap, $notification);
            $this->notificarGrupoDisciplinar($grupoPap, $notification);
        }

        $alunos = $grupoPap->alunos->map->user->filter();
        $tutor = $grupoPap->professor?->user;
        $destinatarios = $alunos;

        if ($tutor) {
            $destinatarios = $destinatarios->push($tutor)->unique('id');
        }

        if ($destinatarios->isNotEmpty()) {
            Notification::send($destinatarios, new TrabalhoSubmetidoConfirmacaoNotification($grupoPap));
        }
    }

    protected function notificarGrupoDisciplinar(
        GrupoPap $grupoPap,
        NotificationInstance $notification,
    ): void {
        $utilizadores = User::role(['Coordenador do Grupo Disciplinar', 'Membro do Grupo Disciplinar'])
            ->where('instituicao_id', $grupoPap->instituicaoTutora()?->id)
            ->get();

        if ($utilizadores->isNotEmpty()) {
            Notification::send($utilizadores, $notification);
        }
    }

    /**
     * Informa alunos e tutor de que o tema foi aprovado.
     */
    protected function notificarTemaAprovado(GrupoPap $grupoPap): void
    {
        $utilizadores = $grupoPap->alunos->map->user->filter();

        // Tutor também recebe quando o tema é aprovado pela coordenação
        $tutor = $grupoPap->professor?->user;

        if ($tutor) {
            $utilizadores = $utilizadores->push($tutor)->unique('id');
        }

        Notification::send(
            $utilizadores,
            new TemaAprovadoNotification($grupoPap)
        );
    }

    /**
     * Informa os alunos de que o tema foi reprovado.
     */
    protected function notificarTemaReprovado(GrupoPap $grupoPap): void
    {
        $utilizadores = $grupoPap->alunos->map->user->filter();

        Notification::send(
            $utilizadores,
            new TemaReprovadoNotification($grupoPap)
        );
    }

    /**
     * Notifica os alunos e, quando aplicável, o tutor sobre melhorias solicitadas.
     */
    protected function notificarMelhoriasSolicitadas(
        GrupoPap $grupoPap,
        string $solicitadoPor
    ): void {
        $utilizadores = $grupoPap->alunos->map->user->filter();

        if ($solicitadoPor === 'coordenacao') {
            $tutor = $grupoPap->professor?->user;

            if ($tutor) {
                $utilizadores = $utilizadores->push($tutor)->unique('id');
            }
        }

        Notification::send(
            $utilizadores,
            new MelhoriasSolicitadasNotification($grupoPap, $solicitadoPor)
        );
    }

    /**
     * Informa alunos, jurados e tutor sobre a data de defesa definida.
     */
    protected function notificarDataDefesaDefinida(GrupoPap $grupoPap): void
    {
        $alunosUsers = $grupoPap->alunos->map->user->filter();

        $juradosUsers = $grupoPap->jurados->map->professor->map->user->filter();

        $tutor = $grupoPap->professor?->user;

        $destinatarios = $alunosUsers->merge($juradosUsers)->unique('id');

        if ($tutor) {
            $destinatarios = $destinatarios->push($tutor)->unique('id');
        }

        Notification::send(
            $destinatarios,
            new DataDefesaDefinidaNotification($grupoPap)
        );
    }

    /**
     * Notifica os revisores sobre a submissão de um trabalho.
     */
    protected function notificarTrabalhoSubmetido(
        GrupoPap $grupoPap,
        $revisores
    ): void {
        Notification::send(
            $revisores,
            new TrabalhoSubmetidoNotification($grupoPap)
        );
    }

    /**
     * Informa os alunos e, quando aplicável, o tutor sobre uma correção solicitada.
     */
    protected function notificarCorrecaoSolicitada(
        GrupoPap $grupoPap,
        string $comentario,
        string $solicitadoPor = 'tutor'
    ): void {
        $utilizadores = $grupoPap->alunos->map->user->filter();

        if ($solicitadoPor === 'coordenacao') {
            $tutor = $grupoPap->professor?->user;

            if ($tutor) {
                $utilizadores = $utilizadores->push($tutor)->unique('id');
            }
        }

        Notification::send(
            $utilizadores,
            new CorrecaoSolicitadaNotification(
                $grupoPap,
                $comentario,
                $solicitadoPor
            )
        );
    }

    /**
     * Informa alunos e tutor de que o trabalho foi aprovado.
     */
    protected function notificarTrabalhoAprovado(GrupoPap $grupoPap): void
    {
        $utilizadores = $grupoPap->alunos->map->user->filter();

        $tutor = $grupoPap->professor?->user;

        if ($tutor) {
            $utilizadores = $utilizadores->push($tutor)->unique('id');
        }

        Notification::send(
            $utilizadores,
            new TrabalhoAprovadoNotification($grupoPap)
        );
    }

    /**
     * Notifica o aluno associado ao elemento PAP sobre a nota atribuída.
     */
    protected function notificarNotaAtribuida(
        GrupoPap $grupoPap,
        ElementoGrupoPap $elemento
    ): void {
        $aluno = $elemento->aluno?->user;

        // if ($aluno) {
        //     $aluno->notify(new NotaAtribuidaNotification(
        //         $grupoPap,
        //         $elemento
        //     ));
        // }
    }

    /**
     * Notifica o aluno removido do grupo PAP.
     */
    protected function notificarAlunoRemovidoDoGrupo(GrupoPap $grupoPap, Aluno $aluno): void
    {
        $user = $aluno->user;

        if ($user) {
            // Força o carregamento da relação antes de entrar na queue
            $aluno->loadMissing('inscricao.candidato');

            $nomeAluno = $aluno->inscricao?->candidato?->nome ?? 'Aluno';

            $user->notify(new AlunoRemovidoDoGrupoNotification($grupoPap, $nomeAluno));
        }
    }

    protected function notificarAlunosAdicionadosAoGrupo(GrupoPap $grupoPap, array $alunoIds): void
    {
        $alunos = Aluno::with('inscricao.candidato', 'user')
            ->whereIn('id', $alunoIds)
            ->get();

        foreach ($alunos as $aluno) {
            $user = $aluno->user;

            if ($user) {
                $nomeAluno = $aluno->inscricao?->candidato?->nome ?? 'Aluno';
                $user->notify(new AlunoAdicionadoAoGrupoNotification($grupoPap, $nomeAluno));
            }
        }
    }
}
