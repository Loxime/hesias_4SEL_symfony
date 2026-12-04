<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Qameta\Allure\Attribute\DisplayName;
use Qameta\Allure\Attribute\Feature;

#[Feature('HTTP access')]
final class AccessTest extends WebTestCase
{
    #[DisplayName('The login form contains its required fields')]
    public function testLoginFormIsAvailable(): void
    {
        $client = AccessTest::createClient();
        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form#login-form input[name="email"]');
        self::assertSelectorExists('form#login-form input[name="password"]');
        self::assertSelectorExists('form#login-form input[name="_csrf_token"]');
    }

    #[DisplayName('Anonymous users cannot create topics')]
    public function testAnonymousUserIsRedirectedToLoginForNewTopic(): void
    {
        $client = AccessTest::createClient();
        $client->request('GET', '/topic/new');

        self::assertResponseRedirects('/login');
    }

    #[DisplayName('Short searches return no results')]
    public function testShortSearchReturnsNoResults(): void
    {
        $client = AccessTest::createClient();
        $client->request('GET', '/api/topics/search', ['q' => 'a']);

        self::assertResponseIsSuccessful();
        self::assertJsonStringEqualsJsonString('[]', $client->getResponse()->getContent());
    }

    #[DisplayName('External login target paths are rejected')]
    public function testLoginRejectsExternalTargetPaths(): void
    {
        $client = self::createClient();
        $client->request('GET', '/login', ['_target_path' => '//example.com']);
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('input[name="_target_path"]');
    }

    #[DisplayName('Local login target paths are retained')]
    public function testLoginKeepsLocalTargetPath(): void
    {
        $client = self::createClient();
        $client->request('GET', '/login', ['_target_path' => '/topic/new']);
        self::assertSelectorExists('input[name="_target_path"][value="/topic/new"]');
    }

    #[DisplayName('Missing topics return 404')]
    public function testMissingTopicReturnsNotFound(): void
    {
        $client = self::createClient();
        $client->request('GET', '/topic/2147483647');
        self::assertResponseStatusCodeSame(404);
    }
}
