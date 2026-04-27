<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Comment;
use App\Form\CommentType;
use App\Repository\CommentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CommentController extends AbstractController
{
    private const int DEFAULT_PAGE = 1;
    private const int ITEMS_PER_PAGE = 10;

    #[Route('/', name: 'homepage')]
    public function index(
        Request $request,
        CommentRepository $commentRepository,
        EntityManagerInterface $entityManager,
        PaginatorInterface $paginator
    ): Response {
        $comment = new Comment();

        $form = $this->createForm(CommentType::class, $comment, [
            'button_label' => 'Add Comment'
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $comment->setParent(null);

            $entityManager->persist($comment);
            $entityManager->flush();

            $this->addFlash('success', 'Comment added successfully.');

            return $this->redirectToRoute('comment_view', [
                'id' => $comment->getId()
            ]);
        }

        $query = $commentRepository->getParentCommentsQuery();

        $comments = $paginator->paginate(
            $query,
            $request->query->getInt('page', self::DEFAULT_PAGE),
            self::ITEMS_PER_PAGE
        );

        return $this->render('comment/index.html.twig', [
            'comments' => $comments,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/view', name: 'comment_view')]
    public function view(
        Comment $comment,
        Request $request,
        CommentRepository $commentRepository,
        EntityManagerInterface $entityManager,
        PaginatorInterface $paginator
    ): Response {
        if ($comment->getParent() !== null) {
            throw $this->createNotFoundException();
        }

        $reply = new Comment();
        $reply->setParent($comment);

        $form = $this->createForm(CommentType::class, $reply, [
            'button_label' => 'Add Reply'
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($reply);
            $entityManager->flush();

            $this->addFlash('success', 'Reply added successfully.');

            return $this->redirectToRoute('comment_view', [
                'id' => $comment->getId()
            ]);
        }

        $query = $commentRepository->getRepliesQuery($comment);

        $replies = $paginator->paginate(
            $query,
            $request->query->getInt('page', self::DEFAULT_PAGE),
            self::ITEMS_PER_PAGE
        );

        return $this->render('comment/view.html.twig', [
            'comment' => $comment,
            'replies' => $replies,
            'form' => $form->createView(),
        ]);
    }
}
