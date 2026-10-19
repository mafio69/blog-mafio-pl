<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\PostService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;

class HomeController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function index(Request $request, PostService $postService): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        try {
            $posts = $postService->findPublished($limit, $offset);
        } catch (HttpClientException) {
            // Supabase unreachable (e.g. paused project): degrade instead of a 500.
            return $this->render('home/index.html.twig', [
                'posts' => [],
                'currentPage' => $page,
                'postsUnavailable' => true,
            ], new Response(status: Response::HTTP_SERVICE_UNAVAILABLE));
        }

        return $this->render('home/index.html.twig', [
            'posts' => $posts,
            'currentPage' => $page,
            'postsUnavailable' => false,
        ]);
    }

    #[Route('/post/{slug}', name: 'post_show')]
    public function show(string $slug, PostService $postService): Response
    {
        try {
            $post = $postService->findOneBySlug($slug);
        } catch (HttpClientException) {
            throw new ServiceUnavailableHttpException(60, 'Posts are temporarily unavailable.');
        }
        if (!$post) {
            throw $this->createNotFoundException('Post not found.');
        }

        return $this->render('home/post.html.twig', [
            'post' => $post,
        ]);
    }
}
