<?php

namespace App\Services\APIGuide;

/**
 * Validates and derives a personal API Guide accent.
 *
 * Accepts only #RRGGBB. Derived tokens are built from that color
 * so views never print raw preference text into CSS.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideThemeColor
{
    const DEFAULT_ACCENT = '#7c3aed';
    const PREFERENCE_KEY = 'theme_color';

    /**
     * @return array<int, array<string, string>>
     */
    public static function presets()
    {
        return array(
            array('label' => 'Purple', 'color' => '#706fd3'),
            array('label' => 'Indigo', 'color' => '#5352ed'),
            array('label' => 'Blue', 'color' => '#2e86de'),
            array('label' => 'Cyan', 'color' => '#00a8ff'),
            array('label' => 'Teal', 'color' => '#38ada9'),
            array('label' => 'Green', 'color' => '#2ecc71'),
            array('label' => 'Orange', 'color' => '#ff9f43'),
            array('label' => 'Red', 'color' => '#ff5252'),
            array('label' => 'Pink', 'color' => '#dd3290'),
            array('label' => 'Slate', 'color' => '#747d8c'),
        );
    }

    /**
     * @param mixed $value
     * @return string #rrggbb or empty when invalid
     */
    public static function normalize($value)
    {
        $value = trim((string) $value);

        if (!preg_match('/^#([0-9A-Fa-f]{6})$/', $value, $matches)) {
            return '';
        }

        return '#' . strtolower($matches[1]);
    }

    /**
     * @param string $hex
     * @return array<string, string>
     */
    public static function tokens($hex)
    {
        $hex = self::normalize($hex);

        if ($hex === '') {
            $hex = self::DEFAULT_ACCENT;
        }

        $rgb = self::rgb($hex);
        $dark = self::mix($rgb, array(0, 0, 0), 0.18);
        $ink = self::mix($rgb, array(20, 12, 32), 0.35);
        $onDark = self::mix($rgb, array(255, 255, 255), 0.42);
        $text = self::luminance($rgb) > 0.62 ? '#1f1730' : '#ffffff';

        return array(
            'accent' => self::hex($rgb),
            'rgb' => (int) $rgb[0] . ', ' . (int) $rgb[1] . ', ' . (int) $rgb[2],
            'dark' => self::hex($dark),
            'ink' => self::hex($ink),
            'on_dark' => self::hex($onDark),
            'text' => $text,
            'soft' => self::rgba($rgb, 0.14),
            'soft_dark' => self::rgba($rgb, 0.28),
            'border' => self::rgba($rgb, 0.38),
            'ring' => self::rgba($rgb, 0.18),
        );
    }

    /**
     * @param string $hex
     * @return int[]
     */
    private static function rgb($hex)
    {
        return array(
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        );
    }

    /**
     * @param int[] $from
     * @param int[] $to
     * @param float $amount
     * @return int[]
     */
    private static function mix(array $from, array $to, $amount)
    {
        $amount = max(0, min(1, (float) $amount));
        $mixed = array();

        for ($i = 0; $i < 3; $i++) {
            $mixed[] = (int) round(
                $from[$i] + (($to[$i] - $from[$i]) * $amount)
            );
        }

        return $mixed;
    }

    /**
     * @param int[] $rgb
     * @return string
     */
    private static function hex(array $rgb)
    {
        return sprintf(
            '#%02x%02x%02x',
            max(0, min(255, (int) $rgb[0])),
            max(0, min(255, (int) $rgb[1])),
            max(0, min(255, (int) $rgb[2]))
        );
    }

    /**
     * @param int[] $rgb
     * @param float $alpha
     * @return string
     */
    private static function rgba(array $rgb, $alpha)
    {
        $alpha = max(0, min(1, (float) $alpha));

        return 'rgba('
            . max(0, min(255, (int) $rgb[0])) . ','
            . max(0, min(255, (int) $rgb[1])) . ','
            . max(0, min(255, (int) $rgb[2])) . ','
            . $alpha
            . ')';
    }

    /**
     * @param int[] $rgb
     * @return float
     */
    private static function luminance(array $rgb)
    {
        $channels = array();

        foreach ($rgb as $channel) {
            $value = max(0, min(255, (int) $channel)) / 255;
            $channels[] = $value <= 0.03928
                ? $value / 12.92
                : pow(($value + 0.055) / 1.055, 2.4);
        }

        return (0.2126 * $channels[0])
            + (0.7152 * $channels[1])
            + (0.0722 * $channels[2]);
    }
}
