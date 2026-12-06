<?php

namespace Illuminate\Tests\Integration\Database\MariaDb;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\RequiresOperatingSystem;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresOperatingSystem('Linux|Darwin')]
#[RequiresPhpExtension('pdo_mysql')]
class InetColumnsTest extends MariaDbTestCase
{
    protected function afterRefreshingDatabase()
    {
        Schema::create('hosts', function (Blueprint $table) {
            $table->id();
            $table->inet4('ipv4')->nullable();
            $table->inet6('ipv6')->nullable();
        });
    }

    protected function destroyDatabaseMigrations()
    {
        Schema::drop('hosts');
    }

    public function testInetColumnsUseNativeTypes()
    {
        $columns = collect(Schema::getColumns('hosts'))->keyBy('name');

        $this->assertSame('inet4', $columns['ipv4']['type_name']);
        $this->assertSame('inet6', $columns['ipv6']['type_name']);
    }

    public function testInetColumnsStoreAndCompareAddresses()
    {
        DB::table('hosts')->insert([
            ['ipv4' => '192.168.1.200', 'ipv6' => '2001:0db8:0000:0000:0000:0000:0000:0001'],
            ['ipv4' => '10.0.0.5', 'ipv6' => 'fe80::1'],
        ]);

        $this->assertSame(['10.0.0.5', '192.168.1.200'], DB::table('hosts')->orderBy('ipv4')->pluck('ipv4')->all());
        $this->assertSame('2001:db8::1', DB::table('hosts')->where('ipv4', '192.168.1.200')->value('ipv6'));
        $this->assertSame(1, DB::table('hosts')->whereBetween('ipv4', ['192.168.1.0', '192.168.1.255'])->count());
    }

    public function testInet4ColumnRejectsIpv6Addresses()
    {
        $this->expectException(QueryException::class);

        DB::table('hosts')->insert(['ipv4' => '2001:db8::1']);
    }
}
