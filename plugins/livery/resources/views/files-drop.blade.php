{{-- Files' drop strip, as the drawing's: it says files can be dropped (anywhere on the page, as Pelican has it), and
     opens the file picker, through the toolbar's Upload, when clicked. --}}
<button
    type="button"
    class="lv-drop"
    x-data
    x-on:click="$el.closest('.fi-ta-ctn').querySelector('.lv-upload')?.click()"
>Drop files here to upload, or click to choose them</button>
