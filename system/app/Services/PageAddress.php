<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Step 7h-2: the address a page shows in the browser's address bar.
 *
 * Every address a page shows goes into the browser's history list (Ctrl + H)
 * and its address suggestions, and stays there after Log out. On a shared
 * office PC the next person can read it. So text typed in a search box (in
 * Patient Records: a patient's name) is never shown readable there:
 *
 * - The search box sends its text as ?q= in Inertia's own request, which the
 *   browser does not keep in its history.
 * - The address the page then shows has ?s= instead: the text encrypted with
 *   APP_KEY (AES-256 with a MAC, a new value every time). Only this server can
 *   read it, and a changed value is simply no search.
 * - Refresh, Back, the paging links and Edit's way back send ?s=, and the
 *   server reads the text again (searchText()). A new ?q= wins over ?s=.
 *
 * Everything else in the address stays as Inertia makes it (its own rule,
 * repeated in of(), including a trailing slash). Registered for every page in
 * AppServiceProvider with Inertia::resolveUrlUsing().
 */
final class PageAddress
{
    /** The search text as typed, and its encrypted form. */
    public const TEXT = 'q';

    public const ENCRYPTED = 's';

    /** At most this many characters are put in the address (Records reads 60). */
    public const MAX_LENGTH = 100;

    /** The address for this page: Inertia's own, with a search text encrypted. */
    public static function of(Request $request): string
    {
        $url = $request->fullUrl();

        if ($request->query->has(self::TEXT) || $request->query->has(self::ENCRYPTED)) {
            // null values are left out of the address.
            $url = $request->fullUrlWithQuery([
                self::TEXT => null,
                self::ENCRYPTED => self::encrypt(self::searchText($request)),
            ]);
        }

        // Inertia's own rule: the address without this server's scheme and
        // host, with a trailing slash kept when the request had one.
        $url = Str::start(Str::after($url, $request->getSchemeAndHttpHost()), '/');

        if (! Str::endsWith(Str::before($request->getRequestUri(), '?'), '/')) {
            return $url;
        }

        $path = Str::finish(Str::before($url, '?'), '/');

        return str_contains($url, '?') ? $path.'?'.Str::after($url, '?') : $path;
    }

    /** The search text of this request: ?q= as typed, otherwise ?s= read back. "" when none. */
    public static function searchText(Request $request): string
    {
        $typed = $request->query(self::TEXT);

        if (is_string($typed) && trim($typed) !== '') {
            return $typed;
        }

        $encrypted = $request->query(self::ENCRYPTED);

        return is_string($encrypted) ? self::decrypt($encrypted) : '';
    }

    /** The encrypted form of a search text, for the address. Null for an empty text. */
    public static function encrypt(string $text): ?string
    {
        $text = mb_substr(trim($text), 0, self::MAX_LENGTH);

        return $text === '' ? null : Crypt::encryptString($text);
    }

    /** The text of an encrypted value. "" when it was changed, made up or made with another APP_KEY. */
    public static function decrypt(string $encrypted): string
    {
        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            return '';
        }
    }
}
