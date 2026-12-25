<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Dto\Record\RecordNotifyDto;
use App\Service\RecordCreatedNotifyService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class RecordNotifyHandler
{
    public function __construct(
        private RecordCreatedNotifyService $notifyService,
    ) {}

    public function __invoke(RecordNotifyDto $dto): void
    {
        $this->notifyService->notify($dto);

        if (!$dto->deleted) {
            $this->notifyService->notifyCategoryDayComplete($dto);
        }
    }
}
