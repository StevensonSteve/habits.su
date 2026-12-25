<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Record\RecordNotifyDto;
use App\Entity\User;
use App\Enum\ActivityUnit;
use App\Repository\ActivityRepository;
use App\Repository\RecordRepository;
use App\Security\ActivityVoter;
use App\Security\RecordVoter;
use App\Service\RecordService;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/record')]
#[IsGranted('IS_AUTHENTICATED')]
final class RecordController extends AbstractController
{
    public function __construct(
        private readonly ActivityRepository $activityRepository,
        private readonly RecordRepository $recordRepository,
        private readonly RecordService $recordService,
        private readonly MessageBusInterface $messageBus,
    ) {}

    #[Route('/new/activity/{id}', name: 'record_new')]
    #[IsGranted(ActivityVoter::MANAGE, subject: 'id')]
    public function new(int $id, Request $request): Response
    {
        $amount = (float) $request->request->get('amount', 0);
        $date = $request->request->get('date', 0);
        $description = (string) $request->request->get('description', '');

        $activity = $this->activityRepository->getActivityById($id);

        $createdAt = $date
            ? (new DateTimeImmutable($date . ' ' . date('H:i:s')))->format("Y-m-d H:i:s")
            : (new DateTimeImmutable())->format("Y-m-d H:i:s");

        $today = (new DateTimeImmutable())->format("Y-m-d H:i:s");
        // ToDo сделать нормальную валидацию
        if ($createdAt > $today) {
            $this->addFlash(
                'error',
                'Дата не должна быть в будущем!',
            );
        } elseif (
            (
                (fmod($amount, 1.0) === 0.0 && $activity->getUnit() !== ActivityUnit::KILOMETERS->value)
                || $activity->getUnit() === ActivityUnit::KILOMETERS->value
            ) && $amount > 0.0
        ) {
            $this->recordService->create($amount, $id, $createdAt, $description);

            $unit = ActivityUnit::from($activity->getUnit());
            $this->addFlash(
                'success',
                'Создана запись: ' . $activity->getName() . ' · ' . $amount . ' '
                . $unit->label(),
            );

            $user = $this->getUser();
            $this->messageBus->dispatch(new RecordNotifyDto(
                userName: $user instanceof User
                    ? ($user->getName() ?: $user->getUserIdentifier())
                    : 'Пользователь',
                activityName: $activity->getName(),
                amount: $amount,
                unit: $unit,
                description: $description,
                activityId: $id,
                createdAt: $createdAt,
                categoryName: $activity->getCategory()->getName(),
            ));
        } else {
            $this->addFlash(
                'error',
                'Значение должно быть целым положительным числом!',
            );
        }

        if (! $date) {
            return $this->redirectToRoute('category_view', [
                'id' => $activity->getCategory()->getId(),
            ]);
        } else {
            return $this->redirectToRoute('activity_view', [
                'id' => $activity->getId(),
            ]);
        }
    }

    #[Route('/delete/{id}', name: 'record_delete')]
    #[IsGranted(RecordVoter::MANAGE, subject: 'id')]
    public function delete(int $id): Response
    {
        $record = $this->recordRepository->getActivityId($id);
        $activity = $record->getActivity();
        $activityId = $activity->getId();
        $unit = ActivityUnit::from($activity->getUnit());
        $user = $this->getUser();

        $this->recordService->delete($id);

        $user = $this->getUser();
        $userName = $user instanceof User
            ? ($user->getName() ?: $user->getUserIdentifier())
            : 'Пользователь';

        $this->messageBus->dispatch(new RecordNotifyDto(
            userName: $userName . ' (удалил запись)',
            activityName: $activity->getName(),
            amount: (float) $record->getAmount(),
            unit: $unit,
            description: (string) $record->getDescription(),
            activityId: $activityId,
            deleted: true,
        ));

        return $this->redirectToRoute('activity_view', [
            'id' => $activityId,
        ]);
    }
}
