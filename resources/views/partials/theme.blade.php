{{-- Runs before the page is drawn, so a dark page never flashes white, and needs neither Alpine nor Livewire. --}}
<script>
    (function () {
        const isDark = () => { try { return localStorage.getItem('theme') === 'dark'; } catch { return false; } };
        const apply = (dark) => document.documentElement.classList.toggle('dark', dark);

        apply(isDark());

        if (window.toggleTheme) return;
        window.toggleTheme = () => {
            const dark = !document.documentElement.classList.contains('dark');
            apply(dark);
            try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch {}
        };
        document.addEventListener('livewire:navigated', () => apply(isDark()));
        window.addEventListener('storage', (event) => event.key === 'theme' && apply(isDark()));
    })();
</script>
