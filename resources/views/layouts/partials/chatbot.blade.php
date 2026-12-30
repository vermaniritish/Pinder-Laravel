<div id="pinder-chat" data-base="{{ url('/chatbot') }}">
    <button type="button" class="pc-toggle" aria-expanded="false" aria-controls="pc-panel" aria-label="Pinders Help, open chat">
        @include('layouts.partials.chatbotIcon')<span>Pinders Help</span>
    </button>
    <section id="pc-panel" class="pc-panel" role="dialog" aria-label="Help chat" hidden>
        <header class="pc-head">
            <strong>@include('layouts.partials.chatbotIcon')Pinders Help</strong>
            <span>
                <button type="button" class="pc-restart">Start again</button>
                <button type="button" class="pc-close" aria-label="Close help chat">&times;</button>
            </span>
        </header>
        <div class="pc-log" role="log" aria-live="polite" tabindex="0"></div>
    </section>
</div>
