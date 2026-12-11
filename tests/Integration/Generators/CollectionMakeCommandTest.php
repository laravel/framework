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
            '@extends Collection<array-key, Foo>',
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
}
