<?php

namespace App\Console\Commands;

use App\Models\Central\Tenant;
use App\Models\Tenant\PrazoProva;
use App\Notifications\Professor\PrazoProvaNotificacao;
use App\Services\Tenant\PrazoNotificacaoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class VerificarPrazos extends Command
{
    protected $signature = 'prazos:verificar';

    protected $description = 'Avisa prazos a expirar (30 min) e marca os expirados';

    public function handle(PrazoNotificacaoService $notificacao): int
    {
        $tenants = Tenant::query()->get();

        if ($tenants->isEmpty()) {
            $this->warn('Nenhum tenant encontrado.');

            return self::SUCCESS;
        }

        foreach ($tenants as $tenant) {
            try {
                tenancy()->initialize($tenant);

                $this->info("▶ Tenant: {$tenant->getTenantKey()}");

                $this->avisarPrazosAExpirar($notificacao);
                $this->marcarExpirados($notificacao);

                tenancy()->end();
            } catch (Throwable $e) {
                // Garante que a tenancy é sempre encerrada
                if (tenancy()->initialized) {
                    tenancy()->end();
                }

                Log::warning('Falha ao verificar prazos do tenant', [
                    'tenant_id' => $tenant->getTenantKey(),
                    'erro' => $e->getMessage(),
                    'linha' => $e->getLine(),
                    'ficheiro' => $e->getFile(),
                ]);

                $this->warn("✗ Tenant {$tenant->getTenantKey()} falhou: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }

    /**
     * Avisa prazos que expiram nos próximos 30 minutos.
     */
    private function avisarPrazosAExpirar(PrazoNotificacaoService $notificacao): void
    {
        $agora = now();
        $daquiA30Min = now()->addMinutes(30);

        $prazos = PrazoProva::where('status', 'aberto')
            ->where('aviso_expiracao_enviado', false)
            ->whereBetween('data_limite', [$agora, $daquiA30Min])
            ->with(['disciplina', 'classe'])
            ->get();

        if ($prazos->isEmpty()) {
            return;
        }

        foreach ($prazos as $prazo) {
            try {
                $notificacao->notificarProfessores(
                    $prazo,
                    PrazoProvaNotificacao::TIPO_A_EXPIRAR
                );

                $prazo->update(['aviso_expiracao_enviado' => true]);

                $this->line(sprintf(
                    '  Aviso enviado: %s (expira às %s)',
                    $prazo->titulo,
                    $prazo->data_limite->format('H:i')
                ));

                Log::info('Aviso de expiração enviado', [
                    'prazo_id' => $prazo->id,
                ]);
            } catch (Throwable $e) {
                Log::error('Falha ao enviar aviso de expiração', [
                    'prazo_id' => $prazo->id,
                    'erro' => $e->getMessage(),
                ]);

                $this->warn("  ✗ Falha no aviso do prazo #{$prazo->id}: {$e->getMessage()}");
            }
        }
    }

    /**
     * Marca prazos expirados e notifica.
     */
    /**
     * Marca os prazos expirados e envia um relatório consolidado
     * aos directores de cada instituição.
     */
    private function marcarExpirados(PrazoNotificacaoService $notificacao): void
    {
        $prazos = PrazoProva::query()
            ->where('status', 'aberto')
            ->where('data_limite', '<', now())
            ->with(['disciplina', 'classe'])
            ->orderBy('instituicao_id')
            ->orderBy('data_limite')
            ->get();

        if ($prazos->isEmpty()) {
            return;
        }

        $this->info(
            '  Foram encontrados '.$prazos->count().' prazo(s) expirado(s).'
        );

        /*
         * 1. Enviar um relatório por instituição.
         *
         * O serviço agrupa os prazos e envia uma única notificação
         * a cada director da instituição.
         */
        try {
            $diretoresNotificados = $notificacao
                ->notificarDiretoresPrazosExpirados($prazos->all());

            $this->info(
                "  Relatórios consolidados despachados: {$diretoresNotificados} director(es)."
            );
        } catch (Throwable $e) {
            /*
             * Não alterar o estado dos prazos se o despacho do relatório
             * falhar. O próximo ciclo poderá tentar novamente.
             */
            Log::error('Falha no relatório consolidado de prazos expirados.', [
                'quantidade_prazos' => $prazos->count(),
                'prazo_ids' => $prazos->pluck('id')->all(),
                'erro' => $e->getMessage(),
            ]);

            $this->error(
                '  Não foi possível despachar todos os relatórios. Os prazos permanecem abertos para nova tentativa.'
            );

            return;
        }

        /*
         * 2. Continuar a notificar os professores por prazo,
         * mantendo o comportamento que já existia.
         */
        foreach ($prazos as $prazo) {
            try {
                $notificacao->notificarProfessores(
                    $prazo,
                    PrazoProvaNotificacao::TIPO_EXPIRADO
                );
            } catch (Throwable $e) {
                Log::error('Falha ao notificar professores sobre prazo expirado.', [
                    'prazo_id' => $prazo->id,
                    'erro' => $e->getMessage(),
                ]);
            }
        }

        /*
         * 3. Actualizar o estado dos prazos depois do despacho
         * do relatório e do processamento das notificações.
         */
        $ids = $prazos->pluck('id')->all();

        $actualizados = PrazoProva::query()
            ->whereIn('id', $ids)
            ->where('status', 'aberto')
            ->update([
                'status' => 'expirado',
            ]);

        $this->info(
            "  {$actualizados} prazo(s) actualizado(s) para expirado."
        );

        Log::info('Prazos expirados processados em relatório consolidado.', [
            'quantidade_encontrada' => $prazos->count(),
            'quantidade_actualizada' => $actualizados,
            'prazo_ids' => $ids,
            'directores_notificados' => $diretoresNotificados,
        ]);
    }
}
