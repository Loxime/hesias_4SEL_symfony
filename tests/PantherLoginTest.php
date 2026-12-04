<?php

namespace App\Tests;

use App\Tests\Page\LoginPage;
use Qameta\Allure\Attribute\Description;
use Qameta\Allure\Attribute\DisplayName;
use Qameta\Allure\Attribute\Feature;
use Qameta\Allure\Attribute\Story;

#[Feature('Authentication')]
#[Story('Login in Chrome')]
final class PantherLoginTest extends BrowserTestCase
{
    #[DisplayName('The login form is available')]
    #[Description('An anonymous visitor can see and use the login form.')]
    public function testLoginFormIsDisplayedInChrome(): void
    {
        $page = new LoginPage(self::createPantherClient());
        $page->open();
        $page->waitForForm();

        self::assertStringContainsString('Connexion', $page->title());
    }

    #[DisplayName('Creating a topic requires authentication')]
    #[Description('An anonymous visitor is redirected to the login page.')]
    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $page = new LoginPage(self::createPantherClient());
        $page->open('/topic/new');

        self::assertStringContainsString('/login', $page->currentUrl());
    }

    #[DisplayName('Invalid credentials are rejected')]
    #[Description('The login form shows an error when credentials are invalid.')]
    public function testInvalidCredentialsShowAnError(): void
    {
        $page = new LoginPage(self::createPantherClient());
        $page->open();
        $page->submit('unknown@example.test', 'incorrect-password');
        $page->waitForError();

        self::assertStringContainsString('/login', $page->currentUrl());
        $page->waitForForm();
    }
}
