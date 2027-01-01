<?php

namespace Illuminate\Tests\Integration\Generators;

class WorkflowMakeCommandTest extends TestCase
{
    protected $files = [
        'app/Workflows/OnboardUser.php',
        'tests/Feature/Workflows/OnboardUserTest.php',
    ];

    public function testItCanGenerateWorkflowFile()
    {
        $this->artisan('make:workflow', ['name' => 'OnboardUser'])
            ->assertExitCode(0);

        $this->assertFileContains([
            'namespace App\Workflows;',
            'use Illuminate\Workflow\Attributes\Name;',
            'use Illuminate\Workflow\Run;',
            'use Illuminate\Workflow\Workflow;',
            "#[Name('onboard-user')]",
            'class OnboardUser extends Workflow',
            'public function handle(Run $run): void',
        ], 'app/Workflows/OnboardUser.php');

        $this->assertFilenameNotExists('tests/Feature/Workflows/OnboardUserTest.php');
    }

    public function testItCanGenerateWorkflowFileWithTest()
    {
        $this->artisan('make:workflow', ['name' => 'OnboardUser', '--test' => true])
            ->assertExitCode(0);

        $this->assertFilenameExists('app/Workflows/OnboardUser.php');
        $this->assertFilenameExists('tests/Feature/Workflows/OnboardUserTest.php');
    }
}
