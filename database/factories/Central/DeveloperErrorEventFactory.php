<?php

namespace Database\Factories\Central;

use App\Models\Central\DeveloperErrorEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeveloperErrorEvent>
 */
class DeveloperErrorEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'severity' => 'error',
            'exception_class' => \RuntimeException::class,
            'message' => 'Erro de exemplo.',
            'status_code' => 500,
            'tenant_id' => null,
            'tenant_name' => null,
            'route_name' => null,
            'method' => null,
            'source_file' => 'app/Example.php',
            'source_line' => 1,
            'environment' => 'testing',
            'occurred_at' => now(),
        ];
    }
}
