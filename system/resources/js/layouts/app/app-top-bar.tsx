import { usePage } from "@inertiajs/react";
import { useEffect, useRef } from "react";
import { ROLE_LABELS } from "@/lib/format";
import { ThemeToggle } from "@/components/shared/theme-toggle";
import { MobileMenu } from "./app-side-nav";

/**
 * Navy bar across the top: menu button (below 1024 px), hospital logo when
 * one is set, hospital and app name, and who is logged in.
 *
 * From 1024 px it stays in place while the page scrolls, and so does the side
 * menu under it. Its height (it grows with a long hospital name) is put in
 * the CSS variable --bar-height for the menu and for scroll-padding in app.css.
 */
export function AppTopBar() {
    const { name, hospital, auth } = usePage().props;
    const user = auth.user as typeof auth.user | null;
    const barRef = useRef<HTMLElement>(null);

    useEffect(() => {
        const bar = barRef.current;

        if (!bar) {
            return;
        }

        const root = document.documentElement;
        const measure = () =>
            root.style.setProperty("--bar-height", `${bar.offsetHeight}px`);
        const observer = new ResizeObserver(measure);

        measure();
        observer.observe(bar);

        return () => {
            observer.disconnect();
            root.style.removeProperty("--bar-height");
        };
    }, []);

    return (
        <header
            ref={barRef}
            className="flex flex-wrap items-center gap-x-3 gap-y-2 bg-bar px-3 py-2 text-bar-foreground sm:px-4 lg:sticky lg:top-0 lg:z-40 print:hidden"
        >
            <MobileMenu />
            {hospital.logo_url && (
                // Decorative: the hospital name is written next to it.
                <img
                    src={hospital.logo_url}
                    alt=""
                    className="h-9 max-w-[7rem] shrink-0 rounded-sm object-contain"
                />
            )}
            <div className="mr-auto flex min-w-0 flex-1 flex-col leading-tight">
                <span className="text-[15px] font-bold tracking-[0.01em] break-words">
                    {hospital.name} · {name}
                </span>
                {hospital.subtitle && (
                    <span className="text-sm opacity-80">
                        {hospital.subtitle}
                    </span>
                )}
            </div>
            {user && (
                <div className="ml-auto text-right text-sm leading-tight max-sm:w-full max-sm:text-left">
                    {user.name}
                    <span className="block text-sm opacity-80">
                        {ROLE_LABELS[user.role]} · {user.office}
                    </span>
                </div>
            )}
            {user && <ThemeToggle />}
        </header>
    );
}
