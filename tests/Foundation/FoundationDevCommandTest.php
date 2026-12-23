<?php

namespace Illuminate\Tests\Foundation;

use Illuminate\Foundation\DevCommand;
use Illuminate\Foundation\DevCommandColor;
use PHPUnit\Framework\TestCase;

final class FoundationDevCommandTest extends TestCase
{
    public function testNameDefaultsToFirstWordOfCommand(): void
    {
        $command = new DevCommand('php artisan serve', []);

        $this->assertSame('php', $command->name());
    }

    public function testNameCanBeExplicitlySet(): void
    {
        $command = new DevCommand('php artisan serve', [], 'server');

        $this->assertSame('server', $command->name());
    }

    public function testToArrayReturnsCommandDetails(): void
    {
        $command = new DevCommand('php artisan serve', [], 'server');

        $this->assertSame([
            'command' => 'php artisan serve',
            'name' => 'server',
            'color' => null,
            'source' => [],
            'priority' => DevCommand::PRIORITY_USERLAND,
        ], $command->toArray());
    }

    public function testColorCanBeSet(): void
    {
        $command = new DevCommand('php artisan serve', [], 'server');
        $result = $command->color('#ff0000');

        $this->assertSame($command, $result);
        $this->assertSame('#ff0000', $command->toArray()['color']);
    }

    public function testBlueColor(): void
    {
        $command = new DevCommand('cmd', [], 'test');
        $result = $command->blue();

        $this->assertSame($command, $result);
        $this->assertSame(DevCommandColor::BLUE->value, $command->toArray()['color']);
    }

    public function testPurpleColor(): void
    {
        $command = new DevCommand('cmd', [], 'test');
        $command->purple();

        $this->assertSame(DevCommandColor::PURPLE->value, $command->toArray()['color']);
    }

    public function testPinkColor(): void
    {
        $command = new DevCommand('cmd', [], 'test');
        $command->pink();

        $this->assertSame(DevCommandColor::PINK->value, $command->toArray()['color']);
    }

    public function testOrangeColor(): void
    {
        $command = new DevCommand('cmd', [], 'test');
        $command->orange();

        $this->assertSame(DevCommandColor::ORANGE->value, $command->toArray()['color']);
    }

    public function testGreenColor(): void
    {
        $command = new DevCommand('cmd', [], 'test');
        $command->green();

        $this->assertSame(DevCommandColor::GREEN->value, $command->toArray()['color']);
    }

    public function testYellowColor(): void
    {
        $command = new DevCommand('cmd', [], 'test');
        $command->yellow();

        $this->assertSame(DevCommandColor::YELLOW->value, $command->toArray()['color']);
    }

    public function testColorMethodsAreFluent(): void
    {
        $command = new DevCommand('cmd', [], 'test');

        $this->assertSame($command, $command->blue());
        $this->assertSame($command, $command->purple());
        $this->assertSame($command, $command->pink());
        $this->assertSame($command, $command->orange());
        $this->assertSame($command, $command->green());
        $this->assertSame($command, $command->yellow());
    }
}
