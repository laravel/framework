<?php

namespace Illuminate\Tests\Integration\Migration;

use Illuminate\Database\Events\MigrationStarted;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase;
use RuntimeException;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

class MigratorTest extends TestCase
{
    private BufferedOutput $output;

    private array $expectedLines = [];

    public $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->output = new BufferedOutput;
        $this->subject = $this->app->make('migrator');
        $this->subject->setOutput($this->output);
        $this->subject->getRepository()->createRepository();
    }

    protected function tearDown(): void
    {
        Migrator::withoutMigrations([]);

        parent::tearDown();
    }

    public function testMigrate()
    {
        $this->expectInfo('Running migrations on database [:memory:] (connection: testing).');

        $this->expectTask('2014_10_12_000000_create_people_table', 'DONE');
        $this->expectTask('2015_10_04_000000_modify_people_table', 'DONE');
        $this->expectTask('2016_10_04_000000_modify_people_table', 'DONE');
        $this->expectTask('2017_10_04_000000_add_age_to_people', 'SKIPPED');

        $this->subject->run([__DIR__.'/Fixtures']);
        $this->assertExpectedOutput();

        $this->assertTrue(DB::getSchemaBuilder()->hasTable('people'));
        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('people', 'first_name'));
        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('people', 'last_name'));
        $this->assertFalse(DB::getSchemaBuilder()->hasColumn('people', 'age'));
    }

    public function testMigrateWithoutOutput()
    {
        $this->app->forgetInstance('migrator');
        $this->subject = $this->app->make('migrator');

        $this->subject->run([__DIR__.'/Fixtures']);

        $this->assertTrue(DB::getSchemaBuilder()->hasTable('people'));
        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('people', 'first_name'));
        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('people', 'last_name'));
        $this->assertFalse(DB::getSchemaBuilder()->hasColumn('people', 'age'));
    }

    public function testMigrateOutputShowsTheConnectionAndDatabaseItRunsOn()
    {
        $database = tempnam(sys_get_temp_dir(), 'migrator');

        $this->app['config']->set('database.connections.second', [
            'driver' => 'sqlite',
            'database' => $database,
            'prefix' => '',
        ]);

        $this->subject->usingConnection('second', function () {
            $this->subject->getRepository()->createRepository();

            $this->subject->run([]);
        });

        $this->expectInfo("Nothing to migrate on database [{$database}] (connection: second)");
        $this->assertExpectedOutput();

        DB::purge('second');
        unlink($database);
    }

    public function testWithSkippedMigrations()
    {
        $this->app->forgetInstance('migrator');
        $this->subject = $this->app->make('migrator');

        Migrator::withoutMigrations(['2015_10_04_000000_modify_people_table.php', '2016_10_04_000000_modify_people_table']);

        $this->subject->run([__DIR__.'/Fixtures']);
        $this->assertExpectedOutput();
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('people'));
        $this->assertFalse(DB::getSchemaBuilder()->hasColumn('people', 'first_name'));
        $this->assertFalse(DB::getSchemaBuilder()->hasColumn('people', 'last_name'));

        Migrator::withoutMigrations([]);
        $this->subject->run([__DIR__.'/Fixtures']);
        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('people', 'first_name'));
        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('people', 'last_name'));
    }

    public function testShouldSkip()
    {
        $this->assertFalse($this->subject->shouldSkip(__DIR__.'/Fixtures/2014_10_12_000000_create_people_table.php'));
        $this->assertTrue($this->subject->shouldSkip(__DIR__.'/Fixtures/2017_10_04_000000_add_age_to_people.php'));
    }

    public function testRollback()
    {
        $this->getConnection()->statement('CREATE TABLE people(id INT, first_name VARCHAR, last_name VARCHAR);');
        $this->subject->getRepository()->log('2014_10_12_000000_create_people_table', 1);
        $this->subject->getRepository()->log('2015_10_04_000000_modify_people_table', 1);
        $this->subject->getRepository()->log('2016_10_04_000000_modify_people_table', 1);

        $this->expectInfo('Rolling back migrations.');

        $this->expectTask('2016_10_04_000000_modify_people_table', 'DONE');
        $this->expectTask('2015_10_04_000000_modify_people_table', 'DONE');
        $this->expectTask('2014_10_12_000000_create_people_table', 'DONE');

        $this->subject->rollback([__DIR__.'/Fixtures']);
        $this->assertExpectedOutput();

        $this->assertFalse(DB::getSchemaBuilder()->hasTable('people'));
    }

    public function testMigrateWithVerboseOutput()
    {
        $this->output->setVerbosity(OutputInterface::VERBOSITY_VERBOSE);

        Event::listen(MigrationStarted::class, fn (MigrationStarted $event) => $this->output->writeln("Output from $event->name"));

        $this->subject->run([__DIR__.'/Fixtures']);

        $output = $this->output->fetch();

        $this->assertMatchesRegularExpression(
            '/2014_10_12_000000_create_people_table \.+ RUNNING *\ROutput from 2014_10_12_000000_create_people_table\R  2014_10_12_000000_create_people_table \.+ \S+ DONE/',
            $output
        );
        $this->assertMatchesRegularExpression('/2017_10_04_000000_add_age_to_people \.+ \S+ SKIPPED/', $output);
        $this->assertDoesNotMatchRegularExpression('/2017_10_04_000000_add_age_to_people \.+ RUNNING/', $output);

        $this->assertTrue(DB::getSchemaBuilder()->hasColumn('people', 'last_name'));
    }

    public function testMigrateWithVerboseOutputWhenMigrationFails()
    {
        $this->output->setVerbosity(OutputInterface::VERBOSITY_VERBOSE);

        try {
            $this->subject->run([__DIR__.'/../Database/Fixtures/FailingMigrations']);

            $this->fail('The migration exception was not rethrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Jack ruined this migration', $e->getMessage());
        }

        $this->assertMatchesRegularExpression(
            '/2014_10_14_000000_failing_migration \.+ RUNNING *\R  2014_10_14_000000_failing_migration \.+ \S+ FAIL/',
            $this->output->fetch()
        );
    }

    public function testRollbackWithVerboseOutput()
    {
        $this->getConnection()->statement('CREATE TABLE people(id INT, first_name VARCHAR, last_name VARCHAR);');
        $this->subject->getRepository()->log('2014_10_12_000000_create_people_table', 1);

        $this->output->setVerbosity(OutputInterface::VERBOSITY_VERBOSE);

        Event::listen(MigrationStarted::class, fn (MigrationStarted $event) => $this->output->writeln("Output from $event->name"));

        $this->subject->rollback([__DIR__.'/Fixtures']);

        $this->assertMatchesRegularExpression(
            '/2014_10_12_000000_create_people_table \.+ RUNNING *\ROutput from 2014_10_12_000000_create_people_table\R  2014_10_12_000000_create_people_table \.+ \S+ DONE/',
            $this->output->fetch()
        );

        $this->assertFalse(DB::getSchemaBuilder()->hasTable('people'));
    }

    public function testPretendMigrate()
    {
        $this->expectInfo('Running migrations on database [:memory:] (connection: testing).');

        $this->expectTwoColumnDetail('CreatePeopleTable');
        $this->expectBulletList([
            'create table "people" ("id" integer primary key autoincrement not null, "name" varchar not null, "email" varchar not null, "password" varchar not null, "remember_token" varchar, "created_at" datetime, "updated_at" datetime)',
            'create unique index "people_email_unique" on "people" ("email")',
        ]);

        $this->expectTwoColumnDetail('ModifyPeopleTable');
        $this->expectBulletList(['alter table "people" add column "first_name" varchar']);

        $this->expectTwoColumnDetail('2016_10_04_000000_modify_people_table');
        $this->expectBulletList(['alter table "people" add column "last_name" varchar']);

        $this->subject->run([__DIR__.'/Fixtures'], ['pretend' => true]);
        $this->assertExpectedOutput();

        $this->assertFalse(DB::getSchemaBuilder()->hasTable('people'));
    }

    public function testIgnorePretendModeForCallbackData()
    {
        // Create two tables with different columns so that we can query it later
        // with the new method DB::withoutPretending().

        Schema::create('table_1', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('column_1');
        });

        Schema::create('table_2', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('column_2')->default('default_value');
        });

        // From here on we simulate to be in pretend mode. This normally is done by
        // running the migration with the option --pretend.

        DB::pretend(function (): void {
            // Returns an empty array because we are in pretend mode.
            $tablesEmpty = DB::select("SELECT name FROM sqlite_master WHERE type='table'");

            $this->assertSame([], $tablesEmpty);

            // Returns an array with two tables because we ignore pretend mode.
            $tablesList = DB::withoutPretending(function (): array {
                return DB::select("SELECT name FROM sqlite_master WHERE type='table'");
            });

            $this->assertNotSame([], $tablesList);

            // The following would not be possible in pretend mode, if the
            // method DB::withoutPretending() would not exists,
            // because nothing is executed in pretend mode.
            foreach ($tablesList as $table) {
                if (in_array($table->name, ['sqlite_sequence', 'migrations'])) {
                    continue;
                }

                $columnsEmpty = DB::select("PRAGMA table_info($table->name)");

                $this->assertSame([], $columnsEmpty);

                $columnsList = DB::withoutPretending(function () use ($table): array {
                    return DB::select("PRAGMA table_info($table->name)");
                });

                $this->assertNotSame([], $columnsList);
                $this->assertCount(2, $columnsList);

                // Confirm that we are still in pretend mode. This column should
                // not be added. We query the table columns again to ensure the
                // count is still two.
                DB::statement("ALTER TABLE $table->name ADD COLUMN column_3 varchar(255) DEFAULT 'default_value' NOT NULL");

                $columnsList = DB::withoutPretending(function () use ($table): array {
                    return DB::select("PRAGMA table_info($table->name)");
                });

                $this->assertCount(2, $columnsList);
            }
        });

        Schema::dropIfExists('table_1');
        Schema::dropIfExists('table_2');
    }

    public function testIgnorePretendModeForCallbackOutputDynamicContentIsShown()
    {
        // Persist data to table we can work with.
        $this->expectInfo('Running migrations on database [:memory:] (connection: testing).');
        $this->expectTask('2014_10_12_000000_create_people_is_dynamic_table', 'DONE');

        $this->subject->run([__DIR__.'/Fixtures/pretending/2014_10_12_000000_create_people_is_dynamic_table.php'], ['pretend' => false]);

        $this->assertTrue(DB::getSchemaBuilder()->hasTable('people'));

        // Test the actual functionality.
        $this->expectInfo('Running migrations on database [:memory:] (connection: testing).');
        $this->expectTwoColumnDetail('DynamicContentIsShown');
        $this->expectBulletList([
            'create table "blogs" ("id" integer primary key autoincrement not null, "url" varchar, "name" varchar)',
            'insert into "blogs" ("url") values (\'www.janedoe.com\'), (\'www.johndoe.com\')',
            'ALTER TABLE \'pseudo_table_name\' MODIFY \'column_name\' VARCHAR(191)',
            'select * from "people"',
            'insert into "blogs" ("id", "name") values (1, \'Jane Doe Blog\')',
            'insert into "blogs" ("id", "name") values (2, \'John Doe Blog\')',
        ]);

        $this->subject->run([__DIR__.'/Fixtures/pretending/2023_10_17_000000_dynamic_content_is_shown.php'], ['pretend' => true]);
        $this->assertExpectedOutput();

        $this->assertFalse(DB::getSchemaBuilder()->hasTable('blogs'));

        Schema::dropIfExists('people');
    }

    public function testIgnorePretendModeForCallbackOutputDynamicContentNotShown()
    {
        // Persist data to table we can work with.
        $this->expectInfo('Running migrations on database [:memory:] (connection: testing).');
        $this->expectTask('2014_10_12_000000_create_people_non_dynamic_table', 'DONE');

        $this->subject->run([__DIR__.'/Fixtures/pretending/2014_10_12_000000_create_people_non_dynamic_table.php'], ['pretend' => false]);
        $this->assertExpectedOutput();

        $this->assertTrue(DB::getSchemaBuilder()->hasTable('people'));

        // Test the actual functionality.
        $this->expectInfo('Running migrations on database [:memory:] (connection: testing).');
        $this->expectTwoColumnDetail('DynamicContentNotShown');
        $this->expectBulletList([
            'create table "blogs" ("id" integer primary key autoincrement not null, "url" varchar, "name" varchar)',
            'insert into "blogs" ("url") values (\'www.janedoe.com\'), (\'www.johndoe.com\')',
            'ALTER TABLE \'pseudo_table_name\' MODIFY \'column_name\' VARCHAR(191)',
            'select * from "people"',
        ]);

        $this->subject->run([__DIR__.'/Fixtures/pretending/2023_10_17_000000_dynamic_content_not_shown.php'], ['pretend' => true]);
        $this->assertExpectedOutput();

        $this->assertFalse(DB::getSchemaBuilder()->hasTable('blogs'));

        Schema::dropIfExists('people');
    }

    protected function expectInfo($message): void
    {
        $this->expectedLines[] = $message;
    }

    protected function expectTwoColumnDetail($first, $second = null): void
    {
        $this->expectedLines[] = $first;

        if ($second) {
            $this->expectedLines[] = $second;
        }
    }

    protected function expectBulletList($elements): void
    {
        foreach ($elements as $element) {
            $this->expectedLines[] = "⇂ $element";
        }
    }

    protected function expectTask($description, $result): void
    {
        $this->expectedLines[] = $description;
        $this->expectedLines[] = $result;
    }

    protected function assertExpectedOutput(): void
    {
        $output = $this->output->fetch();

        foreach ($this->expectedLines as $expected) {
            $this->assertStringContainsString($expected, $output);
        }

        $this->expectedLines = [];
    }
}
