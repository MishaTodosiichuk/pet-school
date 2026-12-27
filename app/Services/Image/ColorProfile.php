<?php

declare(strict_types=1);

namespace App\Services\Image;

/**
 * Колірний профіль (ICC) зображення. GD не переносить його в новий файл, і фото в Display P3 (iPhone) браузер показував
 * би як sRGB, з тьмянішими кольорами. Тому профіль береться з вмісту оригіналу й додається до закодованого зображення.
 */
class ColorProfile
{
    private const JPEG_SIGNATURE = "\xFF\xD8";

    private const PNG_SIGNATURE = "\x89PNG\r\n\x1A\n";

    private const JPEG_PROFILE_MARKER = "ICC_PROFILE\0";

    /**
     * Скільки байтів профілю вміщує один сегмент APP2: 65535 без довжини сегмента, позначки й номерів частини.
     */
    private const JPEG_CHUNK_SIZE = 65519;

    /**
     * Найбільший розпакований профіль із PNG. Там він стиснений, і невеликий файл міг би розгорнутися в гігабайти та
     * вичерпати пам'ять PHP. Справжні профілі важать до кількох мегабайтів.
     */
    private const PNG_PROFILE_MAX_BYTES = 4 * 1024 * 1024;

    /**
     * Профіль із вмісту JPEG, PNG чи WebP або null. Лише RGB: GD завжди віддає RGB, тож профіль CMYK чи відтінків сірого
     * зіпсував би кольори.
     */
    public static function extract(string $image): ?string
    {
        $profile = match (true) {
            str_starts_with($image, self::JPEG_SIGNATURE) => self::fromJpeg($image),
            str_starts_with($image, self::PNG_SIGNATURE) => self::fromPng($image),
            self::isWebp($image) => self::webpChunks($image)['ICCP'] ?? null,
            default => null,
        };

        return $profile !== null && substr($profile, 16, 4) === 'RGB ' ? $profile : null;
    }

    /**
     * Те саме зображення з профілем. $image — щойно закодоване GD, тобто ще без профілю.
     */
    public static function embed(string $image, string $profile): string
    {
        return match (true) {
            str_starts_with($image, self::JPEG_SIGNATURE) => self::intoJpeg($image, $profile),
            str_starts_with($image, self::PNG_SIGNATURE) => self::intoPng($image, $profile),
            self::isWebp($image) => self::intoWebp($image, $profile),
            default => $image,
        };
    }

    /**
     * Великий профіль розбито на пронумеровані частини в кількох сегментах APP2.
     */
    private static function fromJpeg(string $image): ?string
    {
        $parts = [];
        $offset = 2;

        // Сегменти метаданих ідуть до початку даних зображення (SOS, 0xDA)
        while ($offset + 4 <= strlen($image) && $image[$offset] === "\xFF" && $image[$offset + 1] !== "\xDA") {
            $length = unpack('n', $image, $offset + 2)[1];
            $data = substr($image, $offset + 4, max(0, $length - 2));

            if ($image[$offset + 1] === "\xE2" && strlen($data) > 14 && str_starts_with($data, self::JPEG_PROFILE_MARKER)) {
                $parts[ord($data[12])] = substr($data, 14);
            }

            $offset += 2 + $length;
        }

        ksort($parts);

        return $parts === [] ? null : implode('', $parts);
    }

    private static function intoJpeg(string $image, string $profile): string
    {
        $parts = str_split($profile, self::JPEG_CHUNK_SIZE);
        $segments = '';

        foreach ($parts as $index => $part) {
            $data = self::JPEG_PROFILE_MARKER.chr($index + 1).chr(count($parts)).$part;
            $segments .= "\xFF\xE2".pack('n', strlen($data) + 2).$data;
        }

        // Заголовок JFIF (APP0) має лишатися першим
        $position = substr($image, 2, 2) === "\xFF\xE0" ? 4 + unpack('n', $image, 4)[1] : 2;

        return substr_replace($image, $segments, $position, 0);
    }

    private static function fromPng(string $image): ?string
    {
        $offset = strlen(self::PNG_SIGNATURE);

        // Профіль стоїть до даних зображення (IDAT)
        while ($offset + 8 <= strlen($image)) {
            ['length' => $length, 'type' => $type] = unpack('Nlength/a4type', $image, $offset);

            if ($type === 'IDAT') {
                return null;
            }

            if ($type === 'iCCP') {
                // Назва профілю, нульовий байт, байт способу стиснення, стиснений профіль
                $data = substr($image, $offset + 8, $length);
                $profile = @gzuncompress(substr($data, (int) strpos($data, "\0") + 2), self::PNG_PROFILE_MAX_BYTES);

                return $profile === false ? null : $profile;
            }

            $offset += 12 + $length;
        }

        return null;
    }

    private static function intoPng(string $image, string $profile): string
    {
        $data = 'iCCP'."ICC profile\0\0".gzcompress($profile);
        $chunk = pack('N', strlen($data) - 4).$data.pack('N', crc32($data));

        // Одразу після заголовка IHDR: 8 байтів підпису й 25 байтів блоку
        return substr_replace($image, $chunk, 33, 0);
    }

    private static function isWebp(string $image): bool
    {
        return str_starts_with($image, 'RIFF') && substr($image, 8, 4) === 'WEBP';
    }

    /**
     * @return array<string, string> вміст блоків файлу за їхнім типом
     */
    private static function webpChunks(string $image): array
    {
        $chunks = [];
        $offset = 12;

        while ($offset + 8 <= strlen($image)) {
            ['type' => $type, 'length' => $length] = unpack('a4type/Vlength', $image, $offset);
            $chunks[$type] ??= substr($image, $offset + 8, $length);
            // Блок непарної довжини доповнено байтом
            $offset += 8 + $length + $length % 2;
        }

        return $chunks;
    }

    /**
     * Профіль може мати лише розширений формат: з блоком VP8X на початку, де вказано ознаки й розміри. GD пише простий
     * (один блок VP8 чи VP8L), а для напівпрозорих зображень — уже розширений.
     */
    private static function intoWebp(string $image, string $profile): string
    {
        $chunks = self::webpChunks($image);
        $body = substr($image, 12);

        if (isset($chunks['VP8X'])) {
            $header = $chunks['VP8X'];
            $body = substr($body, 18);
        } else {
            $size = getimagesizefromstring($image);

            if ($size === false) {
                return $image;
            }

            // Ознака прозорості VP8L — 28-й біт після байта підпису
            $hasAlpha = isset($chunks['VP8L']) && (ord($chunks['VP8L'][4]) & 0x10) !== 0;
            $header = pack('V', $hasAlpha ? 0x10 : 0)
                .substr(pack('V', $size[0] - 1), 0, 3)
                .substr(pack('V', $size[1] - 1), 0, 3);
        }

        // 0x20 — ознака, що файл має профіль
        $header[0] = chr(ord($header[0]) | 0x20);

        $content = 'WEBP'
            .'VP8X'.pack('V', strlen($header)).$header
            .'ICCP'.pack('V', strlen($profile)).$profile.(strlen($profile) % 2 === 1 ? "\0" : '')
            .$body;

        return 'RIFF'.pack('V', strlen($content)).$content;
    }
}
