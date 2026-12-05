{{-- The family's header keys, as on quack.host: 0 goes home, L opens the account menu, C the Client Portal and Q
     QuackPlane; and here, X logs out. Not while typing, nor with a modifier held. Set once, not again with each page
     Livewire swaps in (data-navigate-once), or a key would act as many times as pages had been opened. --}}
<script data-navigate-once>
    // The browser's timezone, for the panel to write times in (LiveryProvider reads it); times are kept in UTC.
    try {
        document.cookie = `lv_tz=${encodeURIComponent(Intl.DateTimeFormat().resolvedOptions().timeZone)}; path=/; max-age=31536000; samesite=lax`;
    } catch {}

    document.addEventListener('keydown', (event) => {
        if (event.ctrlKey || event.metaKey || event.altKey || event.repeat) return;
        const target = event.target;
        if (target instanceof HTMLElement && (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName))) return;
        const go = {
            '0': () => document.querySelector('.fi-sidebar-header-logo-ctn > a')?.click(),
            // Filament's menu opens on mousedown, not click, so the button's click() did nothing; opened as a key opens
            // it, it also puts the keyboard on its first item.
            l: () => {
                const menu = document.querySelector('.lv-account')?.closest('.fi-dropdown');
                if (menu && window.Alpine) window.Alpine.$data(menu).toggle(event);
            },
            c: () => (window.location.href = 'https://client.quack.host'),
            q: () => (window.location.href = @js(\Filament\Facades\Filament::getPanel('app')->getUrl())),
            x: () => {
                const form = Object.assign(document.createElement('form'), { method: 'post', action: @js(filament()->getLogoutUrl()) });
                form.append(Object.assign(document.createElement('input'), { type: 'hidden', name: '_token', value: @js(csrf_token()) }));
                document.body.append(form);
                form.submit();
            },
        }[event.key.toLowerCase()];
        if (!go) return;
        go();
        event.preventDefault();
    });
</script>
