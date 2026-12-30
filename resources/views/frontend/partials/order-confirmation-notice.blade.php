{{-- The styles are pushed to the head because Vue drops <style> tags found inside its templates. --}}
@once
@push('meta')
<style>
.ocn { margin: 24px 0; background: #EEF2FB; color: #122147; border: 2px solid #122147; border-radius: 10px; overflow: hidden; }
.ocn .ocn-head { display: flex; align-items: center; gap: 14px; padding: 14px 20px; background: #122147; }
.ocn .ocn-head svg { flex: none; width: 30px; height: 30px; }
.ocn .ocn-title { margin: 0; color: #fff; font-size: 22px; font-weight: 700; line-height: 1.2; }
.ocn .ocn-body { padding: 20px; }
.ocn .ocn-body p { margin: 0 0 12px; color: #122147; font-size: 18px; line-height: 1.5; }
.ocn .ocn-body .ocn-lead { font-weight: 700; }
.ocn .ocn-mail { display: inline-flex; align-items: center; gap: 12px; max-width: 100%; min-height: 48px; box-sizing: border-box; padding: 8px 18px; background: #fff; color: #122147; border: 1px solid #122147; border-radius: 6px; font-size: 19px; font-weight: 900; text-decoration: underline; overflow-wrap: anywhere; }
.ocn .ocn-mail svg { flex: none; width: 24px; height: 24px; }
.ocn .ocn-mail:hover { color: #9A5B00; }
@@media (max-width: 480px) {
  .ocn .ocn-title { font-size: 18px; }
  .ocn .ocn-head, .ocn .ocn-body { padding-left: 16px; padding-right: 16px; }
  .ocn .ocn-body p, .ocn .ocn-mail { font-size: 16px; }
}
</style>
@endpush
@endonce
<div class="ocn">
    <div class="ocn-head">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="#FFC25C" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 7v6M12 16.8v.2"/></svg>
        <h3 class="ocn-title">IMPORTANT – PLEASE READ</h3>
    </div>
    <div class="ocn-body">
        <p class="ocn-lead">Once you have placed your order, you should receive an email confirmation.</p>
        <p>If you do not receive this confirmation, we kindly ask that you contact us immediately at:</p>
        <a class="ocn-mail" href="mailto:info@pindersschoolwear.co.uk"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M2.5 5h19v14h-19zM2.5 6l9.5 7 9.5-7"/></svg>info@pindersschoolwear.co.uk</a>
    </div>
</div>
