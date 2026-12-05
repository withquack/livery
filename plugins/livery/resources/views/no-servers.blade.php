{{-- The list of servers while there are none: what to do next, with land's main button, and the launch pad from the
     family's closing call. --}}
<div class="lv-empty">
    <div class="lv-empty-words">
        <h2 class="lv-empty-title">No servers yet</h2>
        <p class="lv-empty-text">A server you order shows here.</p>
        <a href="https://quack.host/pricing/" class="lv-button">Launch your server</a>
    </div>
    @include('livery::picture', ['name' => 'launch'])
</div>
