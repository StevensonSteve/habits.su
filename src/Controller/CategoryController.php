<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Category\CategoryViewDto;
use App\Entity\Category;
use App\Enum\GoalPeriod;
use App\Repository\CategoryRepository;
use App\Security\CategoryVoter;
use App\Service\ActivityService;
use App\Service\CategoryService;
use App\Service\GoalService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/category')]
#[IsGranted('IS_AUTHENTICATED')]
final class CategoryController extends AbstractController
{
    public function __construct(
        private readonly CategoryService $categoryService,
        private readonly CategoryRepository $categoryRepository,
        private readonly ActivityService $activityService,
        private readonly GoalService $goalService,
    ) {}

    #[Route('/new', name: 'category_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        if ($request->getMethod() === 'POST') {
            $name = $request->request->get('name');

            $this->categoryService->create($name);

            return $this->redirectToRoute('dashboard_index');
        }

        return $this->render('category/new.html.twig', [
            'categories' => [],
        ]);
    }

    #[Route('/update/{id}', name: 'category_update', methods: ['GET', 'POST'])]
    #[IsGranted(CategoryVoter::MANAGE, subject: 'id')]
    public function update(int $id, Request $request): Response
    {
        $category = $this->categoryRepository->getCategoryById($id);

        if ($request->getMethod() === 'POST') {
            $name = $request->request->get('name');

            $this->categoryService->update($id, $name);

            return $this->redirectToRoute('category_view', [
                'id' => $category->getId(),
            ]);
        }

        return $this->render('category/update.html.twig', [
            'category' => $category,
        ]);
    }

    #[Route('/{id}', name: 'category_view', methods: ['GET'])]
    #[IsGranted(CategoryVoter::MANAGE, subject: 'id')]
    public function view(int $id): Response
    {
        $user = $this->getUser();
        $category = $this->categoryRepository->getCategoryById($id);
        $categoryDto = $this->mapCategoryToDto($category);

        $activities = $this->activityService->getActivitiesWithStats($categoryDto->id, $user);
        $goals = $this->goalService->getGoalsByCategoryId($id);

        foreach ($activities as $index => $activity) {
            if (!isset($activity['goals'])) {
                $activities[$index]['goals'] = [];
            }
            foreach ($goals as $goalsIndex => $goal) {
                if ($goal['activity_id'] == $activity['id']) {
                    $activities[$index]['goals'][$goal['period']] = $goal['value'];
                    unset($goals[$goalsIndex]);
                }
            }
        }

        $categoryDto->goals = 0;
        $categoryDto->goalsCompleted = 0;

        foreach ($activities as $activity) {
            if ($activity['goals'][GoalPeriod::DAY->value] > 0) {
                $categoryDto->goals++;
            }
            if (
                $activity['count'] >= $activity['goals'][GoalPeriod::DAY->value]
                && $activity['goals'][GoalPeriod::DAY->value] > 0
            ) {
                $categoryDto->goalsCompleted++;
            }
        }

        return $this->render('category/view.html.twig', [
            'category' => $categoryDto,
            'activities' => $activities,
        ]);
    }

    #[Route('/delete/{id}', name: 'category_delete', methods: ['POST'])]
    #[IsGranted(CategoryVoter::MANAGE, subject: 'id')]
    public function delete(int $id): Response
    {
        $this->categoryService->delete($id);

        return $this->redirectToRoute('dashboard_index');
    }

    private function mapCategoryToDto(Category $category): CategoryViewDto
    {
        $categoryDto = new CategoryViewDto();
        $categoryDto->id = $category->getId();
        $categoryDto->name = $category->getName();
        $categoryDto->userId = $category->getUser()->getId();

        return $categoryDto;
    }
}
