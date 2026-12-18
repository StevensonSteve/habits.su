<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Record\RecordCreatedNotifyDto;

final class RecordCreatedNotifyService
{
    public function __construct(
        private readonly TelegramNotifier $telegramNotifier,
    ) {}

    public function notify(RecordCreatedNotifyDto $dto): void
    {
        $message = sprintf(
            '<b>%s</b> · %s · <b>%s</b> %s',
            htmlspecialchars($dto->userName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            htmlspecialchars($dto->activityName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            htmlspecialchars($dto->unit->format($dto->amount), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            htmlspecialchars($dto->unit->label(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        );

        $description = trim($dto->description);
        if ($description !== '') {
            $message .= "\n\n" . htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $this->telegramNotifier->notify($message);
    }
}
