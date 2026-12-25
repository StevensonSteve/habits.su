<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;
use Throwable;

final class TelegramNotifierDsnEnvVarProcessor implements EnvVarProcessorInterface
{
    public function getEnv(string $prefix, string $name, \Closure $getEnv): string
    {
        $token = $this->readEnv($getEnv, 'TELEGRAM_BOT_TOKEN');
        $chatId = $this->readEnv($getEnv, 'TELEGRAM_CHAT_ID');

        if ($token === '' || $chatId === '') {
            return 'null://null';
        }

        return sprintf('telegram://%s@default?channel=%s', $token, rawurlencode($chatId));
    }

    /**
     * @return array<string, string>
     */
    public static function getProvidedTypes(): array
    {
        return [
            'telegram_dsn' => 'string',
        ];
    }

    private function readEnv(\Closure $getEnv, string $name): string
    {
        try {
            return trim((string) $getEnv($name));
        } catch (Throwable) {
            return '';
        }
    }
}
