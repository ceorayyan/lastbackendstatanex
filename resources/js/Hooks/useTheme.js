import { useCallback, useEffect, useState } from 'react';

const STORAGE_KEY = 'admin_theme';

function getInitialTheme() {
    if (typeof window === 'undefined') return 'light';
    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);
        if (stored === 'dark' || stored === 'light') return stored;
    } catch {
        // localStorage unavailable — fall through to default.
    }
    return 'light';
}

// Mirrors frontend/app/providers/ThemeProvider.tsx's localStorage + <html class="dark">
// pattern so the admin panel and the main app behave the same way.
export function useTheme() {
    const [theme, setTheme] = useState(getInitialTheme);

    useEffect(() => {
        const root = document.documentElement;
        if (theme === 'dark') {
            root.classList.add('dark');
        } else {
            root.classList.remove('dark');
        }
        try {
            window.localStorage.setItem(STORAGE_KEY, theme);
        } catch {
            // localStorage unavailable — theme just won't persist.
        }
    }, [theme]);

    const toggleTheme = useCallback(() => {
        setTheme((prev) => (prev === 'dark' ? 'light' : 'dark'));
    }, []);

    return { theme, toggleTheme };
}
