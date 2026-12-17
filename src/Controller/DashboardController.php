<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Enum\GoalPeriod;
use App\Service\Dashboard\DashboardService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('')]
#[IsGranted('IS_AUTHENTICATED')]
final class DashboardController extends AbstractController
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    #[Route('', name: 'dashboard_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $period = GoalPeriod::tryFromShortKey($request->query->getString('period'))
            ?? GoalPeriod::DAY;

        return $this->render('dashboard/index.html.twig', [
            'dashboard' => $this->dashboardService->getDashboard($user, $period),
            'user' => $user,
            'periods' => GoalPeriod::cases(),
        ]);
    }
}
