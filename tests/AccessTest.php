<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccessTest extends WebTestCase
{
    public function testLoginFormIsAvailable(): void
    {
        $client = AccessTest::createClient();
        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form#login-form input[name="email"]');
        self::assertSelectorExists('form#login-form input[name="password"]');
        self::assertSelectorExists('form#login-form input[name="_csrf_token"]');
    }

    public function testAnonymousUserIsRedirectedToLoginForNewTopic(): void
    {
        $client = AccessTest::createClient();
        $client->request('GET', '/topic/new');

        self::assertResponseRedirects('/login');
    }

    public function testShortSearchReturnsNoResults(): void
    {
        $client = AccessTest::createClient();
        $client->request('GET', '/api/topics/search', ['q' => 'a']);

        self::assertResponseIsSuccessful();
        self::assertJsonStringEqualsJsonString('[]', $client->getResponse()->getContent());
    }

    public function testLoginRejectsExternalTargetPaths(): void
    {
        $client = self::createClient();
        $client->request('GET', '/login', ['_target_path' => '//example.com']);
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('input[name="_target_path"]');
    }

    public function testLoginKeepsLocalTargetPath(): void
    {
        $client = self::createClient();
        $client->request('GET', '/login', ['_target_path' => '/topic/new']);
        self::assertSelectorExists('input[name="_target_path"][value="/topic/new"]');
    }

    public function testMissingTopicReturnsNotFound(): void
    {
        $client = self::createClient();
        $client->request('GET', '/topic/2147483647');
        self::assertResponseStatusCodeSame(404);
    }
}
