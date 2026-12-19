<?php
use App\Models\Admin\Orders;

// Badge palette for free-text item statuses
$itemStatusStyle = function ($status) {
    $s = strtolower((string) $status);
    if ($s === '' )                                   return ['Pending',  'os-pill--pending'];
    if (str_contains($s, 'refund'))                   return [$status,    'os-pill--danger'];
    if (str_contains($s, 'partial'))                  return [$status,    'os-pill--info'];
    if (str_contains($s, 'dispatch') || str_contains($s, 'collect')) return [$status, 'os-pill--success'];
    if (str_contains($s, 'complete') || str_contains($s, 'done'))    return [$status, 'os-pill--success'];
    if (str_contains($s, 'progress'))                 return [$status,    'os-pill--warning'];
    return [$status, 'os-pill--pending'];
};
?>
<style>
    .os-orders { --os-navy: #112146; --os-gold: #c69b58; --os-border: #e7eaf0; --os-muted: #7e8494; }
    .os-orders .card-header { background: #f7f8fa; border-bottom: 1px solid var(--os-border); }
    .os-empty { text-align: center; padding: 48px 16px; color: var(--os-muted); }

    .os-order { border: 1px solid var(--os-border); border-radius: 10px; overflow: hidden; background: #fff;
                transition: box-shadow .2s ease, border-color .2s ease; }
    .os-order:hover { border-color: #d5dae3; }

    .os-order__head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
                      padding: 14px 18px; background: #fff; cursor: pointer; list-style: none; user-select: none;
                      transition: background-color .2s ease; }
    .os-order__head::-webkit-details-marker { display: none; }
    .os-order__head:hover { background: #f7f8fa; }
    .os-order__head:focus-visible { outline: 2px solid var(--os-gold); outline-offset: -2px; }
    .os-order[open] { border-color: #d5dae3; box-shadow: 0 6px 18px rgba(17, 33, 70, .07); }
    .os-order[open] > .os-order__head { background: #f7f8fa; border-bottom: 1px solid var(--os-border);
                                        box-shadow: inset 3px 0 0 var(--os-gold); }
    .os-order__amount { font-weight: 700; color: var(--os-navy); font-size: 15px; margin-left: 4px; }
    .os-chevron { width: 28px; height: 28px; border-radius: 50%; border: 1px solid var(--os-border); position: relative;
                  flex-shrink: 0; transition: transform .25s ease, background-color .2s ease; }
    .os-chevron::after { content: ""; position: absolute; left: 50%; top: 45%; width: 7px; height: 7px;
                         border-right: 2px solid var(--os-navy); border-bottom: 2px solid var(--os-navy);
                         transform: translate(-50%, -50%) rotate(45deg); }
    .os-order[open] .os-chevron { transform: rotate(180deg); background: var(--os-navy); border-color: var(--os-navy); }
    .os-order[open] .os-chevron::after { border-color: #fff; }
    .os-order[open] .os-order__body { animation: os-reveal .25s ease; }
    @keyframes os-reveal { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
    .os-order + .os-order { margin-top: 12px; }
    .os-order__id { font-weight: 700; color: var(--os-navy); font-size: 16px; margin: 0; }
    .os-order__meta { font-size: 13px; color: var(--os-muted); margin-top: 2px; }
    .os-order__meta span + span::before { content: "•"; margin: 0 8px; color: #c4c8d0; }
    .os-order__badges { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }

    .os-order__items { list-style: none; margin: 0; padding: 0; }
    .os-item { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 18px; }
    .os-item + .os-item { border-top: 1px dashed var(--os-border); }
    .os-item__name { font-size: 14px; color: var(--os-navy); font-weight: 600; line-height: 1.35; }
    .os-item__sub { font-size: 12.5px; color: var(--os-muted); margin-top: 2px; }

    .os-order__foot { display: flex; align-items: center; justify-content: space-between; gap: 12px;
                      padding: 12px 18px; border-top: 1px solid var(--os-border); }
    .os-total { font-size: 13px; color: var(--os-muted); }
    .os-total strong { font-size: 17px; color: var(--os-navy); margin-left: 6px; }
    .os-btn { display: inline-block; padding: 7px 18px; border-radius: 6px; font-size: 13px; font-weight: 600;
              border: 1px solid var(--os-navy); color: var(--os-navy); background: #fff; transition: all .2s ease; }
    .os-btn:hover { background: var(--os-navy); color: #fff; }

    .os-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px;
               font-size: 12px; font-weight: 600; line-height: 1.2; white-space: nowrap; }
    .os-pill::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
    .os-pill--success { background: #e6f4ea; color: #1e7b3a; }
    .os-pill--warning { background: #fff6dd; color: #93660a; }
    .os-pill--info    { background: #e5f0ff; color: #1d4f99; }
    .os-pill--danger  { background: #fde8ea; color: #b4232f; }
    .os-pill--pending { background: #f0f1f4; color: #5b6170; }

    @media (max-width: 575px) {
        .os-item { flex-direction: column; align-items: flex-start; }
        .os-order__head { position: relative; padding-right: 56px; }
        .os-chevron { position: absolute; top: 16px; right: 16px; }
    }
</style>

<div class="tab-pane fade active show os-orders" id="orders">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Your Orders</h5>
            @if($orders->count() > 0)
            <small class="text-muted">{{ $orders->count() }} {{ $orders->count() == 1 ? 'order' : 'orders' }}</small>
            @endif
        </div>
        <div class="card-body">
            @if($orders->count() > 0)
                @foreach($orders as $o)
                <?php $fulfil = Orders::getStatuses($o->status); ?>
                <?php $items = $orderItems[$o->id] ?? collect(); ?>
                <details class="os-order" name="os-orders" {{ $loop->first ? 'open' : '' }}>
                    <summary class="os-order__head">
                        <div class="os-order__info">
                            <p class="os-order__id">#{{ $o->prefix_id }}</p>
                            <div class="os-order__meta">
                                <span>{{ _dt($o->created) }}</span>
                                <span>{{ $o->shop_id ? $o->shop_name : 'Online' }}</span>
                                <span>{{ $items->count() }} {{ $items->count() == 1 ? 'item' : 'items' }}</span>
                            </div>
                        </div>
                        <div class="os-order__badges">
                            <span class="os-pill {{ $o->paid ? 'os-pill--success' : 'os-pill--danger' }}">{{ $o->paid ? 'Paid' : 'Unpaid' }}</span>
                            <span class="os-pill" style="{{ $fulfil['styles'] ?? '' }}">{{ $fulfil['label'] ?? ucfirst($o->status) }}</span>
                            <span class="os-order__amount">{{ _currency($o->total_amount) }}</span>
                            <span class="os-chevron" aria-hidden="true"></span>
                        </div>
                    </summary>

                    <div class="os-order__body">
                    <ul class="os-order__items">
                        @foreach($items as $item)
                        <?php [$label, $cls] = $itemStatusStyle($item->status); ?>
                        <li class="os-item">
                            <div>
                                <div class="os-item__name">{{ $item->product_title }}</div>
                                <div class="os-item__sub">
                                    @if($item->size_title)Size: {{ $item->size_title }} &nbsp;·&nbsp; @endif
                                    @if($item->color)Colour: {{ explode('|', $item->color)[0] }} &nbsp;·&nbsp; @endif
                                    Qty: {{ $item->quantity }}
                                </div>
                            </div>
                            <span class="os-pill {{ $cls }}">{{ $label }}</span>
                        </li>
                        @endforeach
                    </ul>

                    <div class="os-order__foot">
                        <div class="os-total">Total<strong>{{ _currency($o->total_amount) }}</strong></div>
                        <a href="{{ route('admin.orders.download', ['id' => $o->prefix_id]) }}" target="_blank" class="os-btn">View Order</a>
                    </div>
                    </div>
                </details>
                @endforeach
            @else
                <div class="os-empty">You have not placed any order yet!</div>
            @endif
        </div>
    </div>
</div>
