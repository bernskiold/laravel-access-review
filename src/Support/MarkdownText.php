<?php

namespace Bernskiold\LaravelAccessReview\Support;

use Illuminate\Support\HtmlString;

/**
 * Writes the text of users and roles in the Markdown of the e-mail.
 *
 * Users can often select their own name, and a name could add links or change
 * the table. Markdown does not use an HTML entity as syntax, so the class
 * writes each punctuation character as an entity. The HTML version and the
 * text version of the e-mail both show the original character.
 *
 * @internal
 */
final class MarkdownText
{
    public static function escape(string $text): HtmlString
    {
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';

        return new HtmlString((string) preg_replace_callback(
            '/[!-\/:-@\[-`{-~]/',
            fn (array $match) => '&#'.ord($match[0]).';',
            $text,
        ));
    }

    /**
     * @param  list<string>  $values
     */
    public static function list(array $values): HtmlString
    {
        return self::escape(implode(', ', $values));
    }
}
