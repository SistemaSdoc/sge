<?php

namespace App\Notifications\Diretor;

use App\Notifications\Concerns\ReliableNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PrazosExpiradosRelatorioNotificacao extends Notification implements ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;
    use ReliableNotification;

    public function __construct(
        public array $prazos,
        public array $totais,
        public string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(
                count($this->prazos).' prazo(s) de prova expirado(s) — Relatório consolidado'
            )
            ->view('mail.diretor.prazos-expirados-relatorio', [
                'nome' => $notifiable->nome,
                'instituicao' => $notifiable->instituicao,
                'prazos' => $this->prazos,
                'totais' => $this->totais,
                'taxaCumprimento' => $this->taxaCumprimento(),
                'url' => url($this->url),
            ]);
    }

    public function toArray(object $notifiable): array
    {
        $quantidadePrazos = count($this->prazos);

        return [
            'tipo' => 'prazos_expirados_relatorio',
            'titulo' => 'Relatório de prazos expirados',
            'mensagem' => sprintf(
                '%d prazo(s) expiraram. Foram submetidas %d de %d atribuições.',
                $quantidadePrazos,
                $this->totais['submeteram'],
                $this->totais['total'],
            ),
            'url' => $this->url,
            'total_prazos' => $quantidadePrazos,
            'totais' => $this->totais,
            'taxa_cumprimento' => $this->taxaCumprimento(),
            'prazos' => $this->prazos,
        ];
    }

    private function taxaCumprimento(): int
    {
        if ($this->totais['total'] === 0) {
            return 0;
        }

        return (int) round(
            ($this->totais['submeteram'] / $this->totais['total']) * 100
        );
    }
}
