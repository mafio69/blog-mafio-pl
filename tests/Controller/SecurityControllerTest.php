<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityControllerTest extends WebTestCase
{
    public function testLoginPageIsAccessible(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
        $this->assertSelectorExists('input[name="_username"]');
        $this->assertSelectorExists('input[name="_password"]');
    }

    public function testAdminRequiresAuth(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin');

        $this->assertResponseRedirects('/login');
    }

    public function testProjectStateRequiresAuth(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin/project-state');

        $this->assertResponseRedirects('/login');
    }

    public function testHomePageIsPublic(): void
    {
        $client = static::createClient();

        $postService = $this->createMock(\App\Service\PostService::class);
        $postService->method('findPublished')->willReturn([]);
        static::getContainer()->set(\App\Service\PostService::class, $postService);

        $client->request('GET', '/');

        $this->assertResponseIsSuccessful();
    }

    public function testHomePageDegradesWhenSupabaseIsUnreachable(): void
    {
        $client = static::createClient();

        $postService = $this->createMock(\App\Service\PostService::class);
        $postService->method('findPublished')->willThrowException(
            new \Symfony\Component\HttpClient\Exception\TransportException('Could not resolve host')
        );
        static::getContainer()->set(\App\Service\PostService::class, $postService);

        $client->request('GET', '/');

        $this->assertResponseStatusCodeSame(503);
        $this->assertSelectorTextContains('h2', 'Wpisy chwilowo niedostępne');
    }
}
