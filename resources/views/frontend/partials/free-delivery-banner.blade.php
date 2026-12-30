{{-- Rendered inside the cart / checkout Vue apps. Needs their `freeDeliveryProgress` computed property. --}}
{{-- The styles are pushed to the head because Vue drops <style> tags found inside its templates. --}}
@once
@push('meta')
<style>
.fdb { container-type: inline-size; width: 100%; margin-bottom: 30px; }
.fdb .fdb-box { display: flex; align-items: center; gap: 22px; box-sizing: border-box; padding: 24px 26px; background: #122147; color: #fff; border-radius: 12px; }
.fdb .fdb-icon { flex: none; display: flex; align-items: center; justify-content: center; width: 76px; height: 76px; border-radius: 50%; background: #F7A823; }
.fdb .fdb-icon svg { width: 60%; height: 60%; }
.fdb .fdb-body { flex: 1; min-width: 0; }
.fdb .fdb-title { margin: 0 0 14px; color: #fff; font-size: 26px; font-weight: 700; line-height: 1.35; }
.fdb .fdb-free { display: inline-block; padding: 3px 10px; background: #F7A823; color: #122147; font-weight: 800; line-height: 1.15; border-radius: 6px; }
.fdb .fdb-track { height: 12px; margin-bottom: 10px; background: #3A4A74; border-radius: 6px; overflow: hidden; }
.fdb .fdb-fill { height: 100%; background: #F7A823; border-radius: 6px; transition: width .3s ease; }
.fdb .fdb-text { margin: 0; color: #fff; font-size: 18px; line-height: 1.4; }
.fdb .fdb-text strong { color: #FFC25C; font-weight: 900; }
.fdb .fdb-text a { color: #fff; text-decoration: underline; }
.fdb-badge { display: inline-block; margin: 4px 0 6px 28px; padding: 4px 10px; background: #F7A823; color: #122147; font-size: 14px; font-weight: 800; line-height: 1.3; border-radius: 4px; }

/* Full-width position, such as the cart page */
@@container (min-width: 900px) {
  .fdb .fdb-box { gap: 32px; padding: 32px 36px; }
  .fdb .fdb-icon { width: 96px; height: 96px; }
  .fdb .fdb-title { font-size: 36px; }
}
/* Phones */
@@container (max-width: 460px) {
  .fdb .fdb-box { gap: 14px; padding: 18px 16px; }
  .fdb .fdb-icon { width: 52px; height: 52px; }
  .fdb .fdb-title { font-size: 21px; }
  .fdb .fdb-text { font-size: 16px; }
}
</style>
@endpush
@endonce
<div class="fdb" v-if="!freeDeliveryProgress.reached">
    <div class="fdb-box">
        <div class="fdb-icon">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="#122147" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M1.5 5.5h13v11h-13zM14.5 9.5h4l4 4v3h-8z"/><circle cx="6" cy="17.5" r="2.2" fill="#F7A823"/><circle cx="18" cy="17.5" r="2.2" fill="#F7A823"/></svg>
        </div>
        <div class="fdb-body">
            <h2 class="fdb-title">Spend £@{{ freeDeliveryProgress.threshold }} or more and enjoy <span class="fdb-free">FREE</span> home delivery.</h2>
            <div class="fdb-track" aria-hidden="true"><div class="fdb-fill" :style="{ width: freeDeliveryProgress.percent + '%' }"></div></div>
            <p class="fdb-text">You're only <strong>£@{{ freeDeliveryProgress.remaining }}</strong> away{!! !empty($showAddMore) ? '. <a href="' . e(url('/')) . '">Add more items</a>' : '' !!}</p>
        </div>
    </div>
</div>
