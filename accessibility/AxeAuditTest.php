<?php

namespace App\Accessibility;

use Symfony\Component\Panther\PantherTestCase;

final class AxeAuditTest extends PantherTestCase
{
    public function testLoginAccessibilityReport(): void
    {
        $client = self::createPantherClient();
        $client->request('GET', '/login');
        $client->waitForVisibility('#login-form');

        $axe = file_get_contents(__DIR__.'/../node_modules/axe-core/axe.min.js');
        self::assertNotFalse($axe, 'Unable to load axe-core.');
        $client->executeScript($axe);
        $result = $client->executeAsyncScript(<<<'JS'
            const done = arguments[arguments.length - 1];
            axe.run().then(result => done({result})).catch(error => done({error: String(error)}));
            JS);

        self::assertIsArray($result);
        self::assertArrayNotHasKey('error', $result, $result['error'] ?? '');
        self::assertArrayHasKey('result', $result);
        $directory = __DIR__.'/../var/axe-results';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            self::fail('Unable to create the accessibility results directory.');
        }
        self::assertNotFalse(file_put_contents($directory.'/login.json', json_encode($result['result'], JSON_THROW_ON_ERROR)));
    }
}
