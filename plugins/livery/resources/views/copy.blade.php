{{-- Words that copy themselves when clicked: an address, as in the server's head and on the list of servers. "Copied"
     shows beside them for a moment. Where the browser keeps the clipboard from the page (plain HTTP away from
     localhost), the older way copies them instead. A click here does not also open what the words sit in. --}}
<button
    type="button"
    class="lv-copy {{ $class ?? '' }}"
    title="Copy"
    x-data="{ copied: false }"
    x-on:click.stop.prevent="
        (navigator.clipboard ? navigator.clipboard.writeText(@js($text)) : Promise.reject())
            .catch(() => {
                const area = Object.assign(document.createElement('textarea'), { value: @js($text), readOnly: true });
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.append(area);
                area.select();
                document.execCommand('copy');
                area.remove();
            })
            .finally(() => { copied = true; setTimeout(() => (copied = false), 1200); })
    "
><span>{{ $text }}</span><span class="lv-copied" x-show="copied" x-cloak>Copied</span></button>
