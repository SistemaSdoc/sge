<?php

use App\Services\Tenant\NotificacaoService;
use App\Services\Tenant\VerificadorPropinaService;
use Illuminate\Notifications\DatabaseNotification;

it('adds submission details to older evaluation notifications', function (): void {
    $notification = new DatabaseNotification;
    $notification->forceFill([
        'id' => 'notificacao-teste',
        'data' => [
            'tipo' => 'submissao_avaliada',
            'estado' => 'rejeitado',
            'prazo_titulo' => 'Prova final',
            'mensagem' => 'A sua submissão para "Prova final" foi rejeitada. Consulte o parecer do director.',
            'disciplina' => 'Matemática',
            'classe' => '10.ª classe',
            'turma' => 'Turma A',
        ],
    ]);

    $service = new NotificacaoService(Mockery::mock(VerificadorPropinaService::class));
    $formattedNotification = $service->formatarNotificacao($notification);

    expect($formattedNotification['mensagem'])
        ->toBe('A sua submissão para "Prova final" foi rejeitada. Consulte o parecer do director. Disciplina: Matemática; Classe: 10.ª classe; Turma: Turma A.');
});
