<?php

namespace App\Tests;

use App\Twig\AppExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AppExtensionTest extends TestCase
{
    #[DataProvider('initialsCases')]
    public function testInitials(?string $value, string $expected): void
    {
        self::assertSame($expected, (new AppExtension())->initials($value));
    }

    public static function initialsCases(): iterable
    {
        yield 'null' => [null, ''];
        yield 'lowercase' => ['zoey', 'ZO'];
        yield 'camel case' => ['CarterDavis1', 'CD'];
        yield 'unicode' => ['émile', 'ÉM'];
    }

    public function testPictureUrlOnlyChangesPicsumUrlsWithSeed(): void
    {
        $extension = new AppExtension();
        self::assertSame('', $extension->pictureUrl(null));
        self::assertSame('https://picsum.photos/200/300?random=a%20b', $extension->pictureUrl('https://picsum.photos/200/300', 'a b'));
        self::assertSame('https://picsum.photos/200', $extension->pictureUrl('https://picsum.photos/200'));
        self::assertSame('https://example.com/image.jpg', $extension->pictureUrl('https://example.com/image.jpg', 1));
    }

    public function testHueIsStableAndWithinRange(): void
    {
        $extension = new AppExtension();
        $hue = $extension->hue('alice');
        self::assertSame($hue, $extension->hue('alice'));
        self::assertGreaterThanOrEqual(0, $hue);
        self::assertLessThan(360, $hue);
    }

    public function testTimeAgoHandlesNullRecentAndPluralDates(): void
    {
        $extension = new AppExtension();
        self::assertSame('', $extension->timeAgo(null));
        self::assertSame('à l’instant', $extension->timeAgo(new \DateTimeImmutable()));
        self::assertSame('il y a 2 minutes', $extension->timeAgo(new \DateTimeImmutable('-125 seconds')));
        self::assertSame('il y a 2 mois', $extension->timeAgo(new \DateTimeImmutable('-65 days')));
    }
}
