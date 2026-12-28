<?php

declare(strict_types=1);

namespace App;

/**
 * Небольшой безопасный Markdown-рендерер.
 *
 * Весь текст сначала экранируется, поэтому сырой HTML из поста не попадёт на страницу.
 * Поддержка: заголовки #..######, абзацы, **жирный**, *курсив*, `код`, ``` блоки кода ```,
 * [ссылки](https://...), списки "- " и "1. ", цитаты "> ", горизонтальная линия "---".
 */
final class Markdown
{
    public static function toHtml(string $source): string
    {
        $lines = preg_split('/\R/u', $source) ?: [];
        $out = [];
        $paragraph = [];
        $list = null;       // 'ul' | 'ol' | null
        $quote = [];
        $code = null;       // массив строк, пока внутри ```

        $flushParagraph = static function () use (&$paragraph, &$out): void {
            if ($paragraph) {
                $out[] = '<p>' . self::inline(implode("\n", $paragraph)) . '</p>';
                $paragraph = [];
            }
        };
        $closeList = static function () use (&$list, &$out): void {
            if ($list !== null) {
                $out[] = "</$list>";
                $list = null;
            }
        };
        $flushQuote = static function () use (&$quote, &$out): void {
            if ($quote) {
                $out[] = '<blockquote><p>' . self::inline(implode("\n", $quote)) . '</p></blockquote>';
                $quote = [];
            }
        };
        $flushAll = static function () use ($flushParagraph, $closeList, $flushQuote): void {
            $flushParagraph();
            $closeList();
            $flushQuote();
        };

        foreach ($lines as $line) {
            if ($code !== null) {
                if (rtrim($line) === '```') {
                    $out[] = '<pre><code>' . self::escape(implode("\n", $code)) . '</code></pre>';
                    $code = null;
                } else {
                    $code[] = $line;
                }
                continue;
            }

            $trimmed = trim($line);

            if (str_starts_with($trimmed, '```')) {
                $flushAll();
                $code = [];
            } elseif ($trimmed === '') {
                $flushAll();
            } elseif (preg_match('/^(#{1,6})\s+(.+)$/u', $trimmed, $m)) {
                $flushAll();
                $level = strlen($m[1]);
                $out[] = "<h$level>" . self::inline($m[2]) . "</h$level>";
            } elseif (preg_match('/^(-{3,}|\*{3,})$/', $trimmed)) {
                $flushAll();
                $out[] = '<hr>';
            } elseif (preg_match('/^>\s?(.*)$/u', $trimmed, $m)) {
                $flushParagraph();
                $closeList();
                $quote[] = $m[1];
            } elseif (preg_match('/^(?:([-*+])|\d+[.)])\s+(.+)$/u', $trimmed, $m)) {
                $flushParagraph();
                $flushQuote();
                $type = $m[1] !== '' ? 'ul' : 'ol';
                if ($list !== $type) {
                    $closeList();
                    $out[] = "<$type>";
                    $list = $type;
                }
                $out[] = '<li>' . self::inline($m[2]) . '</li>';
            } else {
                $closeList();
                $flushQuote();
                $paragraph[] = $trimmed;
            }
        }

        if ($code !== null) { // незакрытый блок кода — всё равно показываем
            $out[] = '<pre><code>' . self::escape(implode("\n", $code)) . '</code></pre>';
        }
        $flushAll();

        return implode("\n", $out);
    }

    /** Строчная разметка: код, ссылки, жирный, курсив, переносы строк. */
    public static function inline(string $text): string
    {
        // 1. Вырезаем `код`, чтобы внутри него не срабатывала остальная разметка.
        $codes = [];
        $text = preg_replace_callback('/`([^`]+)`/u', static function (array $m) use (&$codes): string {
            $codes[] = '<code>' . self::escape($m[1]) . '</code>';
            return "\x00" . (count($codes) - 1) . "\x00";
        }, $text) ?? $text;

        // 2. Экранируем всё остальное.
        $text = self::escape($text);

        // 3. Ссылки — только http(s), относительные и якоря (никаких javascript:).
        $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/u', static function (array $m): string {
            $url = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (!preg_match('~^(https?://|/(?!/)|#)~i', $url)) {
                return $m[1];
            }
            $external = str_starts_with(strtolower($url), 'http') ? ' rel="noopener nofollow"' : '';
            return '<a href="' . self::escape($url) . '"' . $external . '>' . $m[1] . '</a>';
        }, $text) ?? $text;

        // 4. Жирный и курсив.
        $text = preg_replace('/\*\*(.+?)\*\*/us', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/us', '<em>$1</em>', $text) ?? $text;

        // 5. Перенос строки внутри абзаца.
        $text = str_replace("\n", "<br>\n", $text);

        // 6. Возвращаем код на место.
        return preg_replace_callback('/\x00(\d+)\x00/', static fn (array $m): string => $codes[(int) $m[1]], $text) ?? $text;
    }

    /** Короткая выжимка для списка постов: без разметки, до $length символов. */
    public static function excerpt(string $source, int $length = 220): string
    {
        $plain = preg_replace(
            [
                '/```.*?(```|$)/s',                      // блоки кода целиком
                '/^[ \t]*(#{1,6}|>|[-*+]|\d+[.)])[ \t]+/mu', // маркеры заголовков, цитат, списков
                '/\[([^\]]+)\]\([^)]*\)/u',              // ссылка -> её текст
                '/\*\*|(?<!\w)[*_](?!\s)|(?<!\s)[*_](?!\w)|`/u', // **, *, _, `
                '/\s+/u',
            ],
            ['', '', '$1', '', ' '],
            $source,
        ) ?? '';
        $plain = trim($plain);
        return mb_strlen($plain) > $length ? rtrim(mb_substr($plain, 0, $length)) . '…' : $plain;
    }

    private static function escape(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
