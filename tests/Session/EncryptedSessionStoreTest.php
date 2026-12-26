<?php

namespace Illuminate\Tests\Session;

use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Session\EncryptedStore;
use JMac\Testing\Double;
use JMac\Testing\Integrations\PHPUnit\VerifiesDoubles;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use SessionHandlerInterface;

class EncryptedSessionStoreTest extends TestCase
{
    use VerifiesDoubles;

    public function testSessionIsProperlyEncrypted()
    {
        $session = $this->getSession();
        $session->getEncrypter()->expects('decrypt')->with(serialize([]))->returns(serialize([]));
        $session->getHandler()->expects('read')->returns(serialize([]));
        $session->start();
        $session->put('foo', 'bar');
        $session->flash('baz', 'boom');
        $session->now('qux', 'norf');
        $serialized = serialize([
            '_token' => $session->token(),
            'foo' => 'bar',
            'baz' => 'boom',
            '_flash' => [
                'new' => [],
                'old' => ['baz'],
            ],
        ]);
        $session->getEncrypter()->expects('encrypt')->with($serialized)->returns($serialized);
        $session->getHandler()->expects('write')->with(
            $this->getSessionId(),
            $serialized
        )->returns(true);
        $session->save();

        $this->assertFalse($session->isStarted());
    }

    public function testUnchangedSessionIsNotEncryptedOrWrittenWithinTheWriteInterval()
    {
        $serialized = serialize([
            '_token' => 'token',
            '_flash' => ['new' => [], 'old' => []],
            '_saved_at' => time(),
        ]);

        $session = new EncryptedStore($this->getSessionName(), Double::for(SessionHandlerInterface::class), Double::for(Encrypter::class), $this->getSessionId(), 'php', 60);
        $session->getHandler()->expects('read')->returns('encrypted');
        $session->getEncrypter()->expects('decrypt')->with('encrypted')->returns($serialized);
        $session->getEncrypter()->expects('encrypt')->never();
        $session->getHandler()->expects('write')->never();
        $session->start();

        $session->save();

        $this->assertFalse($session->isStarted());
    }

    public function getSession()
    {
        $reflection = new ReflectionClass(EncryptedStore::class);

        return $reflection->newInstanceArgs($this->getMocks());
    }

    public function getMocks()
    {
        return [
            $this->getSessionName(),
            Double::for(SessionHandlerInterface::class),
            Double::for(Encrypter::class),
            $this->getSessionId(),
        ];
    }

    public function getSessionId()
    {
        return 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
    }

    public function getSessionName()
    {
        return 'name';
    }
}
