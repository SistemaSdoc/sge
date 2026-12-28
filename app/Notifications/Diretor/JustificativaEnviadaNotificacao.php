<?php

namespace App\Notifications\Diretor;

use App\Models\Tenant\JustificativaNaoSubmissao;
use App\Notifications\Concerns\ReliableNotification;
use App\Notifications\Concerns\TenantNotificationUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JustificativaEnviadaNotificacao extends Notification implements ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;
    use ReliableNotification;
    use TenantNotificationUrl;

    public function __construct(
        public JustificativaNaoSubmissao $justificativa
    ) {}

    /**
     * Carrega as relações necessárias à notificação.
     */
    private function carregarRelacoes(): void
    {
        $this->justificativa->loadMissing([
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

        $justificativa = $this->justificativa;
        $prazo = $justificativa->prazo;

        $professor = $justificativa->professor?->user?->nome
            ?? 'Professor';

        $titulo = $prazo?->titulo_apresentacao
            ?? 'Prazo não identificado';

        return (new MailMessage)
            ->subject('Nova justificativa de '.$professor)
            ->view('mail.diretor.justificativa-enviada', [
                'nome' => $notifiable->nome,
                'professor' => $professor,
                'prazoTitulo' => $titulo,
                'disciplina' => $prazo?->disciplina?->nome,
                'classe' => $prazo?->classe?->nome,
                'turmaNome' => $justificativa->turma?->nome,
                'dataJustificativa' => $justificativa->data_justificativa?->format('d/m/Y H:i') ?? '—',
                'motivo' => $justificativa->motivo,
                'url' => url("/dashboard/diretor/prazos/{$prazo?->id}/status"),
                'instituicao' => $notifiable->instituicao,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        $this->carregarRelacoes();

        $justificativa = $this->justificativa;
        $prazo = $justificativa->prazo;

        $professor = $justificativa->professor?->user?->nome
            ?? 'Professor';

        $titulo = $prazo?->titulo_apresentacao
            ?? 'Prazo não identificado';

        return [
            'tipo' => 'justificativa_enviada',
            'titulo' => 'Nova justificativa recebida',

            'mensagem' => "{$professor} enviou uma justificativa para \"{$titulo}\".",

            'justificativa_id' => $justificativa->id,
            'prazo_id' => $prazo?->id ?? $justificativa->prazo_prova_id,

            'prazo_titulo' => $titulo,
            'professor_nome' => $professor,

            'disciplina' => $prazo?->disciplina?->nome,
            'classe' => $prazo?->classe?->nome,
            'turma' => $justificativa->turma?->nome,

            'motivo' => $justificativa->motivo,
            'status' => $justificativa->status_label,

            'data_submissao' => $justificativa->created_at?->format('d/m/Y H:i'),
            'data_justificativa' => $justificativa->data_justificativa?->format('d/m/Y H:i'),
            'data_limite' => $prazo?->data_limite?->format('d/m/Y H:i'),

            'url' => $prazo
                ? "/dashboard/diretor/prazos/{$prazo->id}/status"
                : null,
        ];
    }
}
