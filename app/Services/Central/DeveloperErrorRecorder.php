<?php

namespace App\Services\Central;

use App\Models\Central\DeveloperErrorEvent;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class DeveloperErrorRecorder
{
    public function record(Throwable $exception, ?Request $request = null): void
    {
        $statusCode = $this->statusCode($exception);

        if ($statusCode < 500) {
            return;
        }

        $tenant = tenancy()->initialized ? tenancy()->tenant : null;

        try {
            DeveloperErrorEvent::query()->create([
                'severity' => $exception instanceof \Error ? 'critical' : 'error',
                'exception_class' => $exception::class,
                'message' => $this->safeMessage($exception),
                'status_code' => $statusCode,
                'tenant_id' => $tenant?->getTenantKey(),
                'tenant_name' => $tenant?->instituicao_nome,
                'route_name' => $request?->route()?->getName(),
                'method' => $request?->method(),
                'source_file' => $exception->getFile(),
                'source_line' => $exception->getLine(),
                'environment' => app()->environment(),
                'occurred_at' => now(),
            ]);
        } catch (Throwable $recordingFailure) {
            Log::error('Could not store a developer error event.', [
                'original_exception_class' => $exception::class,
                'recording_exception_class' => $recordingFailure::class,
            ]);
        }
    }

    private function statusCode(Throwable $exception): int
    {
        if ($exception instanceof HttpExceptionInterface) {
            return $exception->getStatusCode();
        }

        if (
            $exception instanceof QueryException
            && tenancy()->initialized
            && $exception->getConnectionName() === 'tenant'
            && tenancy()->tenant?->status?->value === 'provisioning'
            && in_array($exception->getCode(), ['42S02', '42P01'], true)
        ) {
            return 503;
        }

        return 500;
    }

    private function safeMessage(Throwable $exception): string
    {
        if ($exception instanceof QueryException) {
            return 'Falha numa operação da base de dados.';
        }

        $message = Str::limit($exception->getMessage(), 1000, '');

        $message = preg_replace(
            '/(["\']?(?:password|passphrase|token|secret|authorization|cookie|api[_-]?key)["\']?\s*[:=]\s*)(?:"[^"]*"|\'[^\']*\'|[^\s,;]+)/i',
            '$1[redigido]',
            $message,
        );

        if ($message === null) {
            throw new RuntimeException('Could not redact a developer error message.');
        }

        $message = preg_replace('/\bBearer\s+[A-Za-z0-9._~+\/=-]+/i', 'Bearer [redigido]', $message);

        if ($message === null) {
            throw new RuntimeException('Could not redact a bearer token in a developer error message.');
        }

        $message = preg_replace('/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i', '[email redigido]', $message);

        if ($message === null) {
            throw new RuntimeException('Could not redact an email in a developer error message.');
        }

        return $message;
    }
}
