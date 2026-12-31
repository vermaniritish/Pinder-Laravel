<div id="pinder-chat" data-base="{{ url('/chatbot') }}">
    <button type="button" class="pc-toggle" aria-expanded="false" aria-controls="pc-panel" aria-label="Pinder's Buddy. Chat with me!">
        <img src="{{ url('frontend/assets/imgs/pinders-buddy-launcher.svg') }}" alt="" width="210" height="118">
    </button>
    <section id="pc-panel" class="pc-panel" role="dialog" aria-label="Pinder's Buddy chat" hidden>
        <header class="pc-head">
            <strong>@include('layouts.partials.chatbotIcon')Pinder's Buddy</strong>
            <span>
                <button type="button" class="pc-restart">Start again</button>
                <button type="button" class="pc-close" aria-label="Close chat">&times;</button>
            </span>
        </header>
        <div class="pc-log" role="log" aria-live="polite" tabindex="0"></div>
    </section>
</div>
