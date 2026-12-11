<?php

namespace Illuminate\Tests\Integration\Generators;

use Illuminate\Support\Facades\File;

class CollectionMakeCommandTest extends TestCase
{
    /**
     * @var array<int, string>
     */
    protected array $files = [
        'app/Collections/FooCollection.php',
        'app/Models/Foo.php',
    ];

    public function testItCanGenerateCollectionFile(): void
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

    public function testItCanGenerateCollectionFileWithModel(): void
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

    public function testItAddsCollectedByAttributeToModel(): void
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

    public function testItKeepsTheLineEndingsOfTheModel(): void
    {
        $this->artisan('make:model', ['name' => 'Foo'])->assertExitCode(0);

        $path = base_path('app/Models/Foo.php');

        File::put($path, str_replace("\n", "\r\n", File::get($path)));

        $this->artisan('make:collection', ['name' => 'FooCollection', '--model' => 'Foo'])
            ->assertExitCode(0);

        $contents = File::get($path);

        $this->assertStringContainsString("#[CollectedBy(FooCollection::class)]\r\nclass Foo extends Model", $contents);
        $this->assertSame(substr_count($contents, "\n"), substr_count($contents, "\r\n"));
    }
}
