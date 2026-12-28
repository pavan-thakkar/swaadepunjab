<x-filament-panels::page>
    <style>
        /* ===== POS layout: categories | dish tiles | bill — fills the whole screen ===== */
        .fi-header { display: none; }
        .fi-page > section { padding-top: 10px !important; padding-bottom: 10px !important; row-gap: 0 !important; }
        @media (min-width: 1024px) {
            .fi-topbar { display: none !important; }
            .fi-main { padding-left: 10px !important; padding-right: 10px !important; }
        }
        .cm { --amb: #E6A817; --amb2: #C98F0F; --ink: #1A0F00; --soft: #6B5A3E; --line: #EDE0C4; --cream: #FBF8F1; --dark: #2C1A00; --veg: #1BA672; color: var(--ink); }
        .cm-pos { display: grid; grid-template-columns: 190px minmax(0, 1fr) 420px; gap: 0; background: #fff; border: 1px solid var(--line); border-radius: 16px; overflow: hidden; }
        @media (min-width: 901px) {
            .cm { display: flex; flex-direction: column; height: calc(100vh - 4rem - 20px); min-height: 480px; gap: 8px; }
            .cm-pos { flex: 1 1 auto; min-height: 0; }
            .cm-cats, .cm-tiles, .cm-lines { overflow-y: auto; overscroll-behavior: contain; scrollbar-width: thin; }
        }
        @media (min-width: 1024px) { .cm { height: calc(100vh - 20px); } }
        @media (min-width: 901px) and (max-width: 1280px) { .cm-pos { grid-template-columns: 160px minmax(0, 1fr) 360px; } }

        /* new online orders strip */
        .cm-strip { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; background: var(--dark); color: #FFF8E7; border-radius: 12px; padding: 6px 10px; font-size: 13.5px; flex: 0 0 auto; }
        .cm-pend { display: flex; align-items: center; gap: 10px; background: rgba(255,248,231,0.08); border: 1px solid var(--amb); border-radius: 10px; padding: 4px 6px 4px 10px; }

        /* left: categories */
        .cm-cats { background: #F7F1E3; border-right: 1px solid var(--line); display: flex; flex-direction: column; min-height: 0; }
        .cm-cat { display: block; width: 100%; text-align: left; padding: 13px 12px 13px 14px; border: 0; border-left: 4px solid transparent; border-bottom: 1px solid #EFE5CF; background: transparent; font: inherit; font-size: 14px; font-weight: 600; line-height: 1.25; color: #3B2A12; cursor: pointer; }
        .cm-cat:hover { background: #FFF8E7; }
        .cm-cat.on { background: #fff; border-left-color: var(--amb); color: var(--ink); font-weight: 900; }
        .cm-cat .n { float: right; font-size: 11.5px; font-weight: 800; color: #A08B66; margin-left: 6px; }

        /* middle: search + text tiles */
        .cm-mid { display: flex; flex-direction: column; min-width: 0; min-height: 0; background: #F4F1EA; }
        .cm-search { display: flex; align-items: center; gap: 10px; height: 46px; margin: 10px 12px 6px; padding: 0 14px; background: #fff; border: 2px solid #D9C49A; border-radius: 10px; flex: 0 0 auto; }
        .cm-search:focus-within { border-color: var(--amb2); box-shadow: 0 0 0 3px rgba(230,168,23,.18); }
        .cm-search input { flex: 1; min-width: 0; height: 100%; border: 0; outline: 0; background: transparent; font: inherit; font-size: 15px; color: var(--ink); }
        .cm-search .x { border: 0; background: none; font-size: 18px; color: #A08B66; cursor: pointer; }
        .cm-count { font-size: 12px; font-weight: 700; color: #8A7A5C; white-space: nowrap; }
        .cm-tiles { flex: 1 1 auto; min-height: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 10px; padding: 6px 12px 14px; align-content: start; }
        .cm-tile { position: relative; min-height: 78px; padding: 10px 12px 10px 14px; border: 1px solid #E4DCCB; border-left: 4px solid var(--veg); border-radius: 6px; background: #fff; text-align: left; font: inherit; cursor: pointer; color: var(--ink); display: flex; flex-direction: column; justify-content: space-between; gap: 4px; box-shadow: 0 1px 2px rgba(80,50,0,.06); }
        .cm-tile:hover { border-color: var(--amb2); border-left-color: var(--veg); box-shadow: 0 3px 10px rgba(80,50,0,.12); }
        .cm-tile:active { transform: scale(.98); }
        .cm-tile.in { background: #FFF8E7; border-color: var(--amb2); border-left-color: var(--veg); }
        .cm-tile.out { background: #EFEBE3; color: #8A7A5C; border-left-color: #C9BFA9; cursor: not-allowed; }
        .cm-tile .nm { font-size: 14.5px; font-weight: 600; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; padding-right: 22px; }
        .cm-tile .ft { display: flex; justify-content: space-between; align-items: center; gap: 6px; font-size: 12px; }
        .cm-tile .pr { font-weight: 800; font-size: 13px; color: #4A3518; }
        .cm-tile .op { color: #9A3412; font-weight: 800; font-size: 11px; }
        .cm-tile .so { color: #9F1D1D; font-weight: 900; font-size: 11px; }
        .cm-tile .hr { color: #B45309; font-weight: 700; font-size: 11px; }
        .cm-tile .q { position: absolute; top: 6px; right: 6px; min-width: 24px; height: 24px; padding: 0 6px; border-radius: 12px; background: var(--dark); color: #FFF8E7; font-size: 12.5px; font-weight: 900; display: inline-flex; align-items: center; justify-content: center; }

        /* right: bill */
        .cm-bill { display: flex; flex-direction: column; min-height: 0; border-left: 1px solid var(--line); background: #fff; }
        .cm-billtabs { display: flex; gap: 4px; padding: 6px 8px 0; overflow-x: auto; scrollbar-width: none; background: var(--cream); border-bottom: 1px solid var(--line); flex: 0 0 auto; }
        .cm-billtab { display: flex; align-items: center; flex-shrink: 0; border: 1px solid var(--line); border-bottom: 0; border-radius: 8px 8px 0 0; background: #F3EAD6; }
        .cm-billtab.on { background: #fff; border-color: var(--amb2); box-shadow: 0 -2px 0 var(--amb) inset; }
        .cm-billtab-main { display: flex; align-items: center; gap: 6px; height: 32px; padding: 0 4px 0 10px; border: 0; background: none; font: inherit; font-size: 12.5px; font-weight: 700; color: var(--ink); cursor: pointer; white-space: nowrap; }
        .cm-billtab-count { background: var(--dark); color: #FFF8E7; font-size: 10.5px; font-weight: 800; min-width: 18px; height: 18px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; padding: 0 5px; }
        .cm-billtab-x { width: 24px; height: 32px; border: 0; background: none; color: #9F1D1D; font-size: 16px; font-weight: 700; cursor: pointer; }
        .cm-newbill { flex-shrink: 0; height: 32px; padding: 0 10px; border: 1px dashed var(--amb2); border-bottom: 0; border-radius: 8px 8px 0 0; background: transparent; color: #8A5A00; font: inherit; font-size: 12.5px; font-weight: 800; cursor: pointer; white-space: nowrap; }
        .cm-types { display: grid; grid-template-columns: repeat(3, 1fr); border-bottom: 1px solid var(--line); flex: 0 0 auto; }
        .cm-type { height: 50px; border: 0; border-right: 1px solid var(--line); background: #fff; font: inherit; font-size: 15px; font-weight: 700; color: #4A3518; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; }
        .cm-type:last-child { border-right: 0; }
        .cm-type.on { background: #FFF1CC; color: var(--ink); font-weight: 900; box-shadow: inset 0 -3px 0 var(--amb); }
        .cm-cust { display: flex; align-items: stretch; border-bottom: 1px solid var(--line); flex: 0 0 auto; min-height: 50px; }
        .cm-ib { width: 54px; flex: 0 0 54px; border: 0; border-right: 1px solid var(--line); background: #fff; font-size: 19px; cursor: pointer; position: relative; }
        .cm-ib.on { background: #FFF8E7; }
        .cm-ib .dot { position: absolute; top: 9px; right: 11px; width: 8px; height: 8px; border-radius: 4px; background: var(--veg); }
        .cm-custsum { flex: 1; min-width: 0; display: flex; align-items: center; padding: 0 12px; font-size: 13px; font-weight: 700; color: var(--soft); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .cm-typetag { flex: 0 0 auto; display: flex; align-items: center; padding: 0 14px; background: var(--amb); color: var(--ink); font-weight: 900; font-size: 13.5px; white-space: nowrap; }
        .cm-form { padding: 10px 12px; border-bottom: 1px solid var(--line); background: var(--cream); display: flex; flex-direction: column; gap: 8px; flex: 0 0 auto; }
        .cm-thead { display: grid; grid-template-columns: minmax(0, 1fr) 112px 70px; gap: 6px; padding: 9px 14px; font-size: 12px; font-weight: 900; letter-spacing: .05em; color: #6B5A3E; text-transform: uppercase; border-bottom: 1px solid var(--line); flex: 0 0 auto; }
        .cm-lines { flex: 1 1 auto; min-height: 0; }
        .cm-line { display: grid; grid-template-columns: minmax(0, 1fr) 112px 70px; gap: 6px; align-items: center; padding: 9px 14px; border-bottom: 1px solid #F3EAD6; }
        .cm-line .nm { font-size: 14px; font-weight: 700; line-height: 1.25; }
        .cm-line .ea { font-size: 11.5px; color: #8A7A5C; margin-top: 1px; }
        .cm-line .tt { text-align: right; font-weight: 800; font-size: 14px; }
        .cm-step { display: flex; align-items: center; justify-content: space-between; border: 1px solid var(--amb2); border-radius: 8px; height: 34px; background: #FFF8E7; }
        .cm-step button { width: 34px; height: 32px; border: 0; background: none; font-size: 18px; font-weight: 800; color: #8A5A00; cursor: pointer; }
        .cm-step span { font-weight: 900; min-width: 22px; text-align: center; }
        .cm-empty { height: 100%; min-height: 160px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; color: #8A7A5C; padding: 20px; }
        .cm-empty .ic { font-size: 46px; opacity: .55; }
        .cm-empty b { color: var(--ink); font-size: 17px; margin-top: 8px; }
        .cm-totalbar { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 14px; border-top: 1px solid var(--line); background: var(--cream); flex: 0 0 auto; }
        .cm-clear { border: 1px solid #F3C7C7; background: #fff; color: #9F1D1D; font: inherit; font-weight: 800; font-size: 13px; border-radius: 8px; height: 34px; padding: 0 12px; cursor: pointer; }
        .cm-sumparts { font-size: 11.5px; color: var(--soft); font-weight: 600; text-align: right; line-height: 1.35; }
        .cm-sumparts .ok { color: #11622F; font-weight: 800; }
        .cm-total { font-size: 22px; font-weight: 900; white-space: nowrap; }
        .cm-total small { font-size: 13px; font-weight: 700; color: var(--soft); margin-right: 6px; }
        .cm-pays { display: grid; grid-template-columns: repeat(4, 1fr); border-top: 1px solid var(--line); flex: 0 0 auto; }
        .cm-pay { height: 46px; border: 0; border-right: 1px solid var(--line); background: #fff; font: inherit; font-weight: 800; font-size: 14px; color: #4A3518; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; white-space: nowrap; }
        .cm-pay:last-child { border-right: 0; }
        .cm-pay .ck { width: 16px; height: 16px; border-radius: 8px; background: #E4DCCB; color: #fff; font-size: 10px; display: inline-flex; align-items: center; justify-content: center; }
        .cm-pay.on { background: #ECFDF5; color: #065F46; }
        .cm-pay.on .ck { background: var(--veg); }
        .cm-pay.on.later { background: #FEF3C7; color: #92400E; } .cm-pay.on.later .ck { background: #D97706; }
        .cm-payhint { font-size: 11.5px; color: var(--soft); padding: 4px 14px 0; flex: 0 0 auto; }
        .cm-acts { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 6px; padding: 8px 10px 10px; flex: 0 0 auto; }
        .cm-act { height: 46px; border: 0; border-radius: 8px; font: inherit; font-weight: 800; font-size: 13.5px; cursor: pointer; color: #fff; line-height: 1.1; padding: 0 4px; }
        .cm-act:disabled { opacity: .45; cursor: not-allowed; }
        .cm-act.save { background: #B91C1C; } .cm-act.saveprint { background: #DC2626; }
        .cm-act.kot { background: #44403C; } .cm-act.kotprint { background: #57534E; }
        .cm-act.hold { background: #fff; color: var(--ink); border: 1px solid #C9BFA9; }
        .cm-act.main { box-shadow: 0 0 0 3px #FDE68A; }
        .cm-go { height: 52px; border-radius: 12px; border: 0; background: var(--amb); color: var(--ink); font: inherit; font-size: 16px; font-weight: 900; cursor: pointer; }
        .cm-done { margin: 0 10px 10px; font-size: 12.5px; background: #E8F6EC; color: #11622F; padding: 6px 10px; border-radius: 8px; flex: 0 0 auto; }

        /* phones / small tablets: stacked */
        @media (max-width: 900px) {
            .cm-pos { grid-template-columns: 1fr; }
            .cm-cats { flex-direction: row; overflow-x: auto; border-right: 0; border-bottom: 1px solid var(--line); }
            .cm-cat { width: auto; white-space: nowrap; border-left: 0; border-bottom: 3px solid transparent; }
            .cm-cat.on { border-bottom-color: var(--amb); }
            .cm-cat .n { display: none; }
            .cm-tiles { grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); max-height: 60vh; overflow-y: auto; }
            .cm-bill { border-left: 0; border-top: 1px solid var(--line); }
            .cm-acts { grid-template-columns: repeat(3, 1fr); }
        }
        .dark .cm-pos, .dark .cm-bill, .dark .cm-tile, .dark .cm-type, .dark .cm-pay, .dark .cm-ib, .dark .cm-search { background: rgb(24 24 27); color: #f4f4f5; border-color: rgb(63 63 70); }
        .dark .cm-cats, .dark .cm-mid, .dark .cm-form, .dark .cm-totalbar, .dark .cm-billtabs { background: rgb(39 39 42); }
        .dark .cm-cat, .dark .cm-search input { color: #f4f4f5; }
    </style>

    @php
        $fmt = fn ($v) => number_format((float) $v, fmod((float) $v, 1) ? 2 : 0);
        $typeLabel = ['dine_in' => 'Dine In', 'takeaway' => 'Pick Up', 'delivery' => 'Delivery'][$orderType] ?? 'Order';
        $filled = array_values(array_filter([
            $orderType === 'dine_in' && trim($table) !== '' ? 'Table ' . trim($table) : null,
            trim($customerName) ?: null,
            trim($phone) ?: null,
            $orderType === 'delivery' && trim($address) !== '' ? \Illuminate\Support\Str::limit(trim($address), 30) : null,
            trim($note) !== '' ? '📝 ' . \Illuminate\Support\Str::limit(trim($note), 24) : null,
        ]));
        $hasLines = count($lines) > 0;
        $mainAct = $payment === 'later' ? 'kot' : 'both';
    @endphp

    <div class="cm">
        @if (count($pending))
            <div class="cm-strip" wire:poll.10s>
                <strong style="margin-right: 4px">🔔 New online orders</strong>
                @foreach ($pending as $o)
                    <div class="cm-pend" wire:key="p-{{ $o->id }}">
                        <span><strong>#{{ substr($o->order_number, -4) }}</strong> · {{ ['delivery' => 'Delivery', 'takeaway' => 'Take Away', 'dine_in' => 'Dine In'][$o->order_type ?? 'delivery'] ?? $o->order_type }} · ₹{{ number_format($o->total, 0) }}</span>
                        <button type="button" class="sp-btn sp-btn-amber" style="height: 30px" wire:click="acceptOnline({{ $o->id }})">Accept</button>
                    </div>
                @endforeach
            </div>
        @else
            <div wire:poll.15s style="display:none"></div>
        @endif

        <div class="cm-pos">
            {{-- ===== left: categories ===== --}}
            <nav class="cm-cats" aria-label="Categories">
                <button type="button" class="cm-cat {{ $category === 'all' ? 'on' : '' }}" wire:click="$set('category', 'all')" aria-pressed="{{ $category === 'all' ? 'true' : 'false' }}">All dishes</button>
                <button type="button" class="cm-cat {{ $category === 'bestsellers' ? 'on' : '' }}" wire:click="$set('category', 'bestsellers')" aria-pressed="{{ $category === 'bestsellers' ? 'true' : 'false' }}">⭐ Bestsellers</button>
                @foreach ($cats as $c)
                    <button type="button" class="cm-cat {{ $category === $c->slug ? 'on' : '' }}" wire:click="$set('category', '{{ $c->slug }}')" wire:key="cat-{{ $c->slug }}" aria-pressed="{{ $category === $c->slug ? 'true' : 'false' }}">{{ $c->name }}</button>
                @endforeach
            </nav>

            {{-- ===== middle: search + dish tiles ===== --}}
            <section class="cm-mid" aria-label="Menu">
                <div class="cm-search">
                    <span aria-hidden="true">🔍</span>
                    <input type="search" id="cm-search" placeholder="Search item… (initials work: pt = Paneer Tikka)" aria-label="Search dishes" wire:model.live.debounce.250ms="search" autofocus autocomplete="off">
                    <span class="cm-count">{{ $menu->count() }}{{ $menu->where('is_available', false)->count() ? ' · ' . $menu->where('is_available', false)->count() . ' sold out' : '' }}</span>
                    @if ($search !== '')<button type="button" class="x" wire:click="$set('search', '')" aria-label="Clear search">✕</button>@endif
                </div>
                <div class="cm-tiles">
                    @forelse ($menu as $d)
                        @php $q = $qtyByDish[$d->id] ?? 0; $tw = $d->availability; @endphp
                        <button type="button" class="cm-tile {{ ! $d->is_available ? 'out' : ($q ? 'in' : '') }}" wire:click="add({{ $d->id }})" wire:key="d-{{ $d->id }}" @disabled(! $d->is_available)
                                title="{{ $d->name }} · ₹{{ number_format($d->price, 0) }}" aria-label="Add {{ $d->name }}, ₹{{ number_format($d->price, 0) }}{{ $q ? ', ' . $q . ' in bill' : '' }}">
                            @if ($q)<span class="q">{{ $q }}</span>@endif
                            <span class="nm">{{ $d->name }}</span>
                            <span class="ft">
                                <span class="pr">₹{{ number_format($d->price, 0) }}{{ $d->quantity_label ? ' · ' . $d->quantity_label : '' }}</span>
                                @if (! $d->is_available)<span class="so">SOLD OUT</span>
                                @elseif ($tw && ! $tw['now'])<span class="hr" title="Website sells this only at these hours">🕐 {{ $tw['label'] }}</span>
                                @elseif ($d->hasOptions())<span class="op">options ›</span>@endif
                            </span>
                        </button>
                    @empty
                        <div class="sp-empty" style="grid-column: 1 / -1">No dishes match.</div>
                    @endforelse
                </div>
            </section>

            {{-- ===== right: bill ===== --}}
            <aside class="cm-bill" aria-label="Current bill">
                <div class="cm-billtabs" role="tablist" aria-label="Open bills">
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

                <div class="cm-types" role="group" aria-label="Order type">
                    <button type="button" class="cm-type {{ $orderType === 'delivery' ? 'on' : '' }}" aria-pressed="{{ $orderType === 'delivery' ? 'true' : 'false' }}" wire:click="$set('orderType', 'delivery')">🛵 Delivery</button>
                    <button type="button" class="cm-type {{ $orderType === 'takeaway' ? 'on' : '' }}" aria-pressed="{{ $orderType === 'takeaway' ? 'true' : 'false' }}" wire:click="$set('orderType', 'takeaway')">🛍️ Pick Up</button>
                    <button type="button" class="cm-type {{ $orderType === 'dine_in' ? 'on' : '' }}" aria-pressed="{{ $orderType === 'dine_in' ? 'true' : 'false' }}" wire:click="$set('orderType', 'dine_in')">🍽️ Dine In</button>
                </div>

                <div class="cm-cust">
                    <button type="button" class="cm-ib {{ $showDetails ? 'on' : '' }}" wire:click="$toggle('showDetails')" aria-expanded="{{ $showDetails ? 'true' : 'false' }}" title="Customer details" aria-label="Customer details">👤@if (trim($customerName) !== '' || trim($phone) !== '' || trim($table) !== '')<span class="dot"></span>@endif</button>
                    <button type="button" class="cm-ib {{ $showDetails ? 'on' : '' }}" wire:click="$toggle('showDetails')" title="Note for kitchen" aria-label="Note for kitchen">📝@if (trim($note) !== '')<span class="dot"></span>@endif</button>
                    <div class="cm-custsum">{{ $filled ? implode(' · ', $filled) : ($orderType === 'delivery' ? 'Tap 👤 to add phone & address' : 'Tap 👤 for table, name, phone, note') }}</div>
                    <div class="cm-typetag">{{ $typeLabel }}{{ $orderType === 'dine_in' && trim($table) !== '' ? ' · T' . trim($table) : '' }}</div>
                </div>

                @if ($showDetails || $orderType === 'delivery')
                    <div class="cm-form">
                        @if ($orderType === 'delivery')
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px">
                                <input class="sp-input" placeholder="Customer name" aria-label="Customer name" wire:model.blur="customerName">
                                <input class="sp-input" type="tel" placeholder="Phone * (rider calls)" aria-label="Customer phone (required for delivery)" wire:model.blur="phone">
                            </div>
                            <textarea class="sp-input" rows="2" style="height: auto; padding-top: 8px; resize: vertical" placeholder="Full delivery address * (house no, society, area, landmark)" aria-label="Delivery address" wire:model.blur="address"></textarea>
                            <div style="display: grid; grid-template-columns: 1fr 110px; gap: 8px; align-items: center">
                                <input class="sp-input" placeholder="Note for kitchen (optional)" aria-label="Note for kitchen" wire:model.blur="note">
                                <input class="sp-input" type="number" min="0" step="1" inputmode="numeric" placeholder="🛵 ₹ fee" aria-label="Delivery charge" wire:model.live.debounce.400ms="deliveryFee" style="text-align: right; font-weight: 800">
                            </div>
                        @elseif ($orderType === 'dine_in')
                            <div style="display: grid; grid-template-columns: 80px 1fr 1fr; gap: 8px">
                                <input class="sp-input" placeholder="Table" aria-label="Table number" wire:model.blur="table">
                                <input class="sp-input" placeholder="Name (optional)" aria-label="Customer name (optional)" wire:model.blur="customerName" autocomplete="off">
                                <input class="sp-input" type="tel" placeholder="Phone (optional)" aria-label="Customer phone (optional)" wire:model.blur="phone">
                            </div>
                            <input class="sp-input" placeholder="Note for kitchen (optional)" aria-label="Note for kitchen" wire:model.blur="note">
                        @else
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px">
                                <input class="sp-input" placeholder="Name (optional)" aria-label="Customer name (optional)" wire:model.blur="customerName" autocomplete="off">
                                <input class="sp-input" type="tel" placeholder="Phone (optional)" aria-label="Customer phone (optional)" wire:model.blur="phone">
                            </div>
                            <input class="sp-input" placeholder="Note for kitchen (optional)" aria-label="Note for kitchen" wire:model.blur="note">
                        @endif
                    </div>
                @endif

                <div class="cm-thead"><span>Items</span><span style="text-align:center">Qty</span><span style="text-align:right">Price</span></div>
                <div class="cm-lines">
                    @forelse ($lines as $l)
                        <div class="cm-line" wire:key="l-{{ md5($l['key']) }}">
                            <div style="min-width: 0"><div class="nm">{{ $l['name'] }}</div><div class="ea">₹{{ number_format($l['price'], 0) }} each</div></div>
                            <div class="cm-step">
                                <button type="button" aria-label="Remove one {{ $l['name'] }}" wire:click="minus('{{ $l['key'] }}')">−</button>
                                <span>{{ $l['qty'] }}</span>
                                <button type="button" aria-label="Add one {{ $l['name'] }}" wire:click="plus('{{ $l['key'] }}')">+</button>
                            </div>
                            <div class="tt">₹{{ number_format($l['total'], 0) }}</div>
                        </div>
                    @empty
                        <div class="cm-empty"><span class="ic">🍽️</span><b>No item selected</b><span>Tap dishes on the left to add them</span></div>
                    @endforelse
                    @if ($freeLine)
                        <div class="cm-line" style="color: #11622F; font-weight: 700"><div class="nm">🎁 {{ $freeLine['name'] }}</div><div></div><div class="tt">FREE</div></div>
                    @endif
                </div>

                <div class="cm-totalbar">
                    @if ($hasLines)<button type="button" class="cm-clear" wire:click="clearBill" wire:confirm="Remove all items from this bill?">Clear</button>@else<span></span>@endif
                    <div style="display:flex;align-items:center;gap:12px">
                        <div class="cm-sumparts">
                            {{ array_sum(array_column($lines, 'qty')) }} items ₹{{ number_format($subtotal, 0) }}
                            @if ($discount > 0)<br><span class="ok">Offer −₹{{ number_format($discount, 0) }}</span>@endif
                            @if (($gst['gst_amount'] ?? 0) > 0)<br>GST {{ rtrim(rtrim(number_format($gst['gst_rate'], 2), '0'), '.') }}%{{ $gst['gst_mode'] === 'inclusive' ? ' incl.' : '' }} {{ $gst['gst_mode'] === 'inclusive' ? '' : '+' }}₹{{ number_format($gst['gst_amount'], 2) }}@endif
                            @if ($deliveryFeeAmount > 0)<br>🛵 +₹{{ $fmt($deliveryFeeAmount) }}@endif
                        </div>
                        <div class="cm-total"><small>Total</small>₹{{ $fmt($total) }}</div>
                    </div>
                </div>

                <div class="cm-pays" role="group" aria-label="Payment">
                    <button type="button" class="cm-pay later {{ $payment === 'later' ? 'on' : '' }}" aria-pressed="{{ $payment === 'later' ? 'true' : 'false' }}" wire:click="$set('payment', 'later')" title="Customer pays later — settle the bill from Orders / Hisab"><span class="ck">✓</span>{{ $orderType === 'delivery' ? 'COD' : 'Not paid' }}</button>
                    <button type="button" class="cm-pay {{ $payment === 'cash' ? 'on' : '' }}" aria-pressed="{{ $payment === 'cash' ? 'true' : 'false' }}" wire:click="$set('payment', 'cash')" title="Bill is settled as CASH"><span class="ck">✓</span>Cash</button>
                    <button type="button" class="cm-pay {{ $payment === 'card' ? 'on' : '' }}" aria-pressed="{{ $payment === 'card' ? 'true' : 'false' }}" wire:click="$set('payment', 'card')" title="Bill is settled as CARD"><span class="ck">✓</span>Card</button>
                    <button type="button" class="cm-pay {{ $payment === 'upi' ? 'on' : '' }}" aria-pressed="{{ $payment === 'upi' ? 'true' : 'false' }}" wire:click="$set('payment', 'upi')" title="Bill is settled as UPI"><span class="ck">✓</span>UPI</button>
                </div>
                @if ($payment === 'later')
                    <div class="cm-payhint">{{ $orderType === 'delivery' ? 'COD — settle from Orders / Hisab when the rider brings the money.' : 'Bill stays “Unsettled” — settle it from Orders when the customer pays.' }}</div>
                @endif

                <div class="cm-acts">
                    <button type="button" class="cm-act save" wire:click="placeOrder('none')" wire:loading.attr="disabled" wire:target="placeOrder" @disabled(! $hasLines) title="Save the order without printing">Save</button>
                    <button type="button" class="cm-act saveprint {{ $mainAct === 'bill' ? 'main' : '' }}" wire:click="placeOrder('bill')" wire:loading.attr="disabled" wire:target="placeOrder" @disabled(! $hasLines) title="Save and print the customer bill">Save &amp; Print</button>
                    <button type="button" class="cm-act kot {{ $mainAct === 'kot' ? 'main' : '' }}" wire:click="placeOrder('kot')" wire:loading.attr="disabled" wire:target="placeOrder" @disabled(! $hasLines) title="Save and print the kitchen ticket (KOT) only">KOT</button>
                    <button type="button" class="cm-act kotprint {{ $mainAct === 'both' ? 'main' : '' }}" wire:click="placeOrder('both')" wire:loading.attr="disabled" wire:target="placeOrder" @disabled(! $hasLines) title="Save and print KOT + bill">KOT &amp; Print</button>
                    <button type="button" class="cm-act hold" wire:click="hold" @disabled(! $hasLines) title="Keep this bill open (in a tab above) and start a new one">Hold</button>
                </div>
                @if ($lastOrder)
                    <div class="cm-done">✅ Order #{{ substr($lastOrder->order_number, -4) }} saved ·
                        <a href="{{ route('admin.order.print', ['order' => $lastOrder->id, 'type' => 'kot']) }}" target="_blank" rel="noopener" style="font-weight: 800; color: #11622F">KOT</a> ·
                        <a href="{{ route('admin.order.print', ['order' => $lastOrder->id, 'type' => 'bill']) }}" target="_blank" rel="noopener" style="font-weight: 800; color: #11622F">Bill</a>
                    </div>
                @endif
            </aside>
        </div>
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
