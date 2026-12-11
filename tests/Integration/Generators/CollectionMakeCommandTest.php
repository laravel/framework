<?php

namespace Illuminate\Tests\Integration\Generators;

class CollectionMakeCommandTest extends TestCase
{
    protected $files = [
        'app/Collections/FooCollection.php',
        'app/Models/Foo.php',
    ];

    public function testItCanGenerateCollectionFile()
    {
        $this->artisan('make:collection', ['name' => 'FooCollection'])
            ->assertExitCode(0);

        $this->assertFileContains([
            'namespace App\Collections;',
            'use Illuminate\Support\Collection;',
            '@extends Collection<TKey, TValue>',
            'class FooCollection extends Collection',
        ], 'app/Collections/FooCollection.php');
    }

    public function testItCanGenerateCollectionFileWithModel()
    {
        $this->artisan('make:collection', ['name' => 'FooCollection', '--model' => 'Foo'])
            ->expectsOutputToContain('add the CollectedBy attribute to it yourself')
            ->assertExitCode(0);

        $this->assertFileContains([
            'namespace App\Collections;',
            'use App\Models\Foo;',
            'use Illuminate\Database\Eloquent\Collection;',
            '@template TModel of Foo',
            '@extends Collection<TKey, TModel>',
            'class FooCollection extends Collection',
        ], 'app/Collections/FooCollection.php');
    }

    public function testItAddsCollectedByAttributeToModel()
    {
        $this->artisan('make:model', ['name' => 'Foo'])->assertExitCode(0);

        $this->artisan('make:collection', ['name' => 'FooCollection', '--model' => 'Foo'])
            ->assertExitCode(0);

        $this->assertFileContains([
            'use App\Collections\FooCollection;',
            'use Illuminate\Database\Eloquent\Attributes\CollectedBy;',
            "#[CollectedBy(FooCollection::class)]\nclass Foo extends Model",
        ], 'app/Models/Foo.php');

        $this->artisan('make:collection', ['name' => 'FooCollection', '--model' => 'Foo', '--force' => true])
            ->expectsOutputToContain('already has a CollectedBy attribute')
            ->assertExitCode(0);
    }

    public function testItKeepsTheLineEndingsOfTheModel()
    {
        $this->artisan('make:model', ['name' => 'Foo'])->assertExitCode(0);

        $path = $this->app->basePath('app/Models/Foo.php');

        file_put_contents($path, str_replace("\n", "\r\n", file_get_contents($path)));

        $this->artisan('make:collection', ['name' => 'FooCollection', '--model' => 'Foo'])
            ->assertExitCode(0);

        $contents = file_get_contents($path);

        $this->assertStringContainsString("#[CollectedBy(FooCollection::class)]\r\nclass Foo extends Model", $contents);
        $this->assertSame(substr_count($contents, "\n"), substr_count($contents, "\r\n"));
    }
}
