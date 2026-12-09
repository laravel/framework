<?php

declare(strict_types=1);

namespace Illuminate\Tests\Integration\Database\MySql;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseExplainTest extends MySqlTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        if (! Schema::hasTable('db_explain_tbl')) {
            Schema::create('db_explain_tbl', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->timestamps();
            });
        }
    }

    protected function destroyDatabaseMigrations(): void
    {
        Schema::dropIfExists('db_explain_tbl');
    }

    public function testResultIsAnObject()
    {
        DB::table('db_explain_tbl')->insert(['name' => 'taylor']);

        $result = DB::table('db_explain_tbl')->where('name', 'taylor')->explain();

        $this->assertIsObject($result);
        $this->assertEquals(1, $result->count());
        $this->assertIsObject($result->first());
    }
}
