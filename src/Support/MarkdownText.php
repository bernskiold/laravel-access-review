<?php

namespace Bernskiold\LaravelAccessReview\Support;

use Bernskiold\LaravelAccessReview\ReviewedUser;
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
     * The details of a user, on a new line in the same list item. The hyphens
     * of a date do not break, so that a date stays on one line.
     */
    public static function details(ReviewedUser $user, bool $withPermissions): HtmlString
    {
        $details = array_map(
            fn (string $label, string $value) => self::escape("{$label}: ".preg_replace('/^(\d{4})-(\d{2})-(\d{2})$/', "$1\u{2011}$2\u{2011}$3", $value)),
            array_keys($user->details),
            $user->details,
        );

        if ($withPermissions) {
            $details[] = self::list($user->permissions);
        }

        return new HtmlString($details === [] ? '' : "  \n  ".implode(' · ', $details));
    }

    /**
     * @param  list<string>  $values
     */
    public static function list(array $values): HtmlString
    {
        return self::escape(implode(', ', $values));
    }
}
