<?php

namespace App\Notifications\Professor;

use App\Models\Tenant\JustificativaNaoSubmissao;
use App\Notifications\Concerns\ReliableNotification;
use App\Notifications\Concerns\TenantNotificationUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JustificativaAvaliadaNotificacao extends Notification implements ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;
    use ReliableNotification;
    use TenantNotificationUrl;

    public function __construct(
        public JustificativaNaoSubmissao $justificativa
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function status(): string
    {
        return $this->justificativa->status
            ?? $this->justificativa->estado
            ?? (
                $this->justificativa->parecer_diretor
                    ? 'aceita'
                    : 'recusada'
            );
    }

    private function statusLabel(): string
    {
        return match ($this->status()) {
            'aceita' => 'aceite',
            'recusada' => 'recusada',
            default => $this->status(),
        };
    }

    private function dadosJustificativa(): array
    {
        $prazo = $this->justificativa->prazo;
        $titulo = $prazo?->titulo_apresentacao
            ?? 'Prazo não identificado';

        return [
            'justificativa_id' => $this->justificativa->id,

            'prazo_id' => $prazo?->id,

            'prazo_titulo' => $titulo,

            'disciplina' => $prazo?->disciplina?->nome
                ?? 'Não identificada',

            'classe' => $prazo?->classe?->nome
                ?? 'Não identificada',

            'turma' => $this->justificativa->turma?->nome
                ?? 'Não identificada',

            'motivo' => $this->justificativa->motivo,

            'status' => $this->status(),

            'status_label' => $this->statusLabel(),

            'parecer_diretor' => $this->justificativa->parecer_diretor,

            'data_avaliacao' => $this->justificativa->updated_at
                ?->format('d/m/Y H:i'),

            'nova_data_limite' => $this->justificativa->prazo_prorrogado_ate
                ?->format('d/m/Y H:i'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $aceita = $this->status() === 'aceita';

        $dados = $this->dadosJustificativa();

        $prazoExtraAte = $dados['nova_data_limite'];

        return (new MailMessage)
            ->subject(
                $aceita
                    ? 'Justificativa aceite'
                    : 'Justificativa recusada'
            )
            ->view('mail.professor.justificativa-avaliada', [
                'nome' => $notifiable->nome,
                'aceita' => $aceita,
                'statusLabel' => $this->statusLabel(),
                'prazoTitulo' => $dados['prazo_titulo'],
                'disciplina' => $dados['disciplina'],
                'classe' => $dados['classe'],
                'turmaNome' => $dados['turma'],
                'dataAvaliacao' => $dados['data_avaliacao'] ?? '—',
                'motivo' => $dados['motivo'],
                'parecer' => $dados['parecer_diretor'],
                'prazoExtraAte' => $prazoExtraAte,
                'diasRestantes' => $this->justificativa->diasRestantes(),
                'url' => $this->tenantNotificationUrl(
                    'tenant.dashboard.professor.provas.index'
                ),
                'instituicao' => $notifiable->instituicao,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        $aceita = $this->status() === 'aceita';

        $dados = $this->dadosJustificativa();

        $mensagem = $aceita
            ? 'A sua justificação para "'.$dados['prazo_titulo'].'" foi aceite.'
            : 'A sua justificação para "'.$dados['prazo_titulo'].'" foi recusada. Consulte o parecer do director.';

        if ($aceita && $dados['nova_data_limite']) {
            $mensagem .= ' Tem até '.$dados['nova_data_limite'].' para submeter.';
        }

        return array_merge([
            'tipo' => 'justificativa_avaliada',
            'titulo' => $aceita
                ? 'Justificação aceite'
                : 'Justificação recusada',
            'mensagem' => $mensagem,
            'url' => $this->tenantNotificationUrl(
                'tenant.dashboard.professor.provas.index'
            ),
        ], $dados);
    }
}
