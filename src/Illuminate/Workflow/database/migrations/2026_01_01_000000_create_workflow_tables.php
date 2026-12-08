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
        $prefix = config('workflow.prefix', '');

        Schema::connection(config('workflow.connection'))->create($prefix.'workflow_runs', function (Blueprint $table) {
            $table->string('id', 36)->primary();
            $table->string('workflow');
            $table->longText('input');
            $table->longText('context');
            $table->string('connection');
            $table->string('queue');
            $table->string('status', 16);
            $table->longText('output')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('wake_at', 6)->nullable();
            $table->timestamp('leased_until', 6)->nullable();
            $table->string('lease_token', 36)->nullable();
            $table->timestamp('created_at', 6);
            $table->timestamp('finished_at', 6)->nullable();
            $table->string('unique_key')->nullable()->unique();
            $table->boolean('purge_data')->default(false);

            $table->index(['workflow', 'id']);
            $table->index(['status', 'wake_at']);
            $table->index('finished_at');
        });

        Schema::connection(config('workflow.connection'))->create($prefix.'workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->string('run_id', 36);
            $table->string('kind', 8);
            $table->string('name');
            $table->string('status', 16);
            $table->integer('tries');
            $table->longText('output')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('wake_at', 6)->nullable();
            $table->timestamp('started_at', 6);
            $table->timestamp('finished_at', 6)->nullable();

            $table->unique(['run_id', 'kind', 'name']);
        });

        Schema::connection(config('workflow.connection'))->create($prefix.'workflow_waits', function (Blueprint $table) {
            $table->string('token')->primary();
            $table->string('run_id', 36);
            $table->integer('number')->nullable();
            $table->timestamp('resumed_at', 6)->nullable();

            $table->index('run_id');
        });

        Schema::connection(config('workflow.connection'))->create($prefix.'workflow_resumes', function (Blueprint $table) {
            $table->string('run_id', 36);
            $table->string('token');
            $table->unsignedBigInteger('number');
            $table->longText('value');
            $table->timestamp('created_at', 6);

            $table->primary(['run_id', 'token', 'number']);
        });

        Schema::connection(config('workflow.connection'))->create($prefix.'workflow_attributes', function (Blueprint $table) {
            $table->string('run_id', 36);
            $table->string('name');
            $table->string('value');

            $table->primary(['run_id', 'name']);
            $table->index(['name', 'value']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $prefix = config('workflow.prefix', '');
        $connection = config('workflow.connection');

        Schema::connection($connection)->dropIfExists($prefix.'workflow_attributes');
        Schema::connection($connection)->dropIfExists($prefix.'workflow_resumes');
        Schema::connection($connection)->dropIfExists($prefix.'workflow_waits');
        Schema::connection($connection)->dropIfExists($prefix.'workflow_steps');
        Schema::connection($connection)->dropIfExists($prefix.'workflow_runs');
    }
};
