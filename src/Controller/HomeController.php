<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\CommentRepository;
use App\Repository\TopicRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    private const int TOPICS_PER_PAGE = 10;

    #[Route('/', name: 'app_home')]
    public function index(
        Request $request,
        TopicRepository $topicRepository,
        CommentRepository $commentRepository,
        CategoryRepository $categoryRepository,
        UserRepository $userRepository,
    ): Response {
        $page = (int) $request->query->get('page', '1');
        $total = $topicRepository->count();
        $pageCount = max(1, (int) ceil($total / self::TOPICS_PER_PAGE));
        $page = min(max(1, $page), $pageCount);

        $topics = $topicRepository->findLatest($page, self::TOPICS_PER_PAGE);

        return $this->render('front/home/index.html.twig', [
            'topics' => $topics,
            'commentCounts' => $commentRepository->countByTopics($topics),
            'page' => $page,
            'pageCount' => $pageCount,
            'popularCategories' => $categoryRepository->findPopular(),
            'stats' => [
                'topics' => $total,
                'members' => $userRepository->count(),
                'comments' => $commentRepository->count(),
            ],
        ]);
    }
}
