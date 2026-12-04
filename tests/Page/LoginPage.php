<?php

namespace App\Tests\Page;

use Facebook\WebDriver\WebDriverBy;
use Qameta\Allure\Allure;
use Symfony\Component\Panther\Client;

final class LoginPage
{
    public function __construct(private readonly Client $client)
    {
    }

    public function open(string $path = '/login'): void
    {
        Allure::runStep(function () use ($path): void {
            $this->client->request('GET', $path);
            $this->client->waitForVisibility('#login-form');
        }, 'Open the login page');
    }

    public function title(): string
    {
        $this->client->waitForVisibility('h1');

        return $this->client->findElement(WebDriverBy::cssSelector('h1'))->getText();
    }

    public function waitForForm(): void
    {
        $this->client->waitForVisibility('#login-email');
        $this->client->waitForVisibility('#login-password');
        $this->client->waitForEnabled('#login-submit');
    }

    public function submit(string $email, string $password): void
    {
        Allure::runStep(function () use ($email, $password): void {
            $this->waitForForm();
            $this->client->findElement(WebDriverBy::cssSelector('#login-email'))->sendKeys($email);
            $this->client->findElement(WebDriverBy::cssSelector('#login-password'))->sendKeys($password);
            $this->client->findElement(WebDriverBy::cssSelector('#login-submit'))->click();
        }, 'Submit login credentials');
    }

    public function waitForError(): void
    {
        $this->client->waitForVisibility('#login-error');
    }

    public function currentUrl(): string
    {
        return $this->client->getCurrentURL();
    }
}
