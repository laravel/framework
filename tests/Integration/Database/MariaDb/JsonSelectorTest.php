<?php

namespace Illuminate\Tests\Integration\Database\MariaDb;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresOperatingSystem('Linux|Darwin')]
#[RequiresPhpExtension('pdo_mysql')]
final class JsonSelectorTest extends MariaDbTestCase
{
    protected function afterRefreshingDatabase(): void
    {
        Schema::create('json_selector', function (Blueprint $table): void {
            $table->id();
            $table->json('data');
        });

        DB::table('json_selector')->insert([
            ['data' => '{"options":{"theme":"dark"},"tags":["a","b"],"name":"Taylor 🔨"}'],
            ['data' => '{"name":"Jess"}'],
        ]);
    }

    protected function destroyDatabaseMigrations(): void
    {
        Schema::dropIfExists('json_selector');
    }

    public function testSelectingObjectsAndArrays(): void
    {
        $row = DB::table('json_selector')->select('data->options as options', 'data->tags as tags', 'data->name as name')->where('id', 1)->first();

        $this->assertSame(['theme' => 'dark'], json_decode($row->options, true));
        $this->assertSame(['a', 'b'], json_decode($row->tags, true));
        $this->assertSame('Taylor 🔨', $row->name);
    }

    public function testMissingPathsAreNull(): void
    {
        $this->assertNull(DB::table('json_selector')->where('id', 2)->value('data->options'));
    }

    public function testFilteringOnArrays(): void
    {
        $this->assertSame([1], DB::table('json_selector')->where('data->tags', '["a","b"]')->pluck('id')->all());
    }

    public function testGeneratedColumnsFromObjectsAndArrays(): void
    {
        Schema::table('json_selector', function (Blueprint $table): void {
            $table->json('options')->nullable()->virtualAsJson('data->options');
            $table->json('tags')->nullable()->storedAsJson('data->tags');
            $table->string('name')->nullable()->virtualAsJson('data->name');
        });

        $row = DB::table('json_selector')->find(1);

        $this->assertSame(['theme' => 'dark'], json_decode($row->options, true));
        $this->assertSame(['a', 'b'], json_decode($row->tags, true));
        $this->assertSame('Taylor 🔨', $row->name);

        $this->assertNull(DB::table('json_selector')->where('id', 2)->value('options'));
    }
}
