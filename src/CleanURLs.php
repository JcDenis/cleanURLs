<?php

declare(strict_types=1);

namespace Dotclear\Plugin\cleanURLs;

use Dotclear\Interface\Core\BlogInterface;
use Dotclear\Database\Cursor;
use Dotclear\Helper\Text;

/**
 * @brief       cleanURLs main class.
 * @ingroup     cleanURLs
 *
 * @author      Pierre Rudloff (author)
 * @author      Jean-Christian Denis (latest)
 * @copyright   GPL-3.0 https://www.gnu.org/licenses/gpl-3.0.html
 */
class CleanURLs
{
    /**
     * Chars to convert from.
     *
     * @var     string  CONVERT_FROM_CHARS
     */
    public const CONVERT_FROM_CHARS = ',!.?;:@$«»°*\'’‘‛ʼ"“”„';

    /**
     * Chars to convert to.
     *
     * @var     string  CONVERT_TO_CHAR
     */
    public const CONVERT_TO_CHAR = '-';

    /**
     * Longest cleaned URL, in characters.
     *
     * Dotclear post_url column holds 255 characters: room is left for the number
     * Dotclear adds to a URL already taken (mon-billet2, mon-billet3…).
     *
     * @var     int     URL_MAX
     */
    public const URL_MAX = 240;

    /**
     * List of special chars to convert.
     */
    public static string $convert_from_chars = self::CONVERT_FROM_CHARS;

    /**
     * A char to convert to.
     */
    public static string $convert_to_char = self::CONVERT_TO_CHAR;

    /**
     * Reset to default values.
     */
    public static function reset(): void
    {
        self::$convert_from_chars = self::CONVERT_FROM_CHARS;
        self::$convert_to_char    = self::CONVERT_TO_CHAR;
    }

    /**
     * Convert specials chars to a another char.
     *
     * Chars are split as UTF-8 characters, not bytes,
     * so multibyte chars (« ’ …) do not break other chars sharing their first byte.
     *
     * @param   null|string     $str    The string
     * @param   null|string     $chars  The chars to convert (null for default ones)
     *
     * @return  null|string     The converted string
     */
    public static function charsToChar(?string $str, ?string $chars = null): ?string
    {
        return is_null($str) || strlen(self::$convert_to_char) !== 1 ? $str :
            str_replace(mb_str_split($chars ?? self::$convert_from_chars, 1, 'UTF-8'), self::$convert_to_char, $str);
    }

    /**
     * Keep only usable chars of a list of chars to convert.
     *
     * Letters, digits, spaces, slashes and the replacement char itself make no sense there:
     * they are removed, as duplicate chars. Modifier letters are kept, some look like apostrophes (ʼ).
     *
     * @param   string  $chars  The chars
     *
     * @return  string  The usable chars
     */
    public static function sanitizeChars(string $chars): string
    {
        $chars = (string) preg_replace('#[\p{Lu}\p{Ll}\p{Lt}\p{Lo}\p{M}\p{N}\p{Z}\p{C}/' . preg_quote(self::CONVERT_TO_CHAR, '#') . ']#u', '', $chars);

        return implode('', array_unique(mb_str_split($chars, 1, 'UTF-8')));
    }

    /**
     * Get chars to convert set on this blog, null for default ones.
     *
     * @see     self::useLowercase() about the way settings are read
     *
     * @param   BlogInterface   $blog   The blog instance
     */
    public static function getChars(BlogInterface $blog): ?string
    {
        $chars = $blog->settings()->exists(My::id()) ? $blog->settings()->get(My::id())->getStr('chars', false) : '';

        return $chars === '' ? null : $chars;
    }

    /**
     * Check if accents are removed by Dotclear rather than by the plugin on this blog.
     *
     * @see     self::useLowercase() about the way settings are read
     *
     * @param   BlogInterface   $blog   The blog instance
     */
    public static function useCoreAccents(BlogInterface $blog): bool
    {
        return $blog->settings()->exists(My::id())
            && $blog->settings()->get(My::id())->getBool('core_accents', false);
    }

