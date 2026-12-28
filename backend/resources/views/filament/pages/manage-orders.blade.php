@php
    $m = fn ($v) => '₹' . number_format((float) $v, fmod((float) $v, 1) ? 2 : 0);
    $tz = config('app.timezone');
    $last4 = fn ($o) => strlen($o->order_number) > 4 ? substr($o->order_number, -4) : $o->order_number;
    $head = fn ($o) => strlen($o->order_number) > 4 ? substr($o->order_number, 0, -4) : '';
    $typeTag = fn ($o) => match ($o->type()) {
        'takeaway' => ['TAKE AWAY', '#B45309'],
        'dine_in'  => ['DINE IN' . ($o->table_number ? ' · T' . $o->table_number : ''), '#047857'],
        default    => ['DELIVERY', '#1D4ED8'],
    };
    $statusTag = fn ($o) => match ($o->status) {
        'pending' => ['NEW', '#E23744'], 'accepted' => ['PREPARING', '#F59E0B'], 'preparing' => ['READY', '#0E9F6E'],
        'out_for_delivery' => ['PICKED UP', '#2563EB'],
        'delivered' => [match ($o->type()) { 'takeaway' => 'HANDED OVER', 'dine_in' => 'COMPLETED', default => 'DELIVERED' }, '#0E9F6E'],
        'cancelled' => ['CANCELLED', '#6B7280'], default => [strtoupper($o->status), '#6B7280'],
    };
    $initials = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $mmss = fn ($secs) => sprintf('%02d:%02d', intdiv(max(0, (int) $secs), 60), max(0, (int) $secs) % 60);
    // Footer line on each card (Swiggy "Handover on time / delayed")
    $footer = function ($o) use ($mmss) {
        $now = now()->timestamp;
        switch ($o->status) {
            case 'pending':
                $s = $now - $o->created_at->timestamp;
                return [$s > 180 ? 'bad' : 'good', $s > 180 ? 'Waiting to accept' : 'New — accept now', $mmss($s) . ' MINS', null];
            case 'accepted':
                $due = $o->readyDueAt()?->timestamp ?? $now;
                return [$due - $now <= 180 ? 'bad' : 'good', $due - $now < 0 ? 'Food is late' : 'Food due in', $mmss(abs($due - $now)) . ' MINS', $due];
            case 'preparing':
                $s = $now - ($o->ready_at ?: $o->updated_at)->timestamp;
                $late = $o->type() !== 'dine_in' && $s > 600;
                return [$late ? 'bad' : 'good', $late ? 'Handover delayed' : ($o->type() === 'dine_in' ? 'Served' : 'Waiting for handover'), $mmss($s) . ' MINS', null];
            case 'out_for_delivery':
            case 'delivered':
                if ($o->accepted_at && $o->ready_at) {
                    $took = $o->ready_at->timestamp - $o->accepted_at->timestamp;
                    $ok = $took <= ((int) ($o->prep_time_minutes ?: 20)) * 60;
                    return [$ok ? 'good' : 'bad', $ok ? 'Handover on time' : 'Handover delayed', $mmss($took) . ' MINS', null];
                }
                return ['good', $o->status === 'delivered' ? 'Completed' : 'On the way', '', null];
        }
        return null;
    };
    // Money at a glance: paid / settled / to collect
    $payTag = function ($o) use ($m) {
        if ($o->status === 'cancelled') return null;
        if ($o->isPaidViaRazorpay()) return ['✅ Paid online', 'ok'];
        if ($o->settle_mode) return ['✅ ' . strip_tags($o->settleLabel()), 'ok'];
        if ($o->type() === 'delivery') return ['💵 COD — collect ' . $m($o->amountToCollect() ?: $o->total), 'due'];
        return ['⚠️ Not paid yet', 'warn'];
    };
