<?php

namespace App\Notifications\Professor;

use App\Models\Tenant\User;
use App\Notifications\Concerns\TenantNotificationUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProfessorActualizadoNotification extends Notification
{
    use Queueable;
    use TenantNotificationUrl;

    /**
     * @param  array<string, array{antes: ?string, depois: ?string}>  $alteracoes
     */
    public function __construct(
        public User $user,
        public array $alteracoes,
        public bool $passwordAlterada = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $logoPath = $this->user->instituicao?->logo
            ? base_path('storage/tenant'.tenant()->getTenantKey().'/app/public/'.$this->user->instituicao->logo)
            : null;

        return (new MailMessage)
            ->subject('Os seus dados foram actualizados')
            ->view('mail.professor.professor-actualizado', [
                'nome' => $this->user->nome,
                'alteracoes' => $this->alteracoes,
                'passwordAlterada' => $this->passwordAlterada,
                'url' => $this->tenantNotificationUrl('tenant.login'),
                'instituicao' => $this->user->instituicao,
                'logoBase64' => $logoPath && file_exists($logoPath)
                    ? 'data:image/'.pathinfo($logoPath, PATHINFO_EXTENSION).';base64,'.base64_encode(file_get_contents($logoPath))
                    : null,
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'tipo' => 'professor_actualizado',
            'titulo' => 'Dados actualizados',
            'mensagem' => 'Os seus dados foram actualizados: '
                .implode(', ', array_keys($this->alteracoes))
                .($this->passwordAlterada ? ($this->alteracoes ? ', palavra-passe' : 'palavra-passe') : '')
                .'.',
            'alteracoes' => $this->alteracoes,
            'url' => $this->tenantNotificationUrl('tenant.dashboard'),
        ];
    }
}
