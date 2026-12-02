<script>
    (() => {
        const preference = window.localStorage.getItem('testdatatool-theme');
        const theme = ['light', 'dark', 'system'].includes(preference) ? preference : 'system';
        const useDarkTheme = theme === 'dark'
            || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

        document.documentElement.classList.toggle('dark', useDarkTheme);
        document.documentElement.style.colorScheme = useDarkTheme ? 'dark' : 'light';
    })();
</script>
