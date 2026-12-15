<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('developer_error_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('severity', 16);
            $table->string('exception_class', 255);
            $table->text('message');
            $table->unsignedSmallInteger('status_code');
            $table->string('tenant_id', 191)->nullable();
            $table->string('tenant_name')->nullable();
            $table->string('route_name')->nullable();
            $table->string('method', 10)->nullable();
            $table->text('source_file')->nullable();
            $table->unsignedInteger('source_line')->nullable();
            $table->string('environment', 32);
            $table->timestamp('occurred_at');

            $table->index(['occurred_at', 'id'], 'developer_error_events_occurred_id_index');
            $table->index(['tenant_id', 'occurred_at'], 'developer_error_events_tenant_occurred_index');
            $table->index(['status_code', 'occurred_at'], 'developer_error_events_status_occurred_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('developer_error_events');
    }
};
