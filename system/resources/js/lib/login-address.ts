/**
 * Step 7h-2, the Back button on a shared PC. After Log out the earlier pages
 * in the tab's history can't be read any more, so on Back Inertia loads that
 * earlier address (e.g. /records/visits) from the server, which answers with
 * the Log in page. When that Log in page is the same as the one already on
 * screen, Inertia leaves the history entry as it was, and the address bar
 * keeps the earlier page's address. app.tsx then puts the Log in page's own
 * address there.
 *
 * Returns the address to show (path and query), or null to change nothing:
 * for any page other than the Log in page, when the address is already the
 * Log in page's, and for an address on another site.
 */
export function loginAddressToShow(
    page: { component: string; url: string },
    currentHref: string,
): string | null {
    if (page.component !== "auth/login") {
        return null;
    }

    const current = new URL(currentHref);
    const wanted = new URL(page.url, current);

    if (wanted.origin !== current.origin) {
        return null;
    }

    if (wanted.pathname === current.pathname && wanted.search === current.search) {
        return null;
    }

    return wanted.pathname + wanted.search;
}
