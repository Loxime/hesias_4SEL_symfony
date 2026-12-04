<?php

namespace App\Tests;

use App\Twig\AppExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Qameta\Allure\Attribute\DisplayName;
use Qameta\Allure\Attribute\Feature;

#[Feature('Twig filters')]
final class AppExtensionTest extends TestCase
{
    #[DisplayName('Initials support lowercase and Unicode names')]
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

    #[DisplayName('Only seeded Picsum URLs are changed')]
    public function testPictureUrlOnlyChangesPicsumUrlsWithSeed(): void
    {
        $extension = new AppExtension();
        self::assertSame('', $extension->pictureUrl(null));
        self::assertSame('https://picsum.photos/200/300?random=a%20b', $extension->pictureUrl('https://picsum.photos/200/300', 'a b'));
        self::assertSame('https://picsum.photos/200', $extension->pictureUrl('https://picsum.photos/200'));
        self::assertSame('https://example.com/image.jpg', $extension->pictureUrl('https://example.com/image.jpg', 1));
    }

    #[DisplayName('Avatar hues are stable and within range')]
    public function testHueIsStableAndWithinRange(): void
    {
        $extension = new AppExtension();
        $hue = $extension->hue('alice');
        self::assertSame($hue, $extension->hue('alice'));
        self::assertGreaterThanOrEqual(0, $hue);
        self::assertLessThan(360, $hue);
    }

    #[DisplayName('Relative dates handle empty, recent and plural values')]
    public function testTimeAgoHandlesNullRecentAndPluralDates(): void
    {
        $extension = new AppExtension();
        self::assertSame('', $extension->timeAgo(null));
        self::assertSame('à l’instant', $extension->timeAgo(new \DateTimeImmutable()));
        self::assertSame('il y a 2 minutes', $extension->timeAgo(new \DateTimeImmutable('-125 seconds')));
        self::assertSame('il y a 2 mois', $extension->timeAgo(new \DateTimeImmutable('-65 days')));
    }
}
