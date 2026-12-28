<x-filament-panels::page>
    <style>
        .cm-wrap { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 16px; align-items: start; }
        @media (max-width: 1024px) { .cm-wrap { grid-template-columns: 1fr; } }
        .cm-menu { display: flex; flex-direction: column; gap: 10px; min-width: 0; }
        .cm-toolbar { display: flex; flex-direction: column; gap: 10px; }
        .cm-search { display: flex; align-items: center; gap: 10px; height: 48px; padding: 0 14px; background: #fff; border: 1px solid #EDE0C4; border-radius: 14px; }
        .cm-search:focus-within { border-color: #C98F0F; box-shadow: 0 0 0 3px rgba(230,168,23,.18); }
        .cm-search input { flex: 1; min-width: 0; height: 100%; border: 0; outline: 0; background: transparent; font: inherit; font-size: 15px; color: #1A0F00; }
        .cm-count { font-size: 12.5px; font-weight: 700; color: #8A7A5C; white-space: nowrap; }
        .cm-catrow { display: flex; align-items: center; gap: 6px; }
        .cm-catnav { flex: 0 0 auto; width: 34px; height: 36px; border-radius: 10px; border: 1px solid #EDE0C4; background: #fff; font-size: 20px; font-weight: 800; color: #8A5A00; cursor: pointer; }
        .cm-catnav:hover { border-color: #C98F0F; }
        /* Desktop: one screen, nothing falls off — menu scrolls on the left, bill on the right */
        @media (min-width: 1025px) {
            .fi-header { display: none; }
            .fi-page > section { padding-top: 12px !important; padding-bottom: 12px !important; row-gap: 0 !important; }
            .cm-wrap { height: calc(100vh - 4rem - 24px); min-height: 420px; align-items: stretch; }
            .cm-menu { min-height: 0; }
            .cm-grid { flex: 1 1 auto; min-height: 0; overflow-y: auto; overscroll-behavior: contain; align-content: start; padding: 2px 4px 12px 2px; scrollbar-width: thin; }
            .cm-bill { position: static !important; top: auto !important; height: 100%; max-height: none !important; }
        }
        @media (min-width: 1025px) and (max-width: 1366px) { .cm-wrap { grid-template-columns: minmax(0, 1fr) 340px; } }
        .cm-pay { white-space: nowrap; padding: 0 4px; font-size: 14px; }
        .cm-strip { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; background: #2C1A00; color: #FFF8E7; border-radius: 14px; padding: 8px 12px; font-size: 14px; }
        .cm-pend { display: flex; align-items: center; gap: 10px; background: rgba(255,248,231,0.08); border: 1px solid #E6A817; border-radius: 12px; padding: 6px 8px 6px 12px; font-size: 13px; }
        .cm-tabs { display: flex; gap: 8px; flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; scroll-behavior: smooth; flex: 1; min-width: 0; padding: 2px 0; }
        .cm-tabs::-webkit-scrollbar { display: none; }
        .cm-tab { flex: 0 0 auto; white-space: nowrap; height: 38px; padding: 0 15px; border-radius: 999px; border: 1px solid #EDE0C4; background: #fff; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; color: #1A0F00; }
        .cm-tab[aria-selected="true"] { background: #2C1A00; border-color: #2C1A00; color: #FFF8E7; }
        .cm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
        .cm-dish { min-height: 96px; gap: 4px; border-radius: 14px; border: 1px solid #EDE0C4; background: #fff; padding: 12px; display: flex; flex-direction: column; justify-content: space-between; align-items: flex-start; text-align: left; font: inherit; cursor: pointer; color: #1A0F00; }
        .cm-dish:hover { border-color: #C98F0F; }
        .cm-dish.in { background: #FFF8E7; border-color: #C98F0F; }
        .cm-dish.out { background: #F3EFE6; cursor: not-allowed; color: #7A6A55; }
        .cm-dish-wrap { position: relative; }
        .cm-dish-wrap .cm-dish { width: 100%; height: 100%; }
        .cm-dish-wrap.has-qty .cm-dish { padding-bottom: 56px; }
        .cm-stepper { position: absolute; left: 8px; right: 8px; bottom: 8px; display: flex; align-items: center; justify-content: space-between; background: #2C1A00; border-radius: 12px; height: 42px; padding: 0 4px; box-shadow: 0 3px 10px rgba(44,26,0,.25); }
        .cm-stepper button { width: 44px; height: 38px; border: 0; border-radius: 10px; background: transparent; color: #FFF8E7; font-size: 22px; font-weight: 800; line-height: 1; cursor: pointer; font-family: inherit; }
        .cm-stepper button:hover { background: rgba(255,248,231,.12); }
        .cm-stepper button:active { transform: scale(.94); }
        .cm-stepper span { color: #FFF8E7; font-weight: 900; font-size: 17px; min-width: 28px; text-align: center; }
        .cm-qty { background: #2C1A00; color: #FFF8E7; font-size: 13px; font-weight: 800; min-width: 28px; height: 28px; border-radius: 14px; display: inline-flex; align-items: center; justify-content: center; }
        .cm-bill { background: #fff; border: 1px solid #EDE0C4; border-radius: 18px; display: flex; flex-direction: column; position: sticky; top: 80px; }
        /* Desktop: the bill fits the screen and scrolls by itself (the dish list does not move); total + Place order stay visible */
        @media (min-width: 1025px) {
            .cm-bill { max-height: calc(100vh - 96px); overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; }
            .cm-foot { position: sticky; bottom: 0; z-index: 3; box-shadow: 0 -8px 16px -10px rgba(80,50,0,.25); }
            .cm-lines { max-height: none !important; overflow: visible !important; }
            /* open-bill tabs stay pinned at the top — nothing gets cut while the bill scrolls */
            .cm-tabsbar { position: sticky; top: 0; z-index: 4; flex-shrink: 0; }
        }

        /* Compact bill footer: one summary line, slim pay buttons — leaves room for the dishes */
        .cm-foot { padding: 8px 14px 10px; border-top: 1px solid #EDE0C4; display: flex; flex-direction: column; gap: 7px; background: #FBF8F1; border-radius: 0 0 18px 18px; }
        .cm-sumline { display: flex; align-items: flex-end; justify-content: space-between; gap: 10px; }
        .cm-sumparts { display: flex; flex-wrap: wrap; gap: 2px 10px; font-size: 12.5px; color: #6B5A3E; font-weight: 600; min-width: 0; }
        .cm-sumparts .ok { color: #11622F; font-weight: 800; }
        .cm-sumtotal { font-size: 20px; font-weight: 900; color: #1A0F00; white-space: nowrap; line-height: 1.1; text-align: right; }
        .cm-sumtotal small { display: block; font-size: 11px; font-weight: 700; color: #6B5A3E; text-transform: uppercase; letter-spacing: .05em; }
        .cm-pays { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px; }
        .cm-foot .cm-pay { height: 38px; font-size: 13.5px; border-radius: 10px; }
        .cm-payhint { font-size: 11.5px; color: #6B5A3E; margin-top: -3px; line-height: 1.3; }
        .cm-foot .cm-go { height: 46px; font-size: 16px; }
        .dark .cm-sumparts, .dark .cm-payhint, .dark .cm-sumtotal small { color: #d4d4d8; } .dark .cm-sumtotal { color: #fff; }
        .dark .cm-foot { background: rgb(24 24 27) !important; border-color: rgb(63 63 70) !important; }
        .dark .cm-search, .dark .cm-catnav { background: rgb(24 24 27); border-color: rgb(63 63 70); color: #fff; }
        .dark .cm-search input { color: #fff; }
        .dark .cm-bill, .dark .cm-dish, .dark .cm-tab { background: rgb(24 24 27); color: #fff; border-color: rgb(63 63 70); }
        .cm-seg { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); background: #F3EAD6; border-radius: 12px; padding: 4px; gap: 4px; }
        .cm-seg button { height: 40px; border-radius: 9px; border: 0; background: transparent; font: inherit; font-weight: 600; color: #4A3518; cursor: pointer; }
        .cm-seg button[aria-pressed="true"] { background: #fff; font-weight: 800; color: #1A0F00; box-shadow: 0 1px 3px rgba(100,60,0,.12); }
        .cm-step { display: flex; align-items: center; border: 1px solid #C98F0F; border-radius: 10px; height: 36px; background: #FFF8E7; }
        .cm-step button { width: 36px; height: 34px; border: 0; background: none; font-size: 18px; font-weight: 800; color: #8A5A00; cursor: pointer; }
        .cm-pay { height: 48px; border-radius: 12px; border: 1px solid #EDE0C4; background: #fff; font: inherit; font-weight: 800; cursor: pointer; color: #1A0F00; }
        .cm-pay[aria-pressed="true"] { border: 2px solid #C98F0F; background: #FFF8E7; }
        .cm-go { height: 56px; border-radius: 14px; border: 0; background: #E6A817; color: #1A0F00; font: inherit; font-size: 17px; font-weight: 900; cursor: pointer; }
        .cm-go:disabled { opacity: .5; cursor: not-allowed; }
        .cm-details-btn { display: flex; align-items: center; justify-content: space-between; gap: 10px; width: 100%; min-height: 46px; padding: 0 14px; border: 1px dashed #D9C49A; border-radius: 12px; background: #FFFBF2; font: inherit; font-size: 14px; color: #3B2A12; cursor: pointer; text-align: left; }
        .cm-details-btn:hover { background: #FFF4DC; }
        .cm-details-btn[aria-expanded="true"] { border-style: solid; border-color: #E6A817; }
        .cm-details-sum { font-size: 12.5px; font-weight: 600; color: #8A7A5C; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .cm-details-chev { font-size: 16px; color: #8A5A00; flex-shrink: 0; }
        .dark .cm-details-btn { background: rgb(39 39 42); border-color: rgb(82 82 91); color: #f4f4f5; }
        .cm-tabsbar { display: flex; gap: 6px; padding: 10px 10px 0; overflow-x: auto; scrollbar-width: thin; border-bottom: 1px solid #EDE0C4; background: #FBF8F1; border-radius: 18px 18px 0 0; }
        .cm-billtab { display: flex; align-items: center; flex-shrink: 0; border: 1px solid #EDE0C4; border-bottom: 0; border-radius: 10px 10px 0 0; background: #F3EAD6; }
        .cm-billtab.on { background: #fff; border-color: #C98F0F; box-shadow: 0 -2px 0 #E6A817 inset; }
        .cm-billtab-main { display: flex; align-items: center; gap: 6px; height: 40px; padding: 0 6px 0 12px; border: 0; background: none; font: inherit; font-size: 13px; font-weight: 700; color: #1A0F00; cursor: pointer; white-space: nowrap; }
        .cm-billtab.on .cm-billtab-main { font-weight: 800; }
        .cm-billtab-count { background: #2C1A00; color: #FFF8E7; font-size: 11px; font-weight: 800; min-width: 20px; height: 20px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; padding: 0 5px; }
        .cm-billtab-x { width: 28px; height: 40px; border: 0; background: none; color: #9F1D1D; font-size: 18px; font-weight: 700; cursor: pointer; }
        .cm-newbill { flex-shrink: 0; height: 40px; padding: 0 12px; border: 1px dashed #C98F0F; border-bottom: 0; border-radius: 10px 10px 0 0; background: transparent; color: #8A5A00; font: inherit; font-size: 13px; font-weight: 800; cursor: pointer; white-space: nowrap; }
        .dark .cm-tabsbar { background: rgb(39 39 42); border-color: rgb(63 63 70); }
    </style>

    <div class="cm-wrap">
        <section aria-label="Menu" class="cm-menu">
            <div class="cm-toolbar">
            @if (count($pending))
                <div class="cm-strip" wire:poll.10s>
            <strong style="margin-right: 4px">New online orders</strong>
                    @foreach ($pending as $o)
                <div class="cm-pend" wire:key="p-{{ $o->id }}">
                    <span><strong>#{{ substr($o->order_number, -4) }}</strong> · {{ ['delivery' => 'Delivery', 'takeaway' => 'Take Away', 'dine_in' => 'Dine In'][$o->order_type ?? 'delivery'] ?? $o->order_type }} · ₹{{ number_format($o->total, 0) }}</span>
                    <button type="button" class="sp-btn sp-btn-amber" style="height: 34px" wire:click="acceptOnline({{ $o->id }})">Accept</button>
                </div>
                    @endforeach
                </div>
            @else
                <div wire:poll.15s></div>
            @endif

            <div class="cm-search">
                <span aria-hidden="true">🔍</span>
                <input type="search" placeholder="Search dish or type initials… (pt = Paneer Tikka)" aria-label="Search dishes" wire:model.live.debounce.250ms="search" autofocus autocomplete="off">
                <span class="cm-count">{{ $menu->count() }} {{ $menu->count() === 1 ? 'dish' : 'dishes' }}{{ $menu->where('is_available', false)->count() ? ' · ' . $menu->where('is_available', false)->count() . ' sold out' : '' }}</span>
            </div>
            <div class="cm-catrow" x-data>
                <button type="button" class="cm-catnav" aria-label="Scroll categories left" x-on:click="$refs.cats.scrollBy({ left: -320, behavior: 'smooth' })">‹</button>
            <div class="cm-tabs" role="tablist" aria-label="Categories" x-ref="cats">
                <button type="button" role="tab" class="cm-tab" aria-selected="{{ $category === 'all' ? 'true' : 'false' }}" wire:click="$set('category', 'all')">All</button>
                <button type="button" role="tab" class="cm-tab" aria-selected="{{ $category === 'bestsellers' ? 'true' : 'false' }}" wire:click="$set('category', 'bestsellers')">Bestsellers</button>
                @foreach ($cats as $c)
                    <button type="button" role="tab" class="cm-tab" aria-selected="{{ $category === $c->slug ? 'true' : 'false' }}" wire:click="$set('category', '{{ $c->slug }}')" wire:key="cat-{{ $c->slug }}">{{ $c->name }}</button>
                @endforeach
            </div>
                <button type="button" class="cm-catnav" aria-label="Scroll categories right" x-on:click="$refs.cats.scrollBy({ left: 320, behavior: 'smooth' })">›</button>
            </div>
            </div>{{-- /toolbar --}}
            <div class="cm-grid">
                @forelse ($menu as $d)
                    @php $q = $qtyByDish[$d->id] ?? 0; @endphp
                    <div class="cm-dish-wrap {{ $q && $d->is_available ? 'has-qty' : '' }}" wire:key="d-{{ $d->id }}">
                    <button type="button" class="cm-dish {{ ! $d->is_available ? 'out' : ($q ? 'in' : '') }}" wire:click="add({{ $d->id }})" @disabled(! $d->is_available) aria-label="Add {{ $d->name }}, ₹{{ number_format($d->price, 0) }}{{ $q ? ', ' . $q . ' in bill' : '' }}">
                        <span title="{{ $d->name }}" style="font-size: 14px; font-weight: 700; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden">{{ $d->name }}</span>
                        @if ($d->hasOptions())<span style="font-size: 11px; font-weight: 800; color: #9A3412">Choose options ›</span>@endif
                        @if ($d->quantity_label)<span style="font-size: 11px; font-weight: 600; color: #8A5A00">{{ $d->quantity_label }}</span>@endif
                        @if (($tw = $d->availability) && ! $tw['now'])<span style="font-size: 11px; font-weight: 700; color: #B45309" title="Website sells this only at these hours">🕐 {{ $tw['label'] }}</span>@endif
                        <span style="display: flex; justify-content: space-between; align-items: center; width: 100%">
                            <span style="font-size: 15px; font-weight: 800">₹{{ number_format($d->price, 0) }}</span>
                            @if (! $d->is_available)<span style="font-size: 11px; font-weight: 800; color: #9F1D1D">SOLD OUT</span>@endif
                        </span>
                    </button>
                    @if ($q && $d->is_available)
                        {{-- − qty + right on the tile, so the order taker never has to scroll the bill --}}
                        <div class="cm-stepper" role="group" aria-label="{{ $d->name }} quantity">
                            <button type="button" wire:click="minusDish({{ $d->id }})" aria-label="Remove one {{ $d->name }}">−</button>
                            <span aria-live="polite">{{ $q }}</span>
                            <button type="button" wire:click="add({{ $d->id }})" aria-label="Add one {{ $d->name }}">+</button>
                        </div>
                    @endif
                    </div>
                @empty
                    <div class="sp-empty" style="grid-column: 1 / -1">No dishes match.</div>
                @endforelse
            </div>
        </section>

        <aside class="cm-bill" aria-label="Current bill">
            {{-- Open bills: one tab per table / customer --}}
            <div class="cm-tabsbar" role="tablist" aria-label="Open bills">
                @foreach ($tabs as $t)
                    <div class="cm-billtab {{ $t['active'] ? 'on' : '' }}" wire:key="tab-{{ $t['id'] }}">
                        <button type="button" role="tab" aria-selected="{{ $t['active'] ? 'true' : 'false' }}" class="cm-billtab-main" wire:click="switchBill('{{ $t['id'] }}')" title="Opened {{ $t['opened'] }}">
                            <span>{{ $t['label'] }}</span>
                            @if ($t['count'])<span class="cm-billtab-count">{{ $t['count'] }}</span>@endif
                        </button>
                        @if (count($tabs) > 1 || $t['count'])
                            <button type="button" class="cm-billtab-x" aria-label="Close {{ $t['label'] }}" wire:click="closeBill('{{ $t['id'] }}')" @if ($t['count']) wire:confirm="Close {{ $t['label'] }}? Its items will be removed." @endif>×</button>
                        @endif
                    </div>
                @endforeach
                <button type="button" class="cm-newbill" wire:click="newBill" aria-label="Open a new bill">+ New bill</button>
            </div>
            <div style="padding: 16px 18px; border-bottom: 1px solid #F3EAD6; display: flex; flex-direction: column; gap: 10px">
                <div class="sp-row"><h2 style="margin: 0; font-size: 18px; font-weight: 800">{{ collect($tabs)->firstWhere('active', true)['label'] ?? 'Current bill' }}</h2>
                    @if (count($lines))<button type="button" style="background: none; border: 0; color: #9F1D1D; font: inherit; font-weight: 700; cursor: pointer; min-height: 40px" wire:click="clearBill">Clear</button>@endif
                </div>
                <div class="cm-seg" role="group" aria-label="Order type">
                    <button type="button" aria-pressed="{{ $orderType === 'dine_in' ? 'true' : 'false' }}" wire:click="$set('orderType', 'dine_in')">Dine In</button>
                    <button type="button" aria-pressed="{{ $orderType === 'takeaway' ? 'true' : 'false' }}" wire:click="$set('orderType', 'takeaway')">Take Away</button>
                    <button type="button" aria-pressed="{{ $orderType === 'delivery' ? 'true' : 'false' }}" wire:click="$set('orderType', 'delivery')">🛵 Delivery</button>
                </div>
                @if ($orderType === 'delivery')
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px">
                        <input class="sp-input" placeholder="Customer name" aria-label="Customer name" wire:model.blur="customerName">
                        <input class="sp-input" type="tel" placeholder="Phone * (rider calls)" aria-label="Customer phone (required for delivery)" wire:model.blur="phone">
                    </div>
                    <textarea class="sp-input" rows="2" style="height: auto; padding-top: 10px; resize: vertical" placeholder="Full delivery address * (house no, society, area, landmark)" aria-label="Delivery address" wire:model.blur="address"></textarea>
                    <div style="display: grid; grid-template-columns: 1fr 120px; gap: 8px; align-items: center">
                        <span style="font-size: 13px; font-weight: 700; color: #4A3518">Delivery charge</span>
                        <input class="sp-input" type="number" min="0" step="1" inputmode="numeric" placeholder="₹0" aria-label="Delivery charge" wire:model.live.debounce.400ms="deliveryFee" style="text-align: right; font-weight: 800">
                    </div>
                    <input class="sp-input" placeholder="Note for kitchen (optional)" aria-label="Note for kitchen" wire:model.blur="note">
                @else
                    @php
                        $filled = array_values(array_filter([
                            $orderType === 'dine_in' && trim($table) !== '' ? 'Table ' . trim($table) : null,
                            trim($customerName) ?: null,
                            trim($phone) ?: null,
                            trim($note) !== '' ? '📝 note' : null,
                        ]));
                    @endphp
                    <button type="button" class="cm-details-btn" wire:click="$toggle('showDetails')" aria-expanded="{{ $showDetails ? 'true' : 'false' }}">
                        <span style="display:flex;align-items:center;gap:8px;min-width:0">
                            <span aria-hidden="true">👤</span>
                            <span style="font-weight:800">Customer details</span>
                            @if (! $showDetails)
                                <span class="cm-details-sum">{{ $filled ? implode(' · ', $filled) : ($orderType === 'dine_in' ? 'table, name, phone, note' : 'name, phone, note') }}</span>
                            @endif
                        </span>
                        <span class="cm-details-chev" aria-hidden="true">{{ $showDetails ? '▴' : '▾' }}</span>
                    </button>
                    @if ($showDetails)
                        @if ($orderType === 'dine_in')
                            <div style="display: grid; grid-template-columns: 90px 1fr; gap: 8px">
                                <input class="sp-input" placeholder="Table" aria-label="Table number" wire:model.blur="table">
                                <input class="sp-input" placeholder="Customer name (optional)" aria-label="Customer name (optional)" wire:model.blur="customerName" autocomplete="off">
                            </div>
                            <input class="sp-input" type="tel" placeholder="Phone (optional, for points)" aria-label="Customer phone (optional)" wire:model.blur="phone">
                        @else
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px">
                                <input class="sp-input" placeholder="Customer name (optional)" aria-label="Customer name (optional)" wire:model.blur="customerName" autocomplete="off">
                                <input class="sp-input" type="tel" placeholder="Phone (optional)" aria-label="Customer phone (optional)" wire:model.blur="phone">
                            </div>
                        @endif
                        <input class="sp-input" placeholder="Note for kitchen (optional)" aria-label="Note for kitchen" wire:model.blur="note">
                    @endif
                @endif
            </div>

            <div class="cm-lines" style="padding: 4px 18px; max-height: 340px; overflow-y: auto">
                @forelse ($lines as $l)
                    <div class="sp-row" style="padding: 10px 0; border-bottom: 1px solid #F3EAD6" wire:key="l-{{ md5($l['key']) }}">
                        <div style="flex: 1; min-width: 0"><div style="font-size: 14px; font-weight: 700">{{ $l['name'] }}</div><div class="sp-muted">₹{{ number_format($l['price'], 0) }} each</div></div>
                        <div class="cm-step">
                            <button type="button" aria-label="Remove one {{ $l['name'] }}" wire:click="minus('{{ $l['key'] }}')">−</button>
                            <span style="min-width: 18px; text-align: center; font-weight: 800">{{ $l['qty'] }}</span>
                            <button type="button" aria-label="Add one {{ $l['name'] }}" wire:click="plus('{{ $l['key'] }}')">+</button>
                        </div>
                        <strong style="width: 60px; text-align: right; font-size: 14px">₹{{ number_format($l['total'], 0) }}</strong>
                    </div>
                @empty
                    <div class="sp-empty" style="padding: 28px 0">Tap dishes on the left to add them.</div>
                @endforelse
                @if ($freeLine)
                    <div class="sp-row" style="padding: 10px 0; color: #11622F; font-weight: 700; font-size: 14px"><span>{{ $freeLine['name'] }}</span><span>FREE</span></div>
                @endif
            </div>

            <div class="cm-foot">
                @php $fmt = fn ($v) => number_format((float) $v, fmod((float) $v, 1) ? 2 : 0); @endphp
                <div class="cm-sumline">
                    <div class="cm-sumparts">
                        <span>{{ array_sum(array_column($lines, 'qty')) }} items ₹{{ number_format($subtotal, 0) }}</span>
                        @if ($discount > 0)<span class="ok">Offer −₹{{ number_format($discount, 0) }}</span>@endif
                        @if (($gst['gst_amount'] ?? 0) > 0)<span>GST {{ rtrim(rtrim(number_format($gst['gst_rate'], 2), '0'), '.') }}%{{ $gst['gst_mode'] === 'inclusive' ? ' incl.' : '' }} {{ $gst['gst_mode'] === 'inclusive' ? '' : '+' }}₹{{ number_format($gst['gst_amount'], 2) }}</span>@endif
                        @if ($deliveryFeeAmount > 0)<span>🛵 +₹{{ $fmt($deliveryFeeAmount) }}</span>@endif
                    </div>
                    <div class="cm-sumtotal"><small>Total</small>₹{{ $fmt($total) }}</div>
                </div>
                <div class="cm-pays">
                    <button type="button" class="cm-pay" aria-pressed="{{ $payment === 'cash' ? 'true' : 'false' }}" wire:click="$set('payment', 'cash')" title="Bill is settled as CASH when you place the order">Cash</button>
                    <button type="button" class="cm-pay" aria-pressed="{{ $payment === 'upi' ? 'true' : 'false' }}" wire:click="$set('payment', 'upi')" title="Bill is settled as UPI when you place the order">UPI</button>
                    <button type="button" class="cm-pay" aria-pressed="{{ $payment === 'card' ? 'true' : 'false' }}" wire:click="$set('payment', 'card')" title="Bill is settled as CARD when you place the order">Card</button>
                    <button type="button" class="cm-pay" aria-pressed="{{ $payment === 'later' ? 'true' : 'false' }}" wire:click="$set('payment', 'later')" title="Customer pays later (dine-in after eating, or cash on delivery) — settle the bill later from Orders">{{ $orderType === 'delivery' ? 'COD' : 'Pay later' }}</button>
                </div>
                @if ($payment === 'later')
                    <div class="cm-payhint">{{ $orderType === 'delivery' ? 'COD — settle from Orders / Hisab when the rider brings the money.' : 'Bill stays “Unsettled” — settle it from Orders when the customer pays.' }}</div>
                @endif
                <button type="button" class="cm-go" wire:click="placeOrder" wire:loading.attr="disabled" @disabled(! count($lines))>
                    <span wire:loading.remove wire:target="placeOrder">Place order &amp; print · ₹{{ number_format($total, fmod((float) $total, 1) ? 2 : 0) }}</span>
                    <span wire:loading wire:target="placeOrder">Placing…</span>
                </button>
                @if ($lastOrder)
                    <div style="font-size: 13px; background: #E8F6EC; color: #11622F; padding: 8px 10px; border-radius: 10px">
                        Order #{{ substr($lastOrder->order_number, -6) }} placed.
                        <a href="{{ route('admin.order.print', ['order' => $lastOrder->id, 'type' => 'both']) }}" target="_blank" rel="noopener" style="font-weight: 800; color: #11622F">Print again</a>
                    </div>
                @endif
            </div>
        </aside>
    </div>

    {{-- Options picker: which bread / sabji / add-ons for this dish --}}
    @if ($picker)
        <div class="cm-pick-backdrop" wire:click.self="cancelPick" wire:keydown.escape.window="cancelPick">
            <div class="cm-pick" role="dialog" aria-modal="true" aria-labelledby="cm-pick-title">
                <div style="padding: 16px 18px; border-bottom: 1px solid #EDE0C4; display: flex; justify-content: space-between; align-items: center; gap: 10px">
                    <div>
                        <div id="cm-pick-title" style="font-size: 18px; font-weight: 800">{{ $picker->name }}</div>
                        <div class="sp-muted">₹{{ number_format($picker->price, 0) }}{{ $picker->quantity_label ? ' · ' . $picker->quantity_label : '' }}</div>
                    </div>
                    <button type="button" wire:click="cancelPick" aria-label="Close" style="width: 40px; height: 40px; border-radius: 50%; border: 1px solid #EDE0C4; background: #fff; font-size: 16px; cursor: pointer">✕</button>
                </div>
                <div style="padding: 14px 18px; overflow-y: auto; flex: 1">
                    @php $extra = 0; @endphp
                    @foreach ($pickerGroups as $gi => $g)
                        @php $sel = $pick[$gi] ?? []; @endphp
                        <div style="margin-bottom: 14px">
                            <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 6px">
                                <strong style="font-size: 15px">{{ $g['name'] }}</strong>
                                <span class="sp-muted" style="font-size: 12px">
                                    {{ $g['type'] === 'single' ? 'Pick 1' : ($g['max'] ? 'Up to ' . $g['max'] : 'Pick any') }}{{ $g['required'] ? ' · required' : ' · optional' }}
                                </span>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px">
                                @foreach ($g['choices'] as $ci => $c)
                                    @php $on = in_array($ci, $sel, true); if ($on) $extra += $c['price']; @endphp
                                    <button type="button" class="cm-choice {{ $on ? 'on' : '' }}" wire:click="togglePick({{ $gi }}, {{ $ci }})" wire:key="pk-{{ $picker->id }}-{{ $gi }}-{{ $ci }}" @disabled(! $c['available']) aria-pressed="{{ $on ? 'true' : 'false' }}">
                                        <span style="font-weight: 700">{{ $c['name'] }}</span>
                                        <span style="font-size: 12px">{{ ! $c['available'] ? 'Not available' : ($c['price'] > 0 ? '+₹' . number_format($c['price'], 0) : 'No extra') }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <div style="padding: 14px 18px; border-top: 1px solid #EDE0C4; background: #FBF8F1; border-radius: 0 0 18px 18px">
                    <button type="button" class="cm-go" style="width: 100%" wire:click="confirmPick">Add to bill · ₹{{ number_format((float) $picker->price + $extra, 0) }}</button>
                </div>
            </div>
        </div>
    @endif

    <style>
        .cm-pick-backdrop { position: fixed; inset: 0; z-index: 60; background: rgba(26,15,0,.5); display: flex; align-items: center; justify-content: center; padding: 16px; }
        .cm-pick { width: 100%; max-width: 620px; max-height: 86vh; background: #fff; border-radius: 18px; display: flex; flex-direction: column; box-shadow: 0 20px 60px rgba(0,0,0,.25); }
        .cm-choice { display: flex; flex-direction: column; align-items: flex-start; gap: 2px; text-align: left; padding: 12px; min-height: 60px; border-radius: 12px; border: 2px solid #EDE0C4; background: #fff; color: #1A0F00; cursor: pointer; font: inherit; }
        .cm-choice:hover:not(:disabled) { border-color: #E6A817; }
        .cm-choice.on { border-color: #E6A817; background: #FFF5DD; box-shadow: inset 0 0 0 1px #E6A817; }
        .cm-choice:disabled { opacity: .45; cursor: not-allowed; }
    </style>

    {{-- Open the print window when an order is placed (falls back to the "Print again" link if the browser blocks pop-ups) --}}
    <div x-data x-on:sp-print.window="window.open($event.detail.url, '_blank', 'width=420,height=700')"></div>
</x-filament-panels::page>
