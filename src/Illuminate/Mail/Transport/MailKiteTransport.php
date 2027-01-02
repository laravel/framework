<?php

namespace Illuminate\Mail\Transport;

use Exception;
use SensitiveParameter;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;
use Symfony\Contracts\HttpClient\HttpClientInterface;

use function count;
use function in_array;
use function is_int;
use function sprintf;

class MailKiteTransport extends AbstractTransport
{
    /**
     * The HTTP Client instance.
     */
    protected HttpClientInterface $client;

    /**
     * Create a new MailKite transport instance.
     */
    public function __construct(
        #[SensitiveParameter] protected string $key,
        ?HttpClientInterface $client = null,
    ) {
        parent::__construct();

        $this->client = $client ?? HttpClient::create();
    }

    /**
     * {@inheritDoc}
     *
     * @throws TransportException
     */
    protected function doSend(SentMessage $message): void
    {
        try {
            $response = $this->client->request('POST', 'https://api.mailkite.dev/v1/send', [
                'auth_bearer' => $this->key,
                'headers' => ['Accept' => 'application/json'],
                'json' => $this->getPayload($message),
            ]);

            $result = $response->toArray(false);
        } catch (Exception $exception) {
            throw new TransportException(
                sprintf('Request to MailKite API failed. Reason: %s.', $exception->getMessage()),
                is_int($exception->getCode()) ? $exception->getCode() : 0,
                $exception,
            );
        }

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new TransportException(
                $result['error'] ?? $result['message'] ?? 'Unknown error',
                $response->getStatusCode(),
            );
        }

        $messageId = $result['id'] ?? null;

        if ($messageId !== null) {
            $message->setMessageId($messageId);

            if ($message->getOriginalMessage() instanceof \Symfony\Component\Mime\Message) {
                $message->getOriginalMessage()->getHeaders()->addHeader('X-MailKite-Message-ID', $messageId);
            }
        }
    }

    /**
     * Get the MailKite payload for the given message.
     */
    protected function getPayload(SentMessage $message): array
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $envelope = $message->getEnvelope();

        $headers = $this->getCustomHeaders($email);

        $replyTo = $email->getReplyTo();

        $payload = [
            'from' => $envelope->getSender()->toString(),
            'to' => $this->stringifyAddresses($this->getRecipients($email, $envelope)),
            'cc' => $this->stringifyAddresses($email->getCc()),
            'bcc' => $this->stringifyAddresses($email->getBcc()),
            'subject' => $email->getSubject(),
            'html' => $email->getHtmlBody(),
            'text' => $email->getTextBody(),
            'headers' => $headers,
            'attachments' => $this->getAttachments($email),
        ];

        if (count($replyTo) === 1) {
            $payload['replyTo'] = $replyTo[0]->toString();
        } elseif (count($replyTo) > 1) {
            $payload['headers']['Reply-To'] = implode(', ', array_map(fn (Address $address) => $address->toString(), $replyTo));
        }

        return array_filter(
            $payload,
            fn ($value): bool => $value !== null && $value !== [] && $value !== ''
        );
    }

    /**
     * Get the recipients without CC or BCC.
     */
    protected function getRecipients(Email $email, Envelope $envelope): array
    {
        return array_filter($envelope->getRecipients(), function (Address $address) use ($email): bool {
            return in_array($address, array_merge($email->getCc(), $email->getBcc()), true) === false;
        });
    }

    /**
     * Get the custom headers for the email, excluding the standard ones.
     */
    protected function getCustomHeaders(Email $email): array
    {
        $headers = [];

        $headersToBypass = ['from', 'to', 'cc', 'bcc', 'reply-to', 'sender', 'subject', 'content-type'];

        foreach ($email->getHeaders()->all() as $name => $header) {
            if (in_array($name, $headersToBypass, true)) {
                continue;
            }

            $headers[$header->getName()] = $header->getBodyAsString();
        }

        return $headers;
    }

    /**
     * Get the attachments formatted for the MailKite API.
     */
    protected function getAttachments(Email $email): array
    {
        $attachments = [];

        foreach ($email->getAttachments() as $attachment) {
            $headers = $attachment->getPreparedHeaders();
            $disposition = $headers->getHeaderBody('Content-Disposition') ?: 'attachment';

            if ($disposition === 'inline') {
                throw new TransportException('MailKite does not support inline attachments with a Content-ID.');
            }

            $attachments[] = [
                'filename' => $headers->getHeaderParameter('Content-Disposition', 'filename'),
                'content' => str_replace("\r\n", '', $attachment->bodyToString()),
                'contentType' => $headers->get('Content-Type')->getBody(),
            ];
        }

        return $attachments;
    }

    /**
     * Get the string representation of the transport.
     */
    public function __toString(): string
    {
        return 'mailkite';
    }
}
