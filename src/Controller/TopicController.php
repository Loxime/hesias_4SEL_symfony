<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Topic;
use App\Entity\User;
use App\Form\CommentType;
use App\Form\TopicType;
use App\Repository\CommentRepository;
use App\Repository\TopicRepository;
use App\Repository\VoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class TopicController extends AbstractController
{
    #[Route('/topic/new', name: 'app_topic_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request, EntityManagerInterface $em, #[CurrentUser] User $user): Response
    {
        $topic = new Topic();
        $form = $this->createForm(TopicType::class, $topic);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $topic
                ->setAuthor($user)
                ->setCreatedAt(new \DateTime());

            $em->persist($topic);
            $em->flush();

            $this->addFlash('success', 'Votre topic a bien été publié.');

            return $this->redirectToRoute('app_home');
        }

        return $this->render('front/topic/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/topic/{id}', name: 'app_topic_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(
        Topic $topic,
        Request $request,
        EntityManagerInterface $em,
        CommentRepository $commentRepository,
        VoteRepository $voteRepository,
    ): Response {
        $form = null;

        // Only logged-in users get (and can submit) the answer form
        if ($this->isGranted('ROLE_USER')) {
            $comment = new Comment();
            $form = $this->createForm(CommentType::class, $comment, [
                'action' => $this->generateUrl('app_topic_show', ['id' => $topic->getId()]).'#comment-form',
            ]);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $parentId = $form->get('parent')->getData();
                $parent = $parentId ? $commentRepository->find((int) $parentId) : null;

                // A reply must target a comment of the same topic
                if ($parent && $parent->getTopic() === $topic) {
                    $comment->setParent($parent);
                }

                /** @var User $user */
                $user = $this->getUser();
                $comment
                    ->setTopic($topic)
                    ->setAuthor($user)
                    ->setCreatedAt(new \DateTime());

                $em->persist($comment);
                $em->flush();

                $this->addFlash('success', 'Votre réponse a bien été publiée.');

                return $this->redirect($this->generateUrl('app_topic_show', ['id' => $topic->getId()]).'#comment-'.$comment->getId());
            }
        } elseif ($request->isMethod('POST')) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('front/topic/show.html.twig', [
            'topic' => $topic,
            'comments' => $commentRepository->findRootCommentsForTopic($topic),
            'commentCount' => $commentRepository->count(['topic' => $topic]),
            'voteScores' => $voteRepository->getScoresForTopic($topic),
            'form' => $form,
        ], new Response(status: $form?->isSubmitted() && !$form->isValid() ? 422 : 200));
    }

    #[Route('/api/topics/search', name: 'app_topic_search', methods: ['GET'])]
    public function search(TopicRepository $topicRepository, #[MapQueryParameter] string $q = ''): JsonResponse
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) {
            return $this->json([]);
        }

        $results = array_map(fn (Topic $topic) => [
            'id' => $topic->getId(),
            'title' => $topic->getTitle(),
            'category' => $topic->getCategory()?->getName(),
            'url' => $this->generateUrl('app_topic_show', ['id' => $topic->getId()]),
        ], $topicRepository->search($q));

        return $this->json($results);
    }
}
