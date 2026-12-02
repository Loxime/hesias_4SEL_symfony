<?php

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

final class AppExtension
{
    private const array UNITS = [
        'an' => 31536000,
        'mois' => 2592000,
        'semaine' => 604800,
        'jour' => 86400,
        'heure' => 3600,
        'minute' => 60,
    ];

    /**
     * "il y a 3 jours", "il y a 2 mois"…
     */
    #[AsTwigFilter('time_ago')]
    public function timeAgo(?\DateTimeInterface $date): string
    {
        if (null === $date) {
            return '';
        }

        $seconds = time() - $date->getTimestamp();
        if ($seconds < 60) {
            return 'à l’instant';
        }

        foreach (self::UNITS as $unit => $length) {
            if ($seconds >= $length) {
                $count = intdiv($seconds, $length);
                $label = $count > 1 && !\in_array($unit, ['mois'], true) ? $unit.'s' : $unit;

                return \sprintf('il y a %d %s', $count, $label);
            }
        }

        return 'à l’instant';
    }

    /**
     * Demo data uses the same picsum URL for every topic: add a seed so each topic gets its own image.
     * Any other URL is returned untouched.
     */
    #[AsTwigFilter('picture_url')]
    public function pictureUrl(?string $url, int|string|null $seed = null): string
    {
        $url = (string) $url;
        if (null !== $seed && preg_match('#^https://picsum\.photos/\d+(/\d+)?$#', $url)) {
            return $url.'?random='.rawurlencode((string) $seed);
        }

        return $url;
    }

    /**
     * Stable hue (0-359) derived from a string, used to color initials avatars.
     */
    #[AsTwigFilter('hue')]
    public function hue(?string $value): int
    {
        return crc32((string) $value) % 360;
    }

    /**
     * Two-letter initials: "CarterDavis1" → "CD", "zoey" → "ZO".
     */
    #[AsTwigFilter('initials')]
    public function initials(?string $value): string
    {
        $value = (string) $value;
        preg_match_all('/\p{Lu}/u', $value, $matches);
        $initials = implode('', \array_slice($matches[0], 0, 2));

        return mb_strtoupper(mb_strlen($initials) >= 2 ? $initials : mb_substr($value, 0, 2));
    }
}
