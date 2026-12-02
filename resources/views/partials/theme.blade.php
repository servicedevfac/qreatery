{{-- Thème clair / sombre : appliqué avant l'affichage (pas de flash) et gardé d'une page à l'autre. --}}
<script>
    (function () {
        var KEY = 'qreatery-theme';
        var root = document.documentElement;
        var saved = null;
        try {
            saved = localStorage.getItem(KEY) || localStorage.getItem('qreatery_theme') || localStorage.getItem('theme');
        } catch (e) { }
        var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        root.classList.toggle('dark', dark);
        root.style.colorScheme = dark ? 'dark' : 'light';

        window.QreateryTheme = {
            isDark: function () { return root.classList.contains('dark'); },
            set: function (isDark) {
                root.classList.toggle('dark', isDark);
                root.style.colorScheme = isDark ? 'dark' : 'light';
                try { localStorage.setItem(KEY, isDark ? 'dark' : 'light'); } catch (e) { }
            },
            toggle: function () { this.set(!this.isDark()); }
        };

        // Un seul écouteur pour tous les boutons de thème de l'application.
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-theme-toggle], #admin-theme-toggle, #portal-theme-toggle, #landing-theme-toggle, #landing-mobile-theme-toggle');
            if (!button) return;
            event.preventDefault();
            window.QreateryTheme.toggle();
        });
    })();
</script>
