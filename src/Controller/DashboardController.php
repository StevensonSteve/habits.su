<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\ActivityRepository;
use App\Service\DashboardService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('')]
#[IsGranted('IS_AUTHENTICATED')]
final class DashboardController extends AbstractController
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly ActivityRepository $activityRepository,
    ) {}

    #[Route('', name: 'dashboard_index', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();

        $categories = $this->dashboardService->getCategories($user);
        $activities = $this->activityRepository->getAllUserActivities($user);
        // dd($activities);

        return $this->render('dashboard/index.html.twig', [
            'categories' => $categories,
            'activities' => $activities,
            'user' => $user,
        ]);
    }
}
