import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.toggleTheme = () => {
    const root = document.documentElement;
    const isDark = root.classList.toggle('dark');

    try {
        localStorage.setItem('omset-theme', isDark ? 'dark' : 'light');
    } catch {
        // Ignore storage restrictions
    }

    window.dispatchEvent(new CustomEvent('theme-changed', { detail: { isDark } }));
};

Alpine.start();
