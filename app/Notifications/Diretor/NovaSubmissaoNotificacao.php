<?php

namespace App\Notifications\Diretor;

use App\Models\Tenant\SubmissaoProva;
use App\Notifications\Concerns\ReliableNotification;
use App\Notifications\Concerns\TenantNotificationUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NovaSubmissaoNotificacao extends Notification implements ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;
    use ReliableNotification;
    use TenantNotificationUrl;

    public function __construct(
        public SubmissaoProva $submissao
    ) {}

    /**
     * Carrega as relações necessárias à notificação.
     */
    private function carregarRelacoes(): void
    {
        $this->submissao->loadMissing([
            'prazo.disciplina',
            'prazo.classe',
            'professor.user',
            'turma',
        ]);
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->carregarRelacoes();

        $submissao = $this->submissao;
        $prazo = $submissao->prazo;

        $professor = $submissao->professor?->user?->nome
            ?? 'Professor';

        $titulo = $prazo?->titulo_apresentacao
            ?? 'Prazo não identificado';

        return (new MailMessage)
            ->subject('Nova submissão de '.$professor)
            ->view('mail.diretor.nova-submissao', [
                'nome' => $notifiable->nome,
                'professor' => $professor,
                'prazoTitulo' => $titulo,
                'disciplina' => $prazo?->disciplina?->nome,
                'classe' => $prazo?->classe?->nome,
                'turmaNome' => $submissao->turma?->nome,
                'versao' => $submissao->versao,
                'dataSubmissao' => $submissao->data_submissao?->format('d/m/Y H:i') ?? '—',
                'comentario' => $submissao->comentario,
                'url' => url("/dashboard/diretor/prazos/{$prazo?->id}/status"),
                'instituicao' => $notifiable->instituicao,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        $this->carregarRelacoes();

        $submissao = $this->submissao;
        $prazo = $submissao->prazo;

        $professor = $submissao->professor?->user?->nome
            ?? 'Professor';

        $titulo = $prazo?->titulo_apresentacao
            ?? 'Prazo não identificado';

        return [
            'tipo' => 'nova_submissao',
            'titulo' => 'Nova submissão recebida',

            'mensagem' => "{$professor} submeteu a prova \"{$titulo}\".",

            'submissao_id' => $submissao->id,
            'prazo_id' => $prazo?->id ?? $submissao->prazo_prova_id,

            'prazo_titulo' => $titulo,
            'professor_nome' => $professor,

            'disciplina' => $prazo?->disciplina?->nome,
            'classe' => $prazo?->classe?->nome,
            'turma' => $submissao->turma?->nome,

            'versao' => $submissao->versao,
            'comentario' => $submissao->comentario,

            'data_submissao' => $submissao->data_submissao?->format('d/m/Y H:i'),

            'url' => $prazo
                ? "/dashboard/diretor/prazos/{$prazo->id}/status"
                : null,
        ];
    }
}