@endphp
<x-filament-panels::page>
    <style>
        .fi-header { display:none; } /* the dark bar below is the page header */
        .fi-page > section { padding-top:10px !important; padding-bottom:10px !important; row-gap:0 !important; }
        /* Big screens: hide the empty white top bar (account menu stays in the sidebar) and fill the window */
        @media (min-width: 1024px) {
            .fi-topbar { display:none !important; }
            .fi-main { padding-left:12px !important; padding-right:12px !important; }
        }
        @media (min-width: 901px) {
            .sw { display:flex; flex-direction:column; height:calc(100vh - 4rem - 20px); min-height:520px; }
            .sw > .sw-main { flex:1 1 auto; min-height:0; }
        }
        @media (min-width: 1024px) { .sw { height:calc(100vh - 20px); } }

        .sw { --or:#FC8019; --or2:#F15700; font-size:14px; color:#282C3F; }
        /* one dark bar: title · online switch · tabs · shortcuts */
        .sw-top { display:flex; align-items:center; gap:14px; background:#282C3F; color:#fff; border-radius:14px 14px 0 0; padding:0 8px 0 16px; min-height:58px; flex-wrap:wrap; }
        .sw-top h2 { margin:0; font-size:15px; font-weight:900; letter-spacing:.03em; white-space:nowrap; }
        .sw-switch { position:relative; width:46px; height:26px; border-radius:13px; border:0; cursor:pointer; background:#9CA3AF; transition:.2s; flex:0 0 auto; }
        .sw-switch.on { background:#22C55E; }
        .sw-switch::after { content:''; position:absolute; top:3px; left:3px; width:20px; height:20px; border-radius:10px; background:#fff; transition:.2s; box-shadow:0 1px 3px rgba(0,0,0,.3); }
        .sw-switch.on::after { left:23px; }
        .sw-state { font-size:11px; font-weight:900; letter-spacing:.05em; padding:4px 8px; border-radius:6px; white-space:nowrap; }
        .sw-state.on { background:rgba(34,197,94,.18); color:#86EFAC; } .sw-state.off { background:rgba(226,55,68,.25); color:#FCA5A5; }
        .sw-tabs { display:flex; flex:1 1 auto; overflow-x:auto; scrollbar-width:none; align-self:stretch; }
        .sw-tab { display:inline-flex; align-items:center; gap:6px; padding:0 16px; border:0; background:none; font:inherit; font-size:14.5px; font-weight:700; color:#C9CAD3; cursor:pointer; border-bottom:3px solid transparent; white-space:nowrap; }
        .sw-tab:hover { color:#fff; }
        .sw-tab.on { color:#fff; border-bottom-color:var(--or); }
        .sw-tab .n { display:inline-flex; align-items:center; justify-content:center; min-width:22px; height:22px; padding:0 6px; border-radius:11px; background:rgba(255,255,255,.14); color:#C9CAD3; font-size:12px; font-weight:800; }
        .sw-tab .n.has { background:var(--or2); color:#fff; }
        .sw-tab .n.alert { background:#E23744; color:#fff; animation:swPulse 1.2s ease-in-out infinite; }
        @keyframes swPulse { 0%,100% { box-shadow:0 0 0 0 rgba(226,55,68,.7); } 50% { box-shadow:0 0 0 7px rgba(226,55,68,0); } }
        .sw-tools { display:flex; align-items:center; gap:6px; margin-left:auto; }
        .sw-tool { color:#C9CAD3; text-decoration:none; font-size:12px; font-weight:800; padding:6px 9px; border-radius:8px; border:1px solid rgba(255,255,255,.16); background:none; cursor:pointer; white-space:nowrap; font-family:inherit; }
        .sw-tool:hover { color:#fff; border-color:rgba(255,255,255,.35); }
        .sw-keys { position:relative; }
        .sw-keys-pop { position:absolute; right:0; top:calc(100% + 8px); z-index:40; background:#fff; color:#282C3F; border-radius:12px; box-shadow:0 14px 34px rgba(0,0,0,.25); padding:12px 14px; width:250px; font-size:13px; line-height:1.9; }
        .sw-keys-pop kbd, .sw-k { display:inline-block; min-width:20px; text-align:center; font:800 11px/18px ui-monospace,Menlo,monospace; background:#F1F1F6; border:1px solid #D4D5D9; border-bottom-width:2px; border-radius:5px; padding:0 4px; color:#3D4152; }
        .sw-btn .sw-k { margin-left:4px; background:rgba(255,255,255,.25); border-color:rgba(255,255,255,.4); color:inherit; }

        .sw-main { display:grid; grid-template-columns:290px minmax(0,1fr); background:#F1F1F6; border-radius:0 0 14px 14px; overflow:hidden; border:1px solid #E9E9EB; border-top:0; }
        .sw-left { background:#fff; border-right:1px solid #E9E9EB; display:flex; flex-direction:column; min-height:0; }
        .sw-search { padding:10px; position:relative; }
        .sw-search input { width:100%; box-sizing:border-box; height:38px; border-radius:8px; border:0; background:#F1F1F6; padding:0 12px 0 32px; font:inherit; font-size:13.5px; }
        .sw-search span { position:absolute; left:21px; top:20px; opacity:.5; font-size:12px; }
        .sw-list { flex:1; overflow-y:auto; padding:0 10px 10px; background:#F1F1F6; overscroll-behavior:contain; }
        /* compact card: 5-6 fit on screen */
        .sw-card { display:block; width:100%; text-align:left; background:#fff; border:1px solid #E9E9EB; border-left:4px solid #D4D5D9; border-radius:10px; padding:9px 10px 9px 11px; margin-top:8px; cursor:pointer; font:inherit; color:inherit; }
        .sw-card.on { border-color:var(--or); border-left-color:var(--or); box-shadow:0 4px 14px rgba(252,128,25,.18); background:#FFFBF7; }
        .sw-c1 { display:flex; align-items:center; gap:8px; }
        .sw-c1 .no { font-size:16px; font-weight:900; }
        .sw-c1 .nm { flex:1; min-width:0; font-size:13px; font-weight:700; color:#3D4152; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sw-c1 .amt { font-size:13.5px; font-weight:900; }
        .sw-c2 { display:flex; align-items:center; gap:6px; margin-top:5px; font-size:12.5px; color:#686B78; }
        .sw-c2 .it { flex:1; min-width:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sw-pilltime { flex:0 0 auto; font-size:11.5px; font-weight:900; padding:3px 8px; border-radius:999px; background:#E7F6EF; color:#13804F; white-space:nowrap; }
        .sw-pilltime.bad { background:#FDECEE; color:#E23744; }
        .sw-c3 { display:flex; align-items:center; gap:6px; margin-top:5px; font-size:11.5px; font-weight:700; color:#686B78; }
        .sw-chip { display:inline-block; font-size:10px; font-weight:900; padding:2px 6px; border-radius:4px; color:#fff; letter-spacing:.04em; white-space:nowrap; }
        .sw-money { display:inline-block; font-size:11px; font-weight:900; padding:2px 7px; border-radius:4px; white-space:nowrap; }
        .sw-money.ok { background:#E7F6EF; color:#13804F; } .sw-money.due { background:#FDECEE; color:#C81E2C; } .sw-money.warn { background:#FEF3C7; color:#92400E; }

        .sw-right { overflow-y:auto; min-height:0; overscroll-behavior:contain; }
        .sw-dhead { background:#fff; padding:10px 18px 8px; border-bottom:1px solid #E9E9EB; position:sticky; top:0; z-index:5; }
        .sw-dh1 { display:flex; flex-wrap:wrap; gap:10px; justify-content:space-between; align-items:center; }
        .sw-dno { font-size:19px; font-weight:900; display:flex; align-items:center; gap:8px; flex-wrap:wrap; } .sw-dno .hd { color:#93959F; font-weight:700; font-size:14px; }
        .sw-dsub { color:#686B78; font-size:13px; margin-top:2px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .sw-dsub .big { font-size:16px; font-weight:900; color:#282C3F; }
        /* thin progress bar instead of the big timeline */
        .sw-prog { display:flex; gap:4px; margin-top:9px; }
        .sw-prog .p { flex:1; min-width:0; }
        .sw-prog .bar { height:5px; border-radius:3px; background:#E9E9EB; }
        .sw-prog .p.done .bar { background:#1BA672; } .sw-prog .p.now .bar { background:var(--or); }
        .sw-prog .lb { font-size:11px; font-weight:700; color:#93959F; margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .sw-prog .p.done .lb { color:#3D4152; } .sw-prog .p.now .lb { color:var(--or2); font-weight:900; }
        .sw-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; min-height:40px; padding:0 14px; border-radius:8px; border:0; font:inherit; font-weight:800; font-size:13.5px; cursor:pointer; text-decoration:none; background:#fff; color:#282C3F; border:1px solid #D4D5D9; white-space:nowrap; }
        .sw-btn.kot { background:var(--or2); color:#fff; border-color:var(--or2); }
        .sw-btn.bill { background:#FFF0E6; color:var(--or2); border-color:#FFE0CC; }
        .sw-btn.go { min-height:50px; font-size:16px; padding:0 22px; color:#fff; }
        .sw-btn.green { background:#1BA672; border-color:#1BA672; color:#fff; }
        .sw-btn.red { color:#E23744; border-color:#F8C9CD; }
        .sw-btn.call { background:#ECFDF5; border-color:#A7F3D0; color:#065F46; flex:1; }
        .sw-btn.wa { background:#F0FDF4; border-color:#BBF7D0; color:#15803D; flex:1; }
        .sw-grid { display:grid; grid-template-columns:minmax(0,1fr) 300px; gap:12px; padding:12px 18px 20px; }
        @media (max-width: 1320px) { .sw-grid { grid-template-columns:minmax(0,1fr) 260px; } .sw-main { grid-template-columns:270px minmax(0,1fr); } }
        @media (max-width: 1100px) { .sw-grid { grid-template-columns:1fr; } }
        .sw-box { background:#fff; border:1px solid #E9E9EB; border-radius:12px; padding:14px 16px; }
        .sw-box h4 { margin:0 0 10px; font-size:14.5px; font-weight:900; }
        .sw-act { border:2px solid #FFE0CC; }
        .sw-actrow { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
        .sw-timer { border-radius:8px; padding:8px 12px; font-weight:900; font-size:14.5px; margin-bottom:10px; }
        .sw-timer.ok { background:#F1F1F6; color:#282C3F; } .sw-timer.late { background:#FDECEE; color:#E23744; }
        .sw-rider { display:flex; align-items:center; gap:8px; flex:1 1 230px; min-width:220px; }
        .sw-rider .ic { font-size:20px; }
        .sw-select { -webkit-appearance:none; -moz-appearance:none; appearance:none; flex:1; min-width:0; min-height:46px; padding:0 36px 0 12px; border-radius:10px; border:1px solid #D4D5D9; font:inherit; font-weight:800; font-size:14px; color:#282C3F; cursor:pointer;
            background-color:#fff; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23686B78' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") !important;
            background-repeat:no-repeat !important; background-position:right 12px center !important; background-size:14px 14px !important; }
        .sw-select:focus { outline:none; border-color:var(--or2); box-shadow:0 0 0 3px rgba(252,128,25,.15); }
        .sw-rider-default { margin-top:8px; font-size:12px; color:#7E808C; line-height:1.5; }
        .sw-rider-default b { color:#282C3F; }
        .sw-rider-default button { border:0; background:none; padding:0; font:inherit; font-weight:800; color:var(--or2); cursor:pointer; }
        .sw-note { background:#FEF08A; border:2px solid #EAB308; color:#713F12; border-radius:10px; padding:10px 12px; font-weight:900; font-size:15px; margin-bottom:6px; }
        .sw-item { display:flex; justify-content:space-between; gap:12px; padding:10px 0; border-bottom:1px solid #F1F1F6; }
        .sw-item:last-child { border-bottom:0; }
        .sw-item .nm { font-size:15.5px; font-weight:700; display:flex; gap:8px; align-items:flex-start; }
        .sw-item .ct { font-size:12.5px; color:#7E808C; margin:2px 0 0 22px; }
        .sw-dotv { width:14px; height:14px; border:1.5px solid #1BA672; border-radius:3px; display:inline-flex; align-items:center; justify-content:center; margin-top:4px; flex:0 0 auto; }
        .sw-dotv::after { content:''; width:6px; height:6px; border-radius:3px; background:#1BA672; }
        .sw-item .q { text-align:right; white-space:nowrap; } .sw-item .q b { font-size:17px; } .sw-item .q small { display:block; color:#7E808C; font-size:12.5px; }
        .sw-row { display:flex; justify-content:space-between; padding:5px 0; font-size:13.5px; color:#3D4152; }
        .sw-row.total { border-top:1px solid #E9E9EB; margin-top:6px; padding-top:10px; font-size:15px; font-weight:900; color:#282C3F; }
        .sw-empty { text-align:center; padding:40px 16px; color:#93959F; font-weight:700; }
        .sw-back { display:none; }
        @media (max-width: 900px) {
            .sw-main { grid-template-columns:1fr; }
            .sw-list { overflow:visible; }
            .sw.has-sel .sw-left { display:none; }
            .sw:not(.has-sel) .sw-right { display:none; }
            .sw-back { display:inline-flex; }
            .sw-dhead { position:static; }
            .sw-tools .hide-sm { display:none; }
        }
        .dark .sw { color:#f3f4f6; } .dark .sw-left, .dark .sw-card, .dark .sw-box, .dark .sw-dhead { background:#1f2937; border-color:#374151; color:#f3f4f6; }
        .dark .sw-main, .dark .sw-list { background:#111827; } .dark .sw-row, .dark .sw-c1 .nm, .dark .sw-dsub .big { color:#e5e7eb; }
        .dark .sw-select { background-color:#1f2937; color:#f3f4f6; border-color:#374151; }
    </style>

    @php $listIds = $list->pluck('id')->join(','); @endphp
    <div class="sw {{ $this->selected ? 'has-sel' : '' }}" id="sw-root" wire:poll.8s
         data-sel="{{ $sel?->id }}" data-ids="{{ $listIds }}" data-status="{{ $sel?->status }}"
         data-kot="{{ $sel ? $printUrl($sel, 'kot') : '' }}" data-bill="{{ $sel ? $printUrl($sel, 'bill') : '' }}"
         x-data="{ now: Math.floor(Date.now() / 1000), keys: false }" x-init="setInterval(() => now = Math.floor(Date.now() / 1000), 1000)">

        {{-- ===== one compact header: title · online · tabs · tools ===== --}}
        <div class="sw-top">
            <h2>ORDERS</h2>
            <button type="button" class="sw-switch {{ $online ? 'on' : '' }}" wire:click="toggleOnline"
                    wire:confirm="{{ $online ? 'Go OFFLINE? Customers will not be able to order home delivery on the website (Take Away / Dine In stay open).' : 'Go ONLINE and accept delivery orders again?' }}"
                    title="{{ $online ? 'Online — accepting delivery orders' : 'Offline — delivery closed' }}" aria-pressed="{{ $online ? 'true' : 'false' }}"></button>
            <span class="sw-state {{ $online ? 'on' : 'off' }}">{{ $online ? '● ONLINE' : '● OFFLINE' }}</span>
            <div class="sw-tabs" role="tablist">
                @foreach (\App\Filament\Pages\ManageOrders::TABS as $k => [$label])
                    @php $n = (int) ($counts[$k] ?? 0); @endphp
                    <button type="button" role="tab" class="sw-tab {{ $tab === $k ? 'on' : '' }}" wire:click="setTab('{{ $k }}')" title="Shortcut: {{ $loop->iteration }}">
                        {{ $label }}<span class="n {{ $n ? ($k === 'new' ? 'alert' : 'has') : '' }}">{{ $n }}</span>
                    </button>
                @endforeach
            </div>
            <div class="sw-tools">
                <a class="sw-tool hide-sm" href="{{ \App\Models\Order::websiteUrl() }}" target="_blank" rel="noopener" title="{{ $outletName }}">Website ↗</a>
                <div class="sw-keys hide-sm">
                    <button type="button" class="sw-tool" x-on:click="keys = !keys" title="Keyboard shortcuts">⌨️ Keys</button>
                    <div class="sw-keys-pop" x-show="keys" x-cloak x-on:click.outside="keys = false">
                        <b>Keyboard shortcuts</b><br>
                        <kbd>A</kbd> Accept (20 min)<br>
                        <kbd>R</kbd> Next step (Food ready, Picked up…)<br>
                        <kbd>K</kbd> Print KOT &nbsp; <kbd>B</kbd> Print bill<br>
                        <kbd>↑</kbd> <kbd>↓</kbd> Previous / next order<br>
                        <kbd>1</kbd>–<kbd>5</kbd> Switch tab &nbsp; <kbd>/</kbd> Search
                    </div>
                </div>
            </div>
        </div>

        <div class="sw-main">
            {{-- ===== left: compact cards ===== --}}
            <div class="sw-left">
                <div class="sw-search">
                    <span>🔍</span>
                    <input type="search" id="sw-search" placeholder="Search order no, name, phone" wire:model.live.debounce.300ms="search">
                </div>
                <div class="sw-list">
                    @forelse ($list as $o)
                        @php [$sl, $sc] = $statusTag($o); [$tl, $tc] = $typeTag($o); $f = $footer($o); $pt = $payTag($o);
                             $names = $o->items->map(fn ($i) => $i->quantity . '× ' . \App\Filament\Resources\OrderResource::splitItemName((string) $i->name)[0])->implode(', '); @endphp
                        <button type="button" class="sw-card {{ $sel && $sel->id === $o->id ? 'on' : '' }}" style="border-left-color:{{ $sel && $sel->id === $o->id ? '' : $sc }}" wire:click="select({{ $o->id }})" wire:key="c{{ $o->id }}">
                            <div class="sw-c1">
                                <span class="no">#{{ $last4($o) }}</span>
                                <span class="nm">{{ \Illuminate\Support\Str::of((string) $o->customer_name)->before(' ') ?: 'Counter' }}</span>
                                <span class="amt">{{ $m($o->total) }}</span>
                            </div>
                            <div class="sw-c2">
                                <span class="sw-chip" style="background:{{ $tc }}">{{ $tl }}</span>
                                <span class="it">{{ $names }}</span>
                                @if ($f && $f[2] !== '')
                                    @if ($f[3])
                                        <span class="sw-pilltime" x-data="{ due: {{ $f[3] }} }" x-bind:class="(due - now) <= 180 ? 'bad' : ''"
                                              x-text="((due - now) < 0 ? '+' : '') + Math.floor(Math.abs(due - now) / 60) + ' min'">{{ $f[2] }}</span>
                                    @else
                                        <span class="sw-pilltime {{ $f[0] === 'bad' ? 'bad' : '' }}" title="{{ $f[1] }}">{{ (int) explode(':', $f[2])[0] }} min</span>
                                    @endif
                                @endif
                            </div>
                            @if (($o->type() === 'delivery' && $o->rider_name) || $pt || $o->status === 'cancelled')
                                <div class="sw-c3">
                                    @if ($o->status === 'cancelled')
                                        <span>❌ {{ \Illuminate\Support\Str::limit($o->cancelledByLabel() ?: 'Cancelled', 40) }}</span>
                                    @else
                                        @if ($pt)<span class="sw-money {{ $pt[1] }}">{{ $pt[0] }}</span>@endif
                                        @if ($o->type() === 'delivery' && $o->rider_name)<span>🛵 {{ \Illuminate\Support\Str::of($o->rider_name)->before(' ') }}</span>@endif
                                    @endif
                                </div>
                            @endif
                        </button>
                    @empty
                        <div class="sw-empty">{{ $search !== '' ? 'No order matches “' . $search . '”' : match ($tab) { 'new' => '🎉 No new orders right now', 'past' => 'No finished orders today', default => 'Nothing here' } }}</div>
                    @endforelse
                </div>
            </div>

            {{-- ===== right: selected order ===== --}}
            <div class="sw-right">
                @if ($sel)
                    @php
                        [$sl, $sc] = $statusTag($sel); [$tl, $tc] = $typeTag($sel); $t = $sel->timer(); $step = $sel->nextStep(); $type = $sel->type(); $pt = $payTag($sel);
                        $at = fn ($d) => $d ? $d->timezone($tz)->format('h:i A') : null;
                        $steps = array_values(array_filter([
                            ['Placed', $at($sel->created_at), true],
                            ['Confirmed', $at($sel->accepted_at), in_array($sel->status, ['accepted', 'preparing', 'out_for_delivery', 'delivered'], true)],
                            [match ($type) { 'takeaway' => 'Ready', 'dine_in' => 'Served', default => 'Food ready' }, $at($sel->ready_at), in_array($sel->status, ['preparing', 'out_for_delivery', 'delivered'], true)],
                            $type === 'delivery' ? ['Picked up', $at($sel->picked_up_at), in_array($sel->status, ['out_for_delivery', 'delivered'], true)] : null,
                            [match ($type) { 'takeaway' => 'Handed over', 'dine_in' => 'Completed', default => 'Delivered' }, $at($sel->delivered_at), $sel->status === 'delivered'],
                        ]));
                        $nowIdx = collect($steps)->search(fn ($x) => ! $x[2]);
                        $disc = (float) $sel->discount + (float) $sel->coupon_discount + (float) $sel->points_discount;
                        $qty = (int) $sel->items->sum('quantity');
                        $ph = substr(preg_replace('/\D/', '', (string) $sel->customer_phone), -10);
                        $short = fn ($n) => \Illuminate\Support\Str::before((string) $n, ' · ');
                        $showRider = $type === 'delivery' && ! in_array($sel->status, ['cancelled', 'delivered'], true);
                    @endphp
                    <div class="sw-dhead" wire:key="h{{ $sel->id }}">
                        <div class="sw-dh1">
                            <div style="display:flex;align-items:center;gap:10px;min-width:0">
                                <button type="button" class="sw-btn sw-back" wire:click="back">‹</button>
                                <div style="min-width:0">
                                    <div class="sw-dno"><span><span class="hd">#{{ $head($sel) }}</span>{{ $last4($sel) }}</span>
                                        <span class="sw-chip" style="background:{{ $sc }}">{{ $sl }}</span>
                                        <span class="sw-chip" style="background:{{ $tc }}">{{ $tl }}</span>
                                    </div>
                                    <div class="sw-dsub">
                                        <span class="big">{{ $m($sel->total) }}</span>
                                        @if ($pt)<span class="sw-money {{ $pt[1] }}" style="font-size:12px;padding:3px 8px">{{ $pt[0] }}</span>@endif
                                        <span>· {{ $qty }} item{{ $qty == 1 ? '' : 's' }} · {{ $sel->created_at->timezone($tz)->format('h:i A') }}</span>
                                    </div>
                                </div>
                            </div>
                            <div style="display:flex;gap:8px">
                                <button type="button" class="sw-btn kot" onclick="window.open('{{ $printUrl($sel, 'kot') }}', '_blank', 'width=420,height=700')">Print KOT <span class="sw-k">K</span></button>
                                <button type="button" class="sw-btn bill" onclick="window.open('{{ $printUrl($sel, 'bill') }}', '_blank', 'width=420,height=700')">Print Bill <span class="sw-k" style="background:#fff;border-color:#FFD0B0">B</span></button>
                            </div>
                        </div>
                        @if ($sel->status !== 'cancelled')
                            <div class="sw-prog">
                                @foreach ($steps as $i => [$label, $time, $done])
                                    <div class="p {{ $done ? 'done' : ($nowIdx === $i ? 'now' : '') }}" title="{{ $label }}{{ $done && $time ? ' · ' . $time : '' }}">
                                        <div class="bar"></div>
                                        <div class="lb">{{ $label }}{{ $done && $time ? ' ' . $time : '' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="sw-grid">
                        <div style="display:flex;flex-direction:column;gap:12px;min-width:0">
                            @if ($sel->status === 'cancelled')
                                <div class="sw-box" style="background:#FDECEE;border-color:#F8C9CD;color:#E23744;font-weight:800">❌ {{ $sel->cancelledByLabel() ?: 'Cancelled' }}</div>
                            @endif

                            {{-- action box: timer · main button · delivery boy · cancel — all in one place --}}
                            @if ($sel->status === 'pending' || $step || $showRider)
                                <div class="sw-box sw-act">
                                    @if ($t)
                                        <div class="sw-timer {{ $t['state'] === 'late' ? 'late' : 'ok' }}"
                                             @if ($t['due']) x-data="{ due: {{ $t['due'] }} }" x-bind:class="(due - now) <= 180 ? 'late' : 'ok'" @endif>
                                            @if ($t['due'])
                                                <span x-text="(due - now) >= 0 ? '⏱ ' + Math.floor((due - now) / 60) + ':' + String((due - now) % 60).padStart(2, '0') + ' left to get it ready' : '🔴 ' + Math.ceil((now - due) / 60) + ' min late'">{{ $t['text'] }}</span>
                                            @else
                                                {{ $t['text'] }}
                                            @endif
                                        </div>
                                    @endif

                                    @if ($sel->status === 'pending')
                                        <div style="font-weight:900;margin-bottom:8px">Accept order — food ready in: <span style="font-weight:600;color:#7E808C;font-size:12.5px">(press <span class="sw-k">A</span> for 20 min)</span></div>
                                        <div class="sw-actrow">
                                            @foreach (\App\Models\Order::PREP_CHOICES as $min)
                                                <button type="button" class="sw-btn green" style="min-width:72px;min-height:48px;{{ $min === 20 ? 'box-shadow:0 0 0 3px #A7F3D0' : '' }}" wire:click="accept({{ $sel->id }}, {{ $min }})">{{ $min }} min</button>
                                            @endforeach
                                            <div x-data="{ rj: false }" style="position:relative">
                                                <button type="button" class="sw-btn red" style="min-height:48px" x-on:click="rj = !rj">Reject ▾</button>
                                                <div x-show="rj" x-cloak x-on:click.outside="rj = false" style="position:absolute;right:0;top:calc(100% + 4px);z-index:30;min-width:260px;background:#fff;border:1px solid #F8C9CD;border-radius:10px;box-shadow:0 12px 30px rgba(0,0,0,.18);padding:6px">
                                                    @foreach (\App\Models\Order::REJECT_REASONS as $rk => $rl)
                                                        <button type="button" wire:click="reject({{ $sel->id }}, '{{ $rk }}')" x-on:click="rj = false" style="display:block;width:100%;text-align:left;padding:10px;border:0;background:none;border-radius:8px;font:inherit;font-weight:700;cursor:pointer;color:#282C3F">{{ $rl }}</button>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($step || $showRider)
                                        <div class="sw-actrow" @if ($sel->status === 'pending') style="margin-top:10px" @endif>
                                            @if ($step)
                                                <button type="button" class="sw-btn go" style="background:{{ match ($step['color']) { 'warning' => '#F59E0B', 'info' => '#2563EB', default => '#1BA672' } }}" wire:click="next({{ $sel->id }})" wire:loading.attr="disabled">{{ $step['label'] }} → <span class="sw-k">R</span></button>
                                            @endif
                                            @if ($showRider)
                                                <div class="sw-rider">
                                                    <span class="ic" aria-hidden="true">🛵</span>
                                                    @if ($riders)
                                                        <select id="rider-{{ $sel->id }}" class="sw-select" aria-label="Delivery boy" wire:change="assignRider({{ $sel->id }}, $event.target.value)" wire:key="rs{{ $sel->id }}-{{ $sel->rider_id }}">
                                                            <option value="" @selected(! $sel->rider_id)>{{ $sel->rider_id ? 'Remove delivery boy' : 'Choose delivery boy…' }}</option>
                                                            @foreach ($riders as $rid => $rname)
                                                                <option value="{{ $rid }}" @selected($sel->rider_id == $rid)>{{ $rid == $defaultRider ? '⭐ ' : '' }}{{ $rname }}</option>
                                                            @endforeach
                                                        </select>
                                                    @else
                                                        <span style="font-size:13px;color:#7E808C">No delivery boys yet — add one in Staff Accounts (role “Rider”).</span>
                                                    @endif
                                                </div>
                                            @endif
                                            @if ($sel->status === 'accepted')
                                                <div x-data="{ rj: false }" style="position:relative">
                                                    <button type="button" class="sw-btn red" style="min-height:46px" x-on:click="rj = !rj">Cancel ▾</button>
                                                    <div x-show="rj" x-cloak x-on:click.outside="rj = false" style="position:absolute;right:0;top:calc(100% + 4px);z-index:30;min-width:260px;background:#fff;border:1px solid #F8C9CD;border-radius:10px;box-shadow:0 12px 30px rgba(0,0,0,.18);padding:6px">
                                                        @foreach (\App\Models\Order::REJECT_REASONS as $rk => $rl)
                                                            <button type="button" wire:click="reject({{ $sel->id }}, '{{ $rk }}')" x-on:click="rj = false" style="display:block;width:100%;text-align:left;padding:10px;border:0;background:none;border-radius:8px;font:inherit;font-weight:700;cursor:pointer;color:#282C3F">{{ $rl }}</button>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                        @if ($showRider && $riders)
                                            <div class="sw-rider-default">
                                                @if ($sel->rider?->phone)📞 <a href="tel:{{ $sel->rider->phone }}" style="color:#3D4152;font-weight:800">{{ $short($sel->rider_name) }} · {{ $sel->rider->phone }}</a> &nbsp;@endif
                                                @if ($defaultRider && isset($riders[$defaultRider]))
                                                    ⭐ Default: <b>{{ $short($riders[$defaultRider]) }}</b>
                                                    @if ($sel->rider_id && $sel->rider_id != $defaultRider)
                                                        · <button type="button" wire:click="setDefaultRider({{ $sel->rider_id }})">make {{ $short($riders[$sel->rider_id] ?? $sel->rider_name) }} default</button>
                                                    @endif
                                                    · <button type="button" wire:click="setDefaultRider(null)">remove default</button>
                                                @elseif ($sel->rider_id)
                                                    <button type="button" wire:click="setDefaultRider({{ $sel->rider_id }})">⭐ Make {{ $short($riders[$sel->rider_id] ?? $sel->rider_name) }} the default</button>
                                                @endif
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            @elseif ($type === 'delivery' && $sel->rider_name && $sel->status === 'delivered')
                                <div class="sw-box" style="font-size:13.5px">🛵 Delivered by <b>{{ $sel->rider_name }}</b>{{ $sel->delivered_at ? ' at ' . $at($sel->delivered_at) : '' }}</div>
                            @endif

                            {{-- items (customer notes on top, bright) --}}
                            <div class="sw-box">
                                @if ($sel->special_instructions)<div class="sw-note">📝 {{ $sel->special_instructions }}</div>@endif
                                @foreach ($sel->items as $it)
                                    @php [$dish, $extra] = \App\Filament\Resources\OrderResource::splitItemName((string) $it->name); $cat = $catNames[$it->menuItem?->category ?? ''] ?? null; @endphp
                                    <div class="sw-item">
                                        <div>
                                            <div class="nm"><span class="sw-dotv"></span><span>{{ $dish }}@if ($it->is_free) <span style="color:#1BA672;font-size:12px;font-weight:900">FREE</span>@endif</span></div>
                                            <div class="ct">{{ collect([$extra ?: null, $cat])->filter()->implode(' · ') }}</div>
                                        </div>
                                        <div class="q"><b>x {{ $it->quantity }}</b><small>{{ $m($it->subtotal) }}</small></div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- side column: customer + bill --}}
                        <div style="display:flex;flex-direction:column;gap:12px">
                            <div class="sw-box">
                                <div style="display:flex;justify-content:space-between;gap:8px;align-items:baseline">
                                    <b style="font-size:15px">{{ $sel->customer_name ?: 'Customer' }}</b>
                                    @if (strlen($ph) === 10)<span style="font-size:12px;color:#7E808C;white-space:nowrap">🛍️ {{ $history }} in 30 days</span>@endif
                                </div>
                                @if (strlen($ph) === 10)
                                    <div style="display:flex;gap:6px;margin-top:10px">
                                        <a class="sw-btn call" href="tel:+91{{ $ph }}">📞 Call</a>
                                        <a class="sw-btn wa" href="https://wa.me/91{{ $ph }}?text={{ rawurlencode('Hi ' . (\Illuminate\Support\Str::before((string) $sel->customer_name, ' ') ?: '') . ', about your Swaad E Punjab order #' . $last4($sel)) }}" target="_blank" rel="noopener">💬 WhatsApp</a>
                                    </div>
                                    <div style="font-size:12.5px;color:#7E808C;margin-top:6px">+91 {{ $ph }}</div>
                                @else
                                    <div style="font-size:13px;color:#7E808C;margin-top:6px">Counter order</div>
                                @endif
                                @if ($type === 'delivery')
                                    <div style="font-size:13px;margin-top:8px;line-height:1.45;color:#3D4152">📍 {{ $sel->delivery_address }}{{ $sel->city && $sel->city !== 'Counter' ? ', ' . $sel->city : '' }}</div>
                                    <a href="{{ $sel->mapsUrl() }}" target="_blank" rel="noopener" style="display:inline-block;margin-top:4px;font-size:13px;font-weight:800;color:#2563EB;text-decoration:none">🗺️ Open map{{ $sel->distance_km ? ' · ' . $sel->distance_km . ' km' : '' }}</a>
                                @elseif ($type === 'dine_in' && $sel->table_number)
                                    <div style="margin-top:8px;font-weight:800">🍽️ Table {{ $sel->table_number }}</div>
                                @endif
                            </div>

                            <div class="sw-box">
                                <h4>Bill</h4>
                                <div class="sw-row"><span>Items ({{ $qty }})</span><span>{{ $m($sel->subtotal) }}</span></div>
                                @if ((float) $sel->delivery_fee > 0)<div class="sw-row"><span>Delivery</span><span>{{ $m($sel->delivery_fee) }}</span></div>@endif
                                @if ((float) $sel->gst_amount > 0)<div class="sw-row"><span>GST {{ rtrim(rtrim(number_format((float) $sel->gst_rate, 2), '0'), '.') }}%{{ $sel->gst_mode === 'inclusive' ? ' (incl.)' : '' }}</span><span>{{ $m($sel->gst_amount) }}</span></div>@endif
                                @if ($disc > 0)<div class="sw-row"><span>Discount <small style="color:#7E808C">{{ $sel->offer_title ?: ($sel->coupon_code ?: 'Offer') }}</small></span><span>-{{ $m($disc) }}</span></div>@endif
                                <div class="sw-row total"><span>Total</span><span>{{ $m($sel->total) }}</span></div>
                                <div style="margin-top:8px;font-size:13px;font-weight:800;color:{{ $sel->isSettled() ? '#1BA672' : '#E23744' }}">{{ $sel->settleLabel() }}</div>
                                @if ($sel->needsSettlement() && $sel->status !== 'pending')
                                    <div style="display:flex;gap:6px;margin-top:8px">
                                        <button type="button" class="sw-btn" style="flex:1;padding:0 6px" wire:click="settle({{ $sel->id }}, 'cash')" wire:confirm="Settle {{ $m($sel->total) }} as CASH?">💵 Cash</button>
                                        <button type="button" class="sw-btn" style="flex:1;padding:0 6px" wire:click="settle({{ $sel->id }}, 'upi')" wire:confirm="Settle {{ $m($sel->total) }} as UPI?">📱 UPI</button>
                                        <button type="button" class="sw-btn" style="flex:1;padding:0 6px" wire:click="settle({{ $sel->id }}, 'card')" wire:confirm="Settle {{ $m($sel->total) }} as CARD?">💳 Card</button>
                                    </div>
                                @endif
                            </div>
                            <a href="{{ $viewUrl($sel) }}" style="text-align:center;font-size:12.5px;font-weight:800;color:#F15700;text-decoration:underline">OPEN FULL ORDER PAGE</a>
                        </div>
                    </div>
                @else
                    <div class="sw-empty" style="padding-top:120px">👈 Select an order to see its details<br><small style="font-weight:600">Tip: use <span class="sw-k">↑</span> <span class="sw-k">↓</span> to move between orders</small></div>
                @endif
            </div>
        </div>
    </div>

    {{-- Keyboard shortcuts for the counter computer --}}
    <script>
    (function () {
        if (window.__swKeys) return; window.__swKeys = true;
        var TABS = @json(array_keys(\App\Filament\Pages\ManageOrders::TABS));
        function root() { return document.getElementById('sw-root'); }
        function wire() { var r = root(); var el = r && r.closest('[wire\\:id]'); return el && window.Livewire ? window.Livewire.find(el.getAttribute('wire:id')) : null; }
        document.addEventListener('keydown', function (e) {
            var r = root(); if (!r) return;
            var t = e.target, tag = (t && t.tagName || '').toLowerCase();
            if (e.ctrlKey || e.metaKey || e.altKey) return;
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || (t && t.isContentEditable)) {
                if (e.key === 'Escape' && t.blur) t.blur();
                return;
            }
            if (document.querySelector('.fi-modal-open, [x-data][x-show].fi-modal')) return;
            var w = wire(); if (!w) return;
            var sel = Number(r.dataset.sel || 0), ids = (r.dataset.ids || '').split(',').filter(Boolean).map(Number), st = r.dataset.status || '';
            var k = e.key;
            if (k === '/') { e.preventDefault(); var s = document.getElementById('sw-search'); if (s) s.focus(); return; }
            if (/^[1-5]$/.test(k) && TABS[Number(k) - 1]) { e.preventDefault(); w.call('setTab', TABS[Number(k) - 1]); return; }
            if (k === 'ArrowDown' || k === 'ArrowUp') {
                if (!ids.length) return;
                e.preventDefault();
                var i = ids.indexOf(sel), n = k === 'ArrowDown' ? (i < 0 ? 0 : Math.min(ids.length - 1, i + 1)) : (i < 0 ? 0 : Math.max(0, i - 1));
                if (ids[n] && ids[n] !== sel) w.call('select', ids[n]);
                return;
            }
            if (!sel) return;
            var key = k.toLowerCase();
            if (key === 'a' && st === 'pending') { e.preventDefault(); w.call('accept', sel, 20); }
            else if (key === 'r' && st !== 'pending') { e.preventDefault(); w.call('next', sel); }
            else if (key === 'k' && r.dataset.kot) { e.preventDefault(); window.open(r.dataset.kot, '_blank', 'width=420,height=700'); }
            else if (key === 'b' && r.dataset.bill) { e.preventDefault(); window.open(r.dataset.bill, '_blank', 'width=420,height=700'); }
        });
    })();
    </script>
</x-filament-panels::page>
