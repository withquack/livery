{{-- A page shown from a saved copy is brought up to date where it stands: each of its Livewire parts is drawn again by
     the server, in place, so a server's state, figures and limits are as they are now, not as they were when the copy
     was made. Livewire shows a copy in three ways: Back and Forward bring a page back as it was left; a link is fetched
     while it is pointed at (or by warm.blade.php), and a click within the next 30 seconds shows that copy; and the
     browser may keep a whole page in memory for Back. A copy fetched less than two seconds before it is shown is taken
     as it is. Kept across page changes (data-navigate-once). --}}
<script data-navigate-once>
    (() => {
        // When each link was first pointed at, so when Livewire fetched its page: it fetches a link's page once and
        // keeps it for 30 seconds.
        const fetched = new Map();
        let restored = false;

        const refresh = () => window.Livewire?.all().forEach((component) => component.$wire?.$refresh());

        document.addEventListener('mouseenter', (event) => {
            const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
            if (!link || ![...link.attributes].some((attribute) => attribute.name.startsWith('wire:navigate'))) return;
            const at = fetched.get(link.href);
            if (!at || Date.now() - at > 30000) fetched.set(link.href, Date.now());
        }, true);

        document.addEventListener('livewire:navigate', (event) => {
            restored = Boolean(event.detail?.history && event.detail?.cached);
        });

        document.addEventListener('livewire:navigated', () => {
            const at = fetched.get(window.location.href);
            fetched.delete(window.location.href);
            const age = at ? Date.now() - at : 0;
            if (restored || (age > 2000 && age < 30000)) refresh();
            restored = false;
        });

        window.addEventListener('pageshow', (event) => event.persisted && refresh());
    })();
</script>
