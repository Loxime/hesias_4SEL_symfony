<?php

namespace App\Tests;

use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\TimeoutException;
use Symfony\Component\Panther\PantherTestCase;

final class PantherLoginTest extends PantherTestCase
{
    public function testLoginFormIsDisplayedInChrome(): void
    {
        $client = PantherLoginTest::createPantherClient();
        $client->request('GET', '/login');

        self::assertSelectorTextContains('h1', 'Connexion');
        self::assertSelectorExists('#login-email');
        self::assertSelectorExists('#login-password');
        self::assertSelectorExists('#login-submit');
    }

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $client = self::createPantherClient();
        $client->request('GET', '/topic/new');

        self::assertSelectorExists('#login-form');
        self::assertStringContainsString('/login', $client->getCurrentURL());
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testInvalidCredentialsShowAnError(): void
    {
        $client = self::createPantherClient();
        $crawler = $client->request('GET', '/login');
        $form = $crawler->selectButton('Se connecter')->form([
            'email' => 'unknown@example.test',
            'password' => 'incorrect-password',
        ]);
        $client->submit($form);
        $client->waitFor('#login-error');

        self::assertSelectorExists('#login-error');
        self::assertSelectorExists('#login-form');
    }
}
