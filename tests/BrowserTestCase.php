<?php

namespace App\Tests;

use Qameta\Allure\Allure;
use Symfony\Component\Panther\PantherTestCase;

abstract class BrowserTestCase extends PantherTestCase
{
    protected function tearDown(): void
    {
        $status = $this->status();
        if (($status->isFailure() || $status->isError()) && null !== self::$pantherClient) {
            try {
                $screenshot = self::$pantherClient->takeScreenshot();
                Allure::attachment('Browser screenshot', $screenshot, 'image/png', 'png');
            } catch (\Throwable $exception) {
                error_log('Unable to attach browser screenshot: '.$exception->getMessage());
            }
        }

        parent::tearDown();
    }
}
