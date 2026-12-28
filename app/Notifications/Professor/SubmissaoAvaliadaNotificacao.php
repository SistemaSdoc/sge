<?php

namespace App\Notifications\Professor;

use App\Models\Tenant\SubmissaoProva;
use App\Notifications\Concerns\ReliableNotification;
use App\Notifications\Concerns\TenantNotificationUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubmissaoAvaliadaNotificacao extends Notification implements ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;
    use ReliableNotification;
    use TenantNotificationUrl;

    /**
     * @param  array<int, string>  $disciplinasProfessor
     */
    public function __construct(
        public SubmissaoProva $submissao,
        public array $disciplinasProfessor = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Dados comuns da submissão e do prazo.
     */
    private function dadosSubmissao(): array
    {
        $prazo = $this->submissao->prazo;
        $disciplinaProfessor = implode(', ', $this->disciplinasProfessor);
        $titulo = $prazo?->titulo_apresentacao
            ?? 'Prazo não identificado';

        return [
            'prazo_id' => $prazo?->id,

            'prazo_titulo' => $titulo,

            'disciplina' => $this->submissao->disciplina?->nome
                ?? $prazo?->disciplina?->nome
                ?? ($disciplinaProfessor !== '' ? $disciplinaProfessor : null)
                ?? 'Não identificada',

            'classe' => $this->submissao->classe?->nome
                ?? $this->submissao->turma?->cursoClasseTurno?->cursoClasse?->classe?->nome
                ?? $prazo?->classe?->nome
                ?? 'Não identificada',

            'turma' => $this->submissao->turma?->nome
                ?? 'Não identificada',

            'versao' => $this->submissao->versao,

            'data_submissao' => $this->submissao->data_submissao
                ?->format('d/m/Y H:i'),

            'data_avaliacao' => $this->submissao->updated_at
                ?->format('d/m/Y H:i'),

            'estado' => $this->submissao->estado,

            'estado_label' => $this->submissao->estado_label,

            'parecer_diretor' => $this->submissao->parecer_diretor,

            'comentario_professor' => $this->submissao->comentario_professor,

            'submissao_id' => $this->submissao->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $aprovado = $this->submissao->estado === 'aprovado';

        $dados = $this->dadosSubmissao();

        return (new MailMessage)
            ->subject(
                $aprovado
                    ? 'Submissão aprovada'
                    : 'Submissão rejeitada'
            )
            ->view('mail.professor.submissao-avaliada', [
                'nome' => $notifiable->nome,
                'aprovado' => $aprovado,
                'prazoTitulo' => $dados['prazo_titulo'],
                'disciplina' => $dados['disciplina'],
                'classe' => $dados['classe'],
                'turmaNome' => $dados['turma'],
                'versao' => $dados['versao'],
                'dataSubmissao' => $dados['data_submissao'] ?? '—',
                'parecer' => $dados['parecer_diretor'],
                'url' => $this->tenantNotificationUrl(
                    'tenant.dashboard.professor.provas.index'
                ),
                'instituicao' => $notifiable->instituicao,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        $aprovado = $this->submissao->estado === 'aprovado';

        $dados = $this->dadosSubmissao();

        $titulo = $aprovado
            ? 'Submissão aprovada'
            : 'Submissão rejeitada';

        $mensagem = $aprovado
            ? 'A sua submissão para "'.$dados['prazo_titulo'].'" foi aprovada.'
            : 'A sua submissão para "'.$dados['prazo_titulo'].'" foi rejeitada. Consulte o parecer do director.';

        $mensagem .= ' Disciplina: '.$dados['disciplina']
            .'; Classe: '.$dados['classe']
            .'; Turma: '.$dados['turma'].'.';

        return array_merge([
            'tipo' => 'submissao_avaliada',
            'titulo' => $titulo,
            'mensagem' => $mensagem,
            'url' => $this->tenantNotificationUrl(
                'tenant.dashboard.professor.provas.index'
            ),
        ], $dados);
    }
}
