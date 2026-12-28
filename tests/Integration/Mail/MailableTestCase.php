<?php

namespace Illuminate\Tests\Integration\Mail;

use DOMDocument;
use DOMXPath;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\HtmlString;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class MailableTestCase extends TestCase
{
    /** {@inheritdoc} */
    #[\Override]
    protected function defineEnvironment($app): void
    {
        $app['view']->addLocation(__DIR__.'/Fixtures');
    }

    #[DataProvider('markdownEncodedDataProvider')]
    public function testItCanAssertMarkdownEncodedString($given, $expected): void
    {
        $mailable = new class($given) extends Mailable
        {
            public function __construct(public string $message)
            {
                //
            }

            public function envelope(): Envelope
            {
                return new Envelope(
                    subject: 'My basic title',
                );
            }

            public function content(): Content
            {
                return new Content(
                    markdown: 'message',
                );
            }
        };

        $mailable->assertSeeInHtml($expected, false);
    }

    public static function markdownEncodedDataProvider()
    {
        yield ['[Laravel](https://laravel.com)', 'My message is: [Laravel](https://laravel.com)'];

        yield [
            '![Welcome to Laravel](https://laravel.com/assets/img/welcome/background.svg)',
            'My message is: ![Welcome to Laravel](https://laravel.com/assets/img/welcome/background.svg)',
        ];

        yield [
            'Visit https://laravel.com/docs to browse the documentation',
            'My message is: Visit https://laravel.com/docs to browse the documentation',
        ];

        yield [
            'Visit <https://laravel.com/docs> to browse the documentation',
            'My message is: Visit &lt;https://laravel.com/docs&gt; to browse the documentation',
        ];

        yield [
            'Visit <span>https://laravel.com/docs</span> to browse the documentation',
            'My message is: Visit &lt;span&gt;https://laravel.com/docs&lt;/span&gt; to browse the documentation',
        ];
    }

    #[DataProvider('htmlActionTextDataProvider')]
    public function testNotificationActionTextIsEscapedInSubcopy($actionText)
    {
        $html = (string) (new MailMessage)
            ->line('You have been invited to a team.')
            ->action($actionText, 'https://laravel.com/accept')
            ->render();

        $xpath = $this->xpathFor($html);

        $this->assertSame(0, $xpath->query('//*[@onerror]')->length);
        $this->assertSame(0, $xpath->query('//img[contains(@src, "evil.example")]')->length);
        $this->assertSame(0, $xpath->query('//a[contains(@href, "evil.example")]')->length);

        $this->assertStringContainsString(
            'If you\'re having trouble clicking the "'.$actionText.'" button',
            $xpath->query('//table[contains(@class, "subcopy")]')->item(0)->textContent
        );
    }

    public static function htmlActionTextDataProvider()
    {
        yield 'event handler' => ['<img src=x onerror=alert(1)>'];
        yield 'html image' => ['<img src="https://evil.example/t.gif">'];
        yield 'html link' => ['<a href="https://evil.example">Sign in</a>'];
        yield 'html block' => ['<table><tr><td>Payment received. <a href="https://evil.example/login">Update billing</a></td></tr></table>'];
        yield 'ampersand' => ['Tom & Jerry'];
    }

    public function testNotificationSubcopyRendersHtmlInTranslation(): void
    {
        Lang::addLines([
            "*.If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\ninto your web browser:" => '<strong>Trouble</strong> with ":actionText"?',
        ], 'en');

        $html = (string) (new MailMessage)->action('Accept', 'https://laravel.com/accept')->render();

        $this->assertSame('Trouble', $this->xpathFor($html)->evaluate('string(//table[contains(@class, "subcopy")]//strong)'));
    }

    public function testNotificationSubcopyRendersHtmlStringActionText(): void
    {
        $html = (string) (new MailMessage)->action(new HtmlString('<em>Accept</em>'), 'https://laravel.com/accept')->render();

        $this->assertSame('Accept', $this->xpathFor($html)->evaluate('string(//table[contains(@class, "subcopy")]//em)'));
    }

    protected function xpathFor(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR);

        return new DOMXPath($document);
    }
}
