import { describe, expect, it } from "vitest";
import { loginAddressToShow } from "./login-address";

/*
 * Step 7h-2: after Log out, Back loads an earlier address (e.g. /records/visits)
 * and the server answers with the Log in page. The address bar must then say
 * /login, not the earlier page's address.
 */
describe("loginAddressToShow", () => {
    const login = { component: "auth/login", url: "/login" };

    it("gives /login when the Log in page shows under an earlier address", () => {
        expect(loginAddressToShow(login, "http://127.0.0.1:8000/records/visits")).toBe("/login");
        expect(loginAddressToShow(login, "https://census-server/records/visits?from=2026-09-01&s=abc")).toBe("/login");
        expect(loginAddressToShow(login, "https://census-server/reports#summary")).toBe("/login");
    });

    it("changes nothing when the address already is the Log in page's", () => {
        expect(loginAddressToShow(login, "https://census-server/login")).toBeNull();
        expect(loginAddressToShow(login, "https://census-server/login#top")).toBeNull();
    });

    it("keeps the Log in page's own query", () => {
        const withQuery = { component: "auth/login", url: "/login?x=1" };

        expect(loginAddressToShow(withQuery, "https://census-server/encode")).toBe("/login?x=1");
        expect(loginAddressToShow(withQuery, "https://census-server/login?x=1")).toBeNull();
    });

    it("never touches the address of any other page", () => {
        expect(loginAddressToShow({ component: "records/visits", url: "/records/visits" }, "https://census-server/encode")).toBeNull();
        expect(loginAddressToShow({ component: "errors/error", url: "/x" }, "https://census-server/y")).toBeNull();
    });

    it("never gives an address on another site", () => {
        const foreign = { component: "auth/login", url: "https://example.com/login" };

        expect(loginAddressToShow(foreign, "https://census-server/encode")).toBeNull();
    });
});