    /**
     * Check if new entries URLs must be lower case on this blog.
     *
     * Dotclear loads all saved settings of the blog at once. If the plugin has none for this blog,
     * do not ask the database: this runs inside the table lock of entry creation,
     * where MySQL refuses to read the settings table (error 1100).
     *
     * @param   BlogInterface   $blog   The blog instance
     */
    public static function useLowercase(BlogInterface $blog): bool
    {
        return $blog->settings()->exists(My::id())
            && $blog->settings()->get(My::id())->getBool('lowercase', false);
    }

    /**
     * Check if a string is UTF-8
     *
     * @author  WordPress
     * @license https://wordpress.org/about/gpl/ GPLv2
     *
     * @param   string  $str    The string to check
     * */
    public static function seemsUtf8(string $str): bool
    {
        $length = strlen($str);
        for ($i = 0; $i < $length; $i++) {
            $c = ord($str[$i]);
            if ($c < 0x80) {
                $n = 0; // 0bbbbbbb
            } elseif (($c & 0xE0) === 0xC0) {
                $n = 1; // 110bbbbb
            } elseif (($c & 0xF0) === 0xE0) {
                $n = 2; // 1110bbbb
            } elseif (($c & 0xF8) === 0xF0) {
                $n = 3; // 11110bbb
            } elseif (($c & 0xFC) === 0xF8) {
                $n = 4; // 111110bb
            } elseif (($c & 0xFE) === 0xFC) {
                $n = 5; // 1111110b
            } else {
                return false; // Does not match any model
            }
            for ($j = 0; $j < $n; $j++) { // n bytes matching 10bbbbbb follow ?
                if ((++$i === $length) || ((ord($str[$i]) & 0xC0) !== 0x80)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Converts all accent characters to ASCII characters.
     *
     * If there are no accent characters, then the string given is just returned.
     *
     * @author  WordPress
     * @license https://wordpress.org/about/gpl/ GPLv2
     *
     * @param   string  $string     Text that might have accent characters
     *
     * @return  string  Filtered string with replaced "nice" characters.
     */
    public static function removeAccents(string $string): string
    {
        if (!preg_match('/[\x80-\xff]/', $string)) {
            return $string;
        }
        if (self::seemsUtf8($string)) {
            $chars = [
                // Decompositions for Latin-1 Supplement
                chr(195) . chr(128) => 'A', chr(195) . chr(129) => 'A',
                chr(195) . chr(130) => 'A', chr(195) . chr(131) => 'A',
                chr(195) . chr(132) => 'A', chr(195) . chr(133) => 'A',
                chr(195) . chr(135) => 'C', chr(195) . chr(136) => 'E',
                chr(195) . chr(137) => 'E', chr(195) . chr(138) => 'E',
                chr(195) . chr(139) => 'E', chr(195) . chr(140) => 'I',
                chr(195) . chr(141) => 'I', chr(195) . chr(142) => 'I',
                chr(195) . chr(143) => 'I', chr(195) . chr(145) => 'N',
                chr(195) . chr(146) => 'O', chr(195) . chr(147) => 'O',
                chr(195) . chr(148) => 'O', chr(195) . chr(149) => 'O',
                chr(195) . chr(150) => 'O', chr(195) . chr(153) => 'U',
                chr(195) . chr(154) => 'U', chr(195) . chr(155) => 'U',
                chr(195) . chr(156) => 'U', chr(195) . chr(157) => 'Y',
                chr(195) . chr(159) => 's', chr(195) . chr(160) => 'a',
                chr(195) . chr(161) => 'a', chr(195) . chr(162) => 'a',
                chr(195) . chr(163) => 'a', chr(195) . chr(164) => 'a',
                chr(195) . chr(165) => 'a', chr(195) . chr(167) => 'c',
                chr(195) . chr(168) => 'e', chr(195) . chr(169) => 'e',
                chr(195) . chr(170) => 'e', chr(195) . chr(171) => 'e',
                chr(195) . chr(172) => 'i', chr(195) . chr(173) => 'i',
                chr(195) . chr(174) => 'i', chr(195) . chr(175) => 'i',
                chr(195) . chr(177) => 'n', chr(195) . chr(178) => 'o',
                chr(195) . chr(179) => 'o', chr(195) . chr(180) => 'o',
                chr(195) . chr(181) => 'o', chr(195) . chr(182) => 'o',
                chr(195) . chr(182) => 'o', chr(195) . chr(185) => 'u',
                chr(195) . chr(186) => 'u', chr(195) . chr(187) => 'u',
                chr(195) . chr(188) => 'u', chr(195) . chr(189) => 'y',
                chr(195) . chr(191) => 'y',
                // Decompositions for Latin Extended-A
                chr(196) . chr(128) => 'A', chr(196) . chr(129) => 'a',
                chr(196) . chr(130) => 'A', chr(196) . chr(131) => 'a',
                chr(196) . chr(132) => 'A', chr(196) . chr(133) => 'a',
                chr(196) . chr(134) => 'C', chr(196) . chr(135) => 'c',
                chr(196) . chr(136) => 'C', chr(196) . chr(137) => 'c',
                chr(196) . chr(138) => 'C', chr(196) . chr(139) => 'c',
                chr(196) . chr(140) => 'C', chr(196) . chr(141) => 'c',
                chr(196) . chr(142) => 'D', chr(196) . chr(143) => 'd',
                chr(196) . chr(144) => 'D', chr(196) . chr(145) => 'd',
                chr(196) . chr(146) => 'E', chr(196) . chr(147) => 'e',
                chr(196) . chr(148) => 'E', chr(196) . chr(149) => 'e',
                chr(196) . chr(150) => 'E', chr(196) . chr(151) => 'e',
                chr(196) . chr(152) => 'E', chr(196) . chr(153) => 'e',
                chr(196) . chr(154) => 'E', chr(196) . chr(155) => 'e',
                chr(196) . chr(156) => 'G', chr(196) . chr(157) => 'g',
                chr(196) . chr(158) => 'G', chr(196) . chr(159) => 'g',
                chr(196) . chr(160) => 'G', chr(196) . chr(161) => 'g',
                chr(196) . chr(162) => 'G', chr(196) . chr(163) => 'g',
                chr(196) . chr(164) => 'H', chr(196) . chr(165) => 'h',
                chr(196) . chr(166) => 'H', chr(196) . chr(167) => 'h',
                chr(196) . chr(168) => 'I', chr(196) . chr(169) => 'i',
                chr(196) . chr(170) => 'I', chr(196) . chr(171) => 'i',
                chr(196) . chr(172) => 'I', chr(196) . chr(173) => 'i',
                chr(196) . chr(174) => 'I', chr(196) . chr(175) => 'i',
                chr(196) . chr(176) => 'I', chr(196) . chr(177) => 'i',
                chr(196) . chr(178) => 'IJ',chr(196) . chr(179) => 'ij',
                chr(196) . chr(180) => 'J', chr(196) . chr(181) => 'j',
                chr(196) . chr(182) => 'K', chr(196) . chr(183) => 'k',
                chr(196) . chr(184) => 'k', chr(196) . chr(185) => 'L',
                chr(196) . chr(186) => 'l', chr(196) . chr(187) => 'L',
                chr(196) . chr(188) => 'l', chr(196) . chr(189) => 'L',
                chr(196) . chr(190) => 'l', chr(196) . chr(191) => 'L',
                chr(197) . chr(128) => 'l', chr(197) . chr(129) => 'L',
                chr(197) . chr(130) => 'l', chr(197) . chr(131) => 'N',
                chr(197) . chr(132) => 'n', chr(197) . chr(133) => 'N',
                chr(197) . chr(134) => 'n', chr(197) . chr(135) => 'N',
                chr(197) . chr(136) => 'n', chr(197) . chr(137) => 'N',
                chr(197) . chr(138) => 'n', chr(197) . chr(139) => 'N',
                chr(197) . chr(140) => 'O', chr(197) . chr(141) => 'o',
                chr(197) . chr(142) => 'O', chr(197) . chr(143) => 'o',
                chr(197) . chr(144) => 'O', chr(197) . chr(145) => 'o',
                chr(197) . chr(146) => 'OE',chr(197) . chr(147) => 'oe',
                chr(197) . chr(148) => 'R',chr(197) . chr(149) => 'r',
                chr(197) . chr(150) => 'R',chr(197) . chr(151) => 'r',
                chr(197) . chr(152) => 'R',chr(197) . chr(153) => 'r',
                chr(197) . chr(154) => 'S',chr(197) . chr(155) => 's',
                chr(197) . chr(156) => 'S',chr(197) . chr(157) => 's',
                chr(197) . chr(158) => 'S',chr(197) . chr(159) => 's',
                chr(197) . chr(160) => 'S', chr(197) . chr(161) => 's',
                chr(197) . chr(162) => 'T', chr(197) . chr(163) => 't',
                chr(197) . chr(164) => 'T', chr(197) . chr(165) => 't',
                chr(197) . chr(166) => 'T', chr(197) . chr(167) => 't',
                chr(197) . chr(168) => 'U', chr(197) . chr(169) => 'u',
                chr(197) . chr(170) => 'U', chr(197) . chr(171) => 'u',
                chr(197) . chr(172) => 'U', chr(197) . chr(173) => 'u',
                chr(197) . chr(174) => 'U', chr(197) . chr(175) => 'u',
                chr(197) . chr(176) => 'U', chr(197) . chr(177) => 'u',
                chr(197) . chr(178) => 'U', chr(197) . chr(179) => 'u',
                chr(197) . chr(180) => 'W', chr(197) . chr(181) => 'w',
                chr(197) . chr(182) => 'Y', chr(197) . chr(183) => 'y',
                chr(197) . chr(184) => 'Y', chr(197) . chr(185) => 'Z',
                chr(197) . chr(186) => 'z', chr(197) . chr(187) => 'Z',
                chr(197) . chr(188) => 'z', chr(197) . chr(189) => 'Z',
                chr(197) . chr(190) => 'z', chr(197) . chr(191) => 's',
                // Euro Sign
                chr(226) . chr(130) . chr(172) => 'E',
                // GBP (Pound) Sign
                chr(194) . chr(163) => ''];
            return strtr($string, $chars);
        }
        // Assume ISO-8859-1 if not UTF-8
        $chars['in'] = chr(128) . chr(131) . chr(138) . chr(142) . chr(154) . chr(158)
            . chr(159) . chr(162) . chr(165) . chr(181) . chr(192) . chr(193) . chr(194)
            . chr(195) . chr(196) . chr(197) . chr(199) . chr(200) . chr(201) . chr(202)
            . chr(203) . chr(204) . chr(205) . chr(206) . chr(207) . chr(209) . chr(210)
            . chr(211) . chr(212) . chr(213) . chr(214) . chr(216) . chr(217) . chr(218)
            . chr(219) . chr(220) . chr(221) . chr(224) . chr(225) . chr(226) . chr(227)
            . chr(228) . chr(229) . chr(231) . chr(232) . chr(233) . chr(234) . chr(235)
            . chr(236) . chr(237) . chr(238) . chr(239) . chr(241) . chr(242) . chr(243)
            . chr(244) . chr(245) . chr(246) . chr(248) . chr(249) . chr(250) . chr(251)
            . chr(252) . chr(253) . chr(255);
        $chars['out'] = 'EfSZszYcYuAAAAAACEEEEIIIINOOOOOOUUUUY' .
            'aaaaaaceeeeiiiinoooooouuuuyy';
        $string             = strtr($string, $chars['in'], $chars['out']);
        $double_chars['in'] = [
            chr(140), chr(156), chr(198), chr(208), chr(222),
            chr(223), chr(230), chr(240), chr(254),
        ];
        $double_chars['out'] = [
            'OE', 'oe', 'AE', 'DH', 'TH', 'ss', 'ae', 'dh', 'th',
        ];

        return str_replace(
            $double_chars['in'],
            $double_chars['out'],
            $string
        );
    }

    /**
     * Clean string from diacritics and punctuation.
     *
     * @param   null|string     $str            The string
     * @param   null|string     $chars          The chars to convert (null for default ones)
     * @param   bool            $core_accents   Use Dotclear table of diacritics
     *
     * @return  null|string     The cleaned string
     * */
    public static function cleanStr(?string $str, ?string $chars = null, bool $core_accents = false): ?string
    {
        if (is_null($str)) {
            return null;
        }

        $str = (string) self::charsToChar($core_accents ? Text::removeDiacritics($str) : self::removeAccents($str), $chars);

        if (strlen(self::$convert_to_char) === 1) {
            $c = preg_quote(self::$convert_to_char, '#');
            // Reduce repeated chars, and remove them around slashes and at both ends
            $str = (string) preg_replace('#' . $c . '{2,}#', self::$convert_to_char, $str);
            $str = (string) preg_replace('#' . $c . '*/' . $c . '*#', '/', $str);
            $str = trim($str, self::$convert_to_char . '/');
        }

        return $str;
    }

    /**
     * Cut a URL to URL_MAX characters.
     *
     * The URL is cut at a slash or a dash when one is found in the second half,
     * so a word is not cut in two, and the end is trimmed of slashes and dashes.
     * Room is kept for the number Dotclear adds to a URL already taken.
     *
     * @param   string  $url    The URL
     *
     * @return  string  The URL, at most URL_MAX characters long
     */
    public static function cutUrl(string $url): string
    {
        if (mb_strlen($url, 'UTF-8') <= self::URL_MAX) {
            return $url;
        }

        $next = mb_substr($url, self::URL_MAX, 1, 'UTF-8');
        $cut  = mb_substr($url, 0, self::URL_MAX, 'UTF-8');
        if (!in_array($next, ['/', self::$convert_to_char], true)) {
            // Cut between two words when possible
            $pos = max((int) mb_strrpos($cut, '/', 0, 'UTF-8'), (int) mb_strrpos($cut, self::$convert_to_char, 0, 'UTF-8'));
            if ($pos > intdiv(self::URL_MAX, 2)) {
                $cut = mb_substr($cut, 0, $pos, 'UTF-8');
            }
        }

        return rtrim($cut, '/' . self::$convert_to_char);
    }

    /**
     * Clean post URLs from diacritics and punctuation.
     *
     * @param   BlogInterface   $blog       The blog instance
     * @param   Cursor          $cur        The post Cursor
     * @param   int             $post_id    The post ID (0 to read it from the cursor)
     * @param   bool            $lowercase  Also convert the URL to lower case
     * */
    public static function cleanPost(BlogInterface $blog, Cursor $cur, int $post_id = 0, bool $lowercase = false): void
    {
        if (!is_string($url = $cur->getField('post_url')) || $url === '') {
            return;
        }

        $chars        = self::getChars($blog);
        $core_accents = self::useCoreAccents($blog);

        // Spaces to dashes first, as Dotclear does on post creation
        $url = (string) self::cleanStr(Text::tidyURL($url), $chars, $core_accents);
        if ($lowercase) {
            $url = mb_strtolower($url, 'UTF-8');
        }
        $url = self::cutUrl($url);

        // Cleaned URL must stay unique and not empty
        $post_dt    = $cur->getField('post_dt');
        $post_title = $cur->getField('post_title');
        $post_id    = $post_id ?: (is_numeric($cur->getField('post_id')) ? (int) $cur->getField('post_id') : 0);
        if (is_string($post_dt) && is_string($post_title) && $post_id > 0) {
            if ($url === '') {
                $url = (string) self::cleanStr($blog->getPostURL('', $post_dt, $post_title, $post_id), $chars, $core_accents);
                if ($lowercase) {
                    $url = mb_strtolower($url, 'UTF-8');
                }
                $url = self::cutUrl($url);
            }
            $url = $blog->getPostURL($url, $post_dt, $post_title, $post_id);
        } elseif ($url !== '') {
            // Without post ID (on update), do not take the URL of another entry
            $rs = $blog->getPosts(['post_url' => $url, 'post_type' => '', 'limit' => 1]);
            if (!$rs->isEmpty() && ($rs->strField('post_dt') !== $post_dt || $rs->strField('post_title') !== $post_title)) {
                return;
            }
        }

        if ($url !== '') {
            $cur->setField('post_url', $url);
        }
    }

    /**
     * Clean URL of a new post, in lower case if the blog setting asks for it.
     *
     * @param   BlogInterface   $blog   The blog instance
     * @param   Cursor          $cur    The post Cursor
     */
    public static function createPost(BlogInterface $blog, Cursor $cur): void
    {
        self::cleanPost($blog, $cur, 0, self::useLowercase($blog));
    }

    /**
     * Clean URL of an updated post (case is kept).
     *
     * @param   BlogInterface   $blog   The blog instance
     * @param   Cursor          $cur    The post Cursor
     */
    public static function updatePost(BlogInterface $blog, Cursor $cur): void
    {
        self::cleanPost($blog, $cur);
    }
}
