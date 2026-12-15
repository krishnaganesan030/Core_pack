<script>
(function() {
    function applyAdminTheme() {
        try {
            var root = document.documentElement;
            var body = document.body;
            var allThemeClasses = ['ss-theme-saas', 'ss-theme-glass', 'ss-theme-editorial', 'ss-theme-default'];

            allThemeClasses.forEach(function(cls) {
                root.classList.remove(cls);
                if (body) body.classList.remove(cls);
            });

            root.classList.remove('dark');
            root.classList.add('ss-theme-shestyle', 'ss-theme-luxury');

            if (body) {
                body.classList.remove('dark');
                body.classList.add('ss-theme-shestyle', 'ss-theme-luxury');
            }

            try {
                localStorage.setItem('theme', 'light');
                localStorage.setItem('filament:theme:mode', 'light');
                localStorage.setItem('shestyle-admin-theme', 'shestyle');
                document.cookie = 'admin_theme=shestyle; path=/; max-age=31536000; SameSite=Lax';
            } catch (storageErr) {}
        } catch (e) {}
    }

    // Apply immediately in head
    applyAdminTheme();

    // DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applyAdminTheme);
    } else {
        applyAdminTheme();
    }

    // Livewire hooks
    document.addEventListener('livewire:init', applyAdminTheme);
    document.addEventListener('livewire:initialized', applyAdminTheme);
    document.addEventListener('livewire:navigated', applyAdminTheme);
    document.addEventListener('livewire:update', applyAdminTheme);

    // Watch for any class changes on <html> and re-enforce the luxury theme
    if (window.MutationObserver) {
        var observer = new MutationObserver(function(mutations) {
            for (var i = 0; i < mutations.length; i++) {
                if (mutations[i].attributeName === 'class') {
                    if (!document.documentElement.classList.contains('ss-theme-luxury')) {
                        applyAdminTheme();
                    }
                    break;
                }
            }
        });
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    }
})();
</script>
