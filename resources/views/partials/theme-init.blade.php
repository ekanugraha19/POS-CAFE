<script>
    (() => {
        try {
            const stored = localStorage.getItem('smartCafeTheme');
            const dark = stored === 'dark' || (stored !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
        } catch (_) {
            // Keep the default light theme when storage is unavailable.
        }
    })();
</script>
