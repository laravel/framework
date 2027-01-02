<?php

namespace Illuminate\Tests\Mail;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Mail\MailManager;
use Illuminate\Mail\Transport\MailKiteTransport;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class MailMailKiteTransportTest extends TestCase
{
    public function testGetTransport(): void
    {
        $container = new Container;

        $container->singleton('config', function (): Repository {
            return new Repository([
                'services' => [
                    'mailkite' => [
                        'key' => 'test-key',
                    ],
                ],
            ]);
        });

        $manager = new MailManager($container);

        $transport = $manager->createSymfonyTransport(['transport' => 'mailkite']);

        $this->assertInstanceOf(MailKiteTransport::class, $transport);
        $this->assertSame('mailkite', (string) $transport);
    }

    public function testGetTransportUsesPerMailerKey(): void
    {
        $container = new Container;

        $container->singleton('config', function (): Repository {
            return new Repository([
                'services' => [
                    'mailkite' => [
                        'key' => 'services-key',
                    ],
                ],
            ]);
        });

        $manager = new MailManager($container);

        $transport = $manager->createSymfonyTransport([
            'transport' => 'mailkite',
            'key' => 'mailer-key',
        ]);

        $this->assertInstanceOf(MailKiteTransport::class, $transport);
    }

    public function testSend(): void
    {
        $requestBody = null;
        $requestUrl = null;
        $requestHeaders = null;

        $client = new MockHttpClient(function ($method, $url, $options) use (&$requestBody, &$requestUrl, &$requestHeaders): MockResponse {
            $requestUrl = $url;
            $requestBody = json_decode($options['body'], true);
            $requestHeaders = $options['normalized_headers'];

            return new MockResponse(json_encode([
                'id' => 'mk_message_123',
                'status' => 'sent',
            ]), ['http_code' => 200]);
        });

        $transport = new MailKiteTransport('test-key', $client);

        $message = new Email;
        $message->subject('Test subject');
        $message->html('<p>Hello</p>');
        $message->text('Hello');
        $message->sender('sender@example.com');
        $message->to('me@example.com');
        $message->cc('cc@example.com');
        $message->bcc('bcc@example.com');
        $message->replyTo('taylor@example.com');
        $message->getHeaders()->addTextHeader('X-Custom-Header', 'CustomValue');

        $sentMessage = $transport->send($message);

        $this->assertSame('https://api.mailkite.dev/v1/send', $requestUrl);
        $this->assertSame('sender@example.com', $requestBody['from']);
        $this->assertSame(['me@example.com'], $requestBody['to']);
        $this->assertSame(['cc@example.com'], $requestBody['cc']);
        $this->assertSame(['bcc@example.com'], $requestBody['bcc']);
        $this->assertSame('taylor@example.com', $requestBody['replyTo']);
        $this->assertSame('Test subject', $requestBody['subject']);
        $this->assertSame('<p>Hello</p>', $requestBody['html']);
        $this->assertSame('Hello', $requestBody['text']);
        $this->assertSame('CustomValue', $requestBody['headers']['X-Custom-Header']);
        $this->assertArrayNotHasKey('attachments', $requestBody);
        $this->assertArrayHasKey('authorization', $requestHeaders);
        $this->assertSame(['Authorization: Bearer test-key'], $requestHeaders['authorization']);
        $this->assertSame('mk_message_123', $sentMessage->getMessageId());
        $this->assertSame(
            'mk_message_123',
            $sentMessage->getOriginalMessage()->getHeaders()->get('X-MailKite-Message-ID')?->getBodyAsString()
        );
    }

    public function testSendWithMinimalPayload(): void
    {
        $requestBody = null;

        $client = new MockHttpClient(function ($method, $url, $options) use (&$requestBody): MockResponse {
            $requestBody = json_decode($options['body'], true);

            return new MockResponse(json_encode([
                'id' => 'mk_message_123',
                'status' => 'sent',
            ]), ['http_code' => 200]);
        });

        $transport = new MailKiteTransport('test-key', $client);

        $message = new Email;
        $message->subject('Minimal');
        $message->text('Hello');
        $message->sender('sender@example.com');
        $message->to('me@example.com');

        $transport->send($message);

        $this->assertSame([
            'from' => 'sender@example.com',
            'to' => ['me@example.com'],
            'subject' => 'Minimal',
            'text' => 'Hello',
        ], $requestBody);
    }

    public function testSendWithNamedAddresses(): void
    {
        $requestBody = null;

        $client = new MockHttpClient(function ($method, $url, $options) use (&$requestBody): MockResponse {
            $requestBody = json_decode($options['body'], true);

            return new MockResponse(json_encode([
                'id' => 'mk_message_123',
                'status' => 'sent',
            ]), ['http_code' => 200]);
        });

        $transport = new MailKiteTransport('test-key', $client);

        $message = new Email;
        $message->subject('Test subject');
        $message->text('Hello');
        $message->sender(new Address('sender@example.com', 'Taylor Otwell'));
        $message->to(new Address('me@example.com', 'Taylor Otwell'));
        $message->replyTo(new Address('taylor@example.com', 'Taylor Otwell'));

        $transport->send($message);

        $this->assertSame('"Taylor Otwell" <sender@example.com>', $requestBody['from']);
        $this->assertSame(['"Taylor Otwell" <me@example.com>'], $requestBody['to']);
        $this->assertSame('"Taylor Otwell" <taylor@example.com>', $requestBody['replyTo']);
    }

    public function testSendWithMultipleReplyToAddresses(): void
    {
        $requestBody = null;

        $client = new MockHttpClient(function ($method, $url, $options) use (&$requestBody): MockResponse {
            $requestBody = json_decode($options['body'], true);

            return new MockResponse(json_encode([
                'id' => 'mk_message_123',
                'status' => 'sent',
            ]), ['http_code' => 200]);
        });

        $transport = new MailKiteTransport('test-key', $client);

        $message = new Email;
        $message->subject('Test subject');
        $message->text('Hello');
        $message->sender('sender@example.com');
        $message->to('me@example.com');
        $message->replyTo('taylor@example.com', 'support@example.com');

        $transport->send($message);

        $this->assertArrayNotHasKey('replyTo', $requestBody);
        $this->assertSame('taylor@example.com, support@example.com', $requestBody['headers']['Reply-To']);
    }

    public function testSendWithAttachment(): void
    {
        $requestBody = null;

        $client = new MockHttpClient(function ($method, $url, $options) use (&$requestBody): MockResponse {
            $requestBody = json_decode($options['body'], true);

            return new MockResponse(json_encode([
                'id' => 'mk_message_123',
                'status' => 'sent',
            ]), ['http_code' => 200]);
        });

        $transport = new MailKiteTransport('test-key', $client);

        $message = new Email;
        $message->subject('With attachment');
        $message->text('See attached');
        $message->sender('sender@example.com');
        $message->to('me@example.com');
        $message->attach('file contents', 'document.txt', 'text/plain');

        $transport->send($message);

        $this->assertCount(1, $requestBody['attachments']);
        $this->assertSame('document.txt', $requestBody['attachments'][0]['filename']);
        $this->assertSame('text/plain', $requestBody['attachments'][0]['contentType']);
        $this->assertSame('file contents', base64_decode($requestBody['attachments'][0]['content'], true));
    }

    public function testSendThrowsOnInlineAttachment(): void
    {
        $client = new MockHttpClient(function (): MockResponse {
            return new MockResponse('{}', ['http_code' => 200]);
        });

        $transport = new MailKiteTransport('test-key', $client);

        $message = new Email;
        $message->subject('With inline attachment');
        $message->html('<img src="cid:image.png">');
        $message->sender('sender@example.com');
        $message->to('me@example.com');
        $message->embed('file contents', 'image.png', 'image/png');

        $this->expectExceptionObject(new TransportException('MailKite does not support inline attachments with a Content-ID.'));

        $transport->send($message);
    }

    public function testSendThrowsOnApiFailure(): void
    {
        $client = new MockHttpClient(function (): MockResponse {
            return new MockResponse(json_encode([
                'error' => 'invalid_request: missing from',
            ]), ['http_code' => 400]);
        });

        $transport = new MailKiteTransport('test-key', $client);

        $message = new Email;
        $message->subject('Fail');
        $message->text('Body');
        $message->sender('sender@example.com');
        $message->to('me@example.com');

        $this->expectExceptionObject(new TransportException('invalid_request: missing from', 400));

        $transport->send($message);
    }

    public function testSendWrapsHttpClientException(): void
    {
        $client = new MockHttpClient(function (): MockResponse {
            throw new RuntimeException('Connection refused');
        });

        $transport = new MailKiteTransport('test-key', $client);

        $message = new Email;
        $message->subject('Fail');
        $message->text('Body');
        $message->sender('sender@example.com');
        $message->to('me@example.com');

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Request to MailKite API failed. Reason: Connection refused.');

        $transport->send($message);
    }
}
