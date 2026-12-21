/**
 * The search part of a Patient Records address (Step 7h-2, see
 * App\Services\PageAddress on the server).
 *
 * - Links the browser can show, open in a new tab and keep in its history
 *   (the paging footer) use the server's encrypted search: ?s=...
 * - While typing, the text goes as ?q= in Inertia's own request only. The
 *   address bar then gets the encrypted form from the server.
 *
 * So a patient's name never stays readable in the browser's history.
 */
export function searchQuery(
    text: string,
    searchToken?: string | null,
): { q?: string; s?: string } {
    if (searchToken) {
        return { s: searchToken };
    }

    const q = text.trim();

    return q === "" ? {} : { q };
}
