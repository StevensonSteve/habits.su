<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Record\RecordNotifyDto;
use App\Enum\ActivityUnit;
use Psr\Log\LoggerInterface;
use Throwable;

final class RecordCreatedNotifyService
{
    public function __construct(
        private readonly TelegramNotifier $telegramNotifier,
        private readonly LoggerInterface $logger,
    ) {}

    public function notify(RecordNotifyDto $dto): void
    {
        $this->send(
            $dto->userName,
            $dto->activityName,
            $dto->amount,
            $dto->unit,
            $dto->description,
            deleted: false,
        );
    }

    public function notifyDeleted(RecordNotifyDto $dto): void
    {
        $this->send(
            $dto->userName,
            $dto->activityName,
            $dto->amount,
            $dto->unit,
            $dto->description,
            deleted: true,
        );
    }

    private function send(
        string $userName,
        string $activityName,
        float $amount,
        ActivityUnit $unit,
        string $description,
        bool $deleted,
    ): void {
        try {
            $message = sprintf(
                '<b>%s</b>%s · %s · <b>%s</b> %s',
                htmlspecialchars($userName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                $deleted ? ' удалил' : '',
                htmlspecialchars($activityName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars($unit->format($amount), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars($unit->label(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            );

            $description = trim($description);
            if ($description !== '') {
                $message .= "\n\n" . htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }

            $this->telegramNotifier->notify($message);
        } catch (Throwable $exception) {
            $this->logger->warning('Record telegram notify failed', [
                'exception' => $exception,
            ]);
        }
    }
}
