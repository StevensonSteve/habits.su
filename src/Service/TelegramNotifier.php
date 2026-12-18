<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

final class TelegramNotifier
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'default::TELEGRAM_BOT_TOKEN')]
        private readonly string $botToken,
        #[Autowire(env: 'default::TELEGRAM_CHAT_ID')]
        private readonly string $chatId,
    ) {}

    public function notify(string $text): void
    {
        if ($this->botToken === '' || $this->chatId === '') {
            return;
        }

        try {
            $response = $this->httpClient->request(
                'POST',
                sprintf('https://api.telegram.org/bot%s/sendMessage', $this->botToken),
                [
                    'timeout' => 3,
                    'json' => [
                        'chat_id' => $this->chatId,
                        'text' => $text,
                        'parse_mode' => 'HTML',
                    ],
                ],
            );

            $status = $response->getStatusCode();
            if ($status >= 400) {
                $this->logger->warning('Telegram notify failed', [
                    'status' => $status,
                    'body' => $response->getContent(false),
                ]);
            }
        } catch (Throwable $exception) {
            $this->logger->warning('Telegram notify failed', [
                'exception' => $exception,
            ]);
        }
    }
}
