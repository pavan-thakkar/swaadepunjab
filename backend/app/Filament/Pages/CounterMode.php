<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Services\OrderPricing;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Session;

/** Fast counter billing: tap dishes, choose Dine In / Take Away, take cash or UPI, print bill + kitchen ticket. */
class CounterMode extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calculator';
    protected static ?string $navigationLabel = 'Counter mode';
    protected static ?string $navigationGroup = 'Live';
    protected static ?int $navigationSort = 2;
    protected static ?string $title = 'Counter';
    protected static string $view = 'filament.pages.counter-mode';

    public string $search = '';
    public string $category = 'all';

    // ---- The bill being edited right now (saved into $bills when switching) ----
    /** @var array<int|string,int> line key => qty ("12" for a plain dish, "12|<choices>" for a dish with options) */
    #[Session]
    public array $bill = [];
    #[Session]
    public string $orderType = 'dine_in';
    #[Session]
    public string $table = '';
    #[Session]
    public string $phone = '';
    #[Session]
    public string $customerName = '';
    #[Session]
    public string $note = '';
    #[Session]
    public string $payment = 'cash';
    /** Customer details (table, name, phone, note) open or folded away — remembered for this login. */
    #[Session]
    public bool $showDetails = false;
    #[Session]
    public string $address = '';
    #[Session]
    public string $deliveryFee = '';

    // ---- All open bills (kept in this login's session, survive refresh) ----
    /** @var array<string,array> id => [label, bill, orderType, table, phone, customerName, note, payment, opened] */
    #[Session]
    public array $bills = [];
    #[Session]
    public string $active = '';

    public ?int $lastOrderId = null;

    // ---- Options picker (dish with choices like bread / sabji) ----
    public ?int $picking = null;
    /** @var array<int,array<int>> group index => picked choice indexes */
    public array $pick = [];

    public function mount(): void
    {
        if ($this->active === '' || ! isset($this->bills[$this->active])) {
            $this->bills = [];
            $this->active = $this->makeBill();
        }
    }

    private function emptyBill(): array
    {
        return ['bill' => [], 'orderType' => 'dine_in', 'table' => '', 'phone' => '', 'customerName' => '', 'note' => '', 'payment' => 'cash', 'address' => '', 'deliveryFee' => '', 'opened' => now()->format('h:i A')];
    }

    private function makeBill(): string
    {
        $id = substr(md5(uniqid('', true)), 0, 8);
        $this->bills[$id] = $this->emptyBill();
        $this->loadBill($id);
        return $id;
    }

    /** Copy the bill being edited back into the list of open bills. */
    private function storeActive(): void
    {
        if ($this->active === '' || ! isset($this->bills[$this->active])) {
            return;
        }
        $this->bills[$this->active] = array_merge($this->bills[$this->active], [
            'bill' => $this->bill, 'orderType' => $this->orderType, 'table' => $this->table, 'phone' => $this->phone,
            'customerName' => $this->customerName, 'note' => $this->note, 'payment' => $this->payment,
            'address' => $this->address, 'deliveryFee' => $this->deliveryFee,
        ]);
    }

    private function loadBill(string $id): void
    {
        $b = $this->bills[$id] ?? $this->emptyBill();
        $this->active = $id;
        $this->bill = $b['bill'];
        $this->orderType = $b['orderType'];
        $this->table = $b['table'];
        $this->phone = $b['phone'];
        $this->customerName = $b['customerName'];
        $this->note = $b['note'];
        $this->payment = $b['payment'];
        $this->address = $b['address'] ?? '';
        $this->deliveryFee = (string) ($b['deliveryFee'] ?? '');
    }

    public function newBill(): void
    {
        $this->storeActive();
        if (count($this->bills) >= 20) {
            Notification::make()->title('Up to 20 open bills at a time')->warning()->send();
            return;
        }
        $this->makeBill();
        $this->lastOrderId = null;
    }

    /** Hold: keep this bill open in its tab (e.g. table still eating) and start a new one. */
    public function hold(): void
    {
        if (! $this->bill) return;
        $label = $this->billLabel(['orderType' => $this->orderType, 'table' => $this->table, 'customerName' => $this->customerName, 'phone' => $this->phone], count($this->bills));
        $this->newBill();
        Notification::make()->title('⏸ Bill held')->body("{$label} is kept in the tabs above — tap it to continue.")->success()->send();
    }

    public function switchBill(string $id): void
    {
        if (! isset($this->bills[$id]) || $id === $this->active) {
            return;
        }
        $this->storeActive();
        $this->loadBill($id);
        $this->lastOrderId = null;
    }

    public function closeBill(string $id): void
    {
        if (! isset($this->bills[$id])) {
            return;
        }
        $this->storeActive();
        unset($this->bills[$id]);
        if (! $this->bills) {
            $this->makeBill();
        } elseif ($id === $this->active) {
            $this->loadBill(array_key_last($this->bills));
        }
    }

    // Keep the open-bill list in step with every edit of the active bill
    public function updatedOrderType(): void
    {
        // Delivery: the rider usually collects the money → default to "Pay later"; fill the usual delivery fee
        if ($this->orderType === 'delivery') {
            if ($this->payment === 'cash') $this->payment = 'later';
            if ($this->deliveryFee === '') {
                $fee = (float) (\App\Models\ReceiptSetting::query()->value('delivery_fallback_fee') ?? 0);
                $this->deliveryFee = $fee > 0 ? rtrim(rtrim(number_format($fee, 2, '.', ''), '0'), '.') : '';
            }
        }
        $this->storeActive();
    }
    public function updatedAddress(): void { $this->storeActive(); }
    public function updatedDeliveryFee(): void { $this->storeActive(); }
    public function updatedTable(): void { $this->storeActive(); }
    public function updatedPhone(): void { $this->storeActive(); }
    public function updatedCustomerName(): void { $this->storeActive(); }
    public function updatedNote(): void { $this->storeActive(); }
    public function updatedPayment(): void { $this->storeActive(); }

    /** Short name shown on a bill tab. */
    protected function billLabel(array $b, int $n): string
    {
        $name = trim($b['customerName'] ?? '');
        if (($b['orderType'] ?? '') === 'dine_in' && trim($b['table'] ?? '') !== '') {
            return 'Table ' . trim($b['table']) . ($name !== '' ? ' · ' . mb_strimwidth($name, 0, 10, '…') : '');
        }
        if ($name !== '' && in_array($b['orderType'] ?? '', ['dine_in', 'takeaway'], true)) {
            return mb_strimwidth($name, 0, 14, '…');
        }
        if (($b['orderType'] ?? '') === 'delivery') {
            $who = trim($b['customerName'] ?? '') ?: trim($b['phone'] ?? '');
            return '🛵 ' . ($who !== '' ? mb_strimwidth($who, 0, 14, '…') : 'Delivery ' . $n);
        }
        return (($b['orderType'] ?? '') === 'takeaway' ? 'Take Away ' : 'Bill ') . $n;
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasRole(['owner', 'manager', 'staff']);
    }

    public function getMaxContentWidth(): ?string
    {
        return 'full';
    }

    public function add(int $id): void
    {
        $dish = MenuItem::find($id);
        if (! $dish || ! $dish->is_available) {
            Notification::make()->title('This dish is sold out')->warning()->send();
            return;
        }
        if ($dish->hasOptions()) {
            // Ask which bread / sabji first; required single-choice groups start on their first available choice
            $this->picking = $dish->id;
            $this->pick = [];
            foreach ($dish->groups() as $gi => $g) {
                if ($g['type'] === 'single' && $g['required']) {
                    foreach ($g['choices'] as $ci => $c) {
                        if ($c['available']) { $this->pick[$gi] = [$ci]; break; }
                    }
                }
            }
            return;
        }
        $this->bumpLine((string) $id, 1);
    }

    /** "+" on a bill line: same dish, same choices. */
    public function plus(string $key): void
    {
        if (! isset($this->bill[$key])) return;
        $this->bumpLine($key, 1);
    }

    public function minus(string $key): void
    {
        if (! isset($this->bill[$key])) return;
        $this->bill[$key]--;
        if ($this->bill[$key] <= 0) unset($this->bill[$key]);
        $this->storeActive();
    }

    /** "−" on a dish tile: take one off that dish (its most recently added line if it has options). */
    public function minusDish(int $id): void
    {
        $keys = array_keys($this->bill);
        for ($i = count($keys) - 1; $i >= 0; $i--) {
            if (self::parseKey($keys[$i])[0] === $id) {
                $this->minus((string) $keys[$i]);
                return;
            }
        }
    }

    private function bumpLine(string $key, int $by): void
    {
        $this->bill[$key] = min(50, ($this->bill[$key] ?? 0) + $by);
        $this->lastOrderId = null;
        $this->storeActive();
    }

    public function togglePick(int $g, int $c): void
    {
        $dish = $this->picking ? MenuItem::find($this->picking) : null;
        $group = $dish?->groups()[$g] ?? null;
        if (! $group || ! isset($group['choices'][$c]) || ! $group['choices'][$c]['available']) return;
        $cur = $this->pick[$g] ?? [];
        if ($group['type'] === 'single') {
            $this->pick[$g] = (in_array($c, $cur, true) && ! $group['required']) ? [] : [$c];
            return;
        }
        if (in_array($c, $cur, true)) {
            $this->pick[$g] = array_values(array_diff($cur, [$c]));
        } elseif ($group['max'] === null || count($cur) < $group['max']) {
            $this->pick[$g] = array_merge($cur, [$c]);
        }
    }

    public function cancelPick(): void
    {
        $this->picking = null;
        $this->pick = [];
    }

    public function confirmPick(): void
    {
        $dish = $this->picking ? MenuItem::find($this->picking) : null;
        if (! $dish) { $this->cancelPick(); return; }
        $selected = [];
        foreach ($dish->groups() as $gi => $g) {
            foreach ($this->pick[$gi] ?? [] as $ci) {
                if (isset($g['choices'][$ci])) $selected[] = ['group' => $g['name'], 'choice' => $g['choices'][$ci]['name']];
            }
        }
        try {
            $dish->resolveOptions($selected);
        } catch (\InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->warning()->send();
            return;
        }
        $key = $dish->id . '|' . base64_encode(json_encode($selected));
        $this->bumpLine($key, 1);
        $this->cancelPick();
    }

    /** [menu_item_id, chosen options] from a bill line key. */
    private static function parseKey(string|int $key): array
    {
        $parts = explode('|', (string) $key, 2);
        $opts = isset($parts[1]) ? json_decode(base64_decode($parts[1]), true) : [];
        return [(int) $parts[0], is_array($opts) ? $opts : []];
    }

    public function clearBill(): void
    {
        $this->reset(['bill', 'table', 'phone', 'customerName', 'note', 'search', 'address', 'deliveryFee']);
        $this->payment = 'cash';
        $this->storeActive();
    }

    public function acceptOnline(int $orderId): void
    {
        $o = Order::find($orderId);
        if ($o && $o->status === 'pending') {
            $prep = 20;
            $o->update(['status' => 'accepted', 'prep_time_minutes' => $prep, 'estimated_delivery_at' => now()->addMinutes($prep + (($o->order_type ?? 'delivery') === 'delivery' ? 15 : 0))]);
            Notification::make()->title("Accepted {$o->order_number}")->success()->send();
        }
    }

    /** Lines + totals for the current bill, priced from the database. */
    protected function priced(): array
    {
        $lines = [];
        $subtotal = 0.0;
        if ($this->bill) {
            $ids = array_map(fn ($k) => self::parseKey($k)[0], array_keys($this->bill));
            $dishes = MenuItem::whereIn('id', $ids)->get()->keyBy('id');
            foreach ($this->bill as $key => $qty) {
                [$id, $selected] = self::parseKey($key);
                $d = $dishes[$id] ?? null;
                if (! $d) continue;
                try {
                    $r = $d->resolveOptions($selected, true);
                } catch (\InvalidArgumentException) {
                    continue; // options changed since it was added: drop the line
                }
                $unit = round((float) $d->price + $r['extra'], 2);
                $line = $unit * $qty;
                $subtotal += $line;
                $lines[] = [
                    'key' => (string) $key, 'id' => $d->id,
                    'name' => $r['label'] !== '' ? "{$d->name} ({$r['label']})" : $d->name,
                    'options' => $r['options'] ?: null,
                    'price' => $unit, 'qty' => $qty, 'total' => $line,
                ];
            }
        }
        $pricing = $subtotal > 0 ? OrderPricing::calculate($subtotal, null, $this->phone ?: null) : null;
        $discount = $pricing ? (float) $pricing['offer_discount'] : 0.0;
        $gst = \App\Services\Gst::calculate(max(0, $subtotal - $discount));
        $fee = $this->orderType === 'delivery' && $subtotal > 0 ? round(max(0, (float) $this->deliveryFee), 2) : 0.0;
        return [
            'deliveryFeeAmount' => $fee,
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'freeLine' => $pricing['free_line'] ?? null,
            'offer' => $pricing['offer'] ?? null,
            'total' => round(max(0, $subtotal - $discount) + $gst['add'] + $fee, 2),
            'gst' => $gst,
            'pricing' => $pricing,
        ];
    }

    /**
     * Save the bill as an order. $print: 'none' (Save), 'bill' (Save & Print), 'kot' (KOT), 'both' (KOT & Print).
     */
    public function placeOrder(string $print = 'both'): void
    {
        if (! in_array($print, ['none', 'bill', 'kot', 'both'], true)) $print = 'both';
        $p = $this->priced();
        if (! $p['lines']) {
            Notification::make()->title('Add at least one dish')->warning()->send();
            return;
        }
        $digits = preg_replace('/\D/', '', $this->phone);
        if ($this->orderType === 'delivery') {
            if (strlen($digits) < 10) {
                Notification::make()->title('Customer phone is needed for delivery')->body('The rider has to call the customer.')->warning()->send();
                return;
            }
            if (mb_strlen(trim($this->address)) < 8) {
                Notification::make()->title('Type the full delivery address')->warning()->send();
                return;
            }
        }
        if ($this->phone !== '' && strlen($digits) < 10) {
            Notification::make()->title('Phone number looks incomplete')->warning()->send();
            return;
        }

        $items = array_map(fn ($l) => [
            'menu_item_id' => $l['id'], 'name' => $l['name'], 'options' => $l['options'], 'price' => $l['price'], 'quantity' => $l['qty'], 'subtotal' => $l['total'],
        ], $p['lines']);
        if ($p['freeLine']) {
            $items[] = $p['freeLine'];
        }

        $prep = $this->orderType === 'delivery' ? 30 : 15;
        $order = Order::createNumbered([
            'customer_name'         => trim($this->customerName) ?: match ($this->orderType) { 'dine_in' => 'Dine-in guest', 'delivery' => 'Delivery customer', default => 'Walk-in customer' },
            'customer_phone'        => $digits ? substr($digits, -10) : 'Counter',
            'order_type'            => $this->orderType,
            'table_number'          => $this->orderType === 'dine_in' ? (trim($this->table) ?: null) : null,
            'pickup_time'           => null,
            'delivery_address'      => match ($this->orderType) {
                'dine_in'  => 'Dine In' . ($this->table ? ' · Table ' . trim($this->table) : ''),
                'delivery' => trim($this->address),
                default    => 'Take Away (counter)',
            },
            'city'                  => $this->orderType === 'delivery' ? '' : 'Counter',
            'subtotal'              => $p['subtotal'],
            'delivery_fee'          => $p['deliveryFeeAmount'],
            'discount'              => $p['discount'],
            'offer_id'              => $p['offer']?->id,
            'offer_title'           => $p['offer']?->title,
            'total'                 => $p['total'],
            'gst_amount'            => $p['gst']['gst_amount'],
            'gst_rate'              => $p['gst']['gst_rate'],
            'gst_mode'              => $p['gst']['gst_mode'],
            'status'                => 'accepted',
            'payment_method'        => match ($this->payment) { 'upi' => 'upi_counter', 'card' => 'card', default => 'cash_on_delivery' },
            'special_instructions'  => trim($this->note) ?: null,
            'prep_time_minutes'     => $prep,
            'estimated_delivery_at' => now()->addMinutes($prep),
        ]);
        $order->items()->createMany($items);
        // Paid at the counter → the bill is settled right away (Pay later stays Unsettled for the cashier)
        if (in_array($this->payment, ['cash', 'upi', 'card'], true)) {
            $order->settle($this->payment, [], 'Counter Mode');
        }

        $this->lastOrderId = $order->id;
        // This bill is done: close its tab and move to another open bill (or a fresh one)
        $done = $this->active;
        unset($this->bills[$done]);
        $this->search = '';
        if ($this->bills) {
            $this->loadBill(array_key_last($this->bills));
        } else {
            $this->makeBill();
        }
        Notification::make()->title("Order {$order->order_number} saved")
            ->body(['none' => 'Not printed — use Print again if needed.', 'bill' => 'Printing the bill…', 'kot' => 'Printing the KOT for the kitchen…', 'both' => 'Printing KOT + bill…'][$print])
            ->success()->send();
        if ($print !== 'none') {
            $this->dispatch('sp-print', url: route('admin.order.print', ['order' => $order->id, 'type' => $print]));
        }
    }

    protected function getViewData(): array
    {
        // Category chips A → Z (ignoring capitals / extra spaces), so staff find them fast. All + Bestsellers stay first.
        $cats = Category::get(['name', 'slug'])
            ->sortBy(fn ($c) => mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $c->name))), SORT_NATURAL)
            ->values();
        $q = trim($this->search);
        $menu = MenuItem::query()
            ->when($this->category === 'bestsellers', fn ($x) => $x->where('is_featured', true))
            ->when(! in_array($this->category, ['all', 'bestsellers'], true), fn ($x) => $x->where('category', $this->category))
            ->when($q !== '', function ($x) use ($q) {
                $x->where(function ($w) use ($q) {
                    $w->where('name', 'like', '%' . $q . '%');
                    // initials search: "pt" → Paneer Tikka
                    if (mb_strlen($q) <= 4 && ! str_contains($q, ' ')) {
                        $w->orWhere(function ($ww) use ($q) {
                            $chars = preg_split('//u', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY);
                            $pattern = implode('% ', $chars);
                            $ww->whereRaw('LOWER(name) LIKE ?', [$chars[0] . '%' . ltrim(substr($pattern, 1), '%') . '%']);
                        });
                    }
                });
            })
            ->orderByDesc('is_available')->orderByDesc('is_featured')->orderBy('name')
            ->get(['id', 'name', 'price', 'quantity_label', 'option_groups', 'customisation_ids', 'is_available', 'is_featured', 'category', 'time_limited', 'available_from', 'available_until', 'outside_hours']); // all dishes, no limit

        $pending = Order::where('status', 'pending')->orderBy('created_at')->limit(6)->get(['id', 'order_number', 'order_type', 'total']);

        $tabs = [];
        $n = 0;
        foreach ($this->bills as $id => $b) {
            $n++;
            $items = $id === $this->active ? $this->bill : ($b['bill'] ?? []);
            $tabs[] = [
                'id' => $id,
                'label' => $this->billLabel($id === $this->active ? array_merge($b, ['orderType' => $this->orderType, 'table' => $this->table, 'customerName' => $this->customerName, 'phone' => $this->phone]) : $b, $n),
                'count' => array_sum($items),
                'opened' => $b['opened'] ?? '',
                'active' => $id === $this->active,
            ];
        }

        // Dish counts across all option lines, for the "in bill" badge on dish buttons
        $qtyByDish = [];
        foreach ($this->bill as $key => $qty) {
            $id = self::parseKey($key)[0];
            $qtyByDish[$id] = ($qtyByDish[$id] ?? 0) + $qty;
        }
        $picker = $this->picking ? MenuItem::find($this->picking) : null;

        return array_merge($this->priced(), [
            'qtyByDish' => $qtyByDish,
            'picker' => $picker,
            'pickerGroups' => $picker ? $picker->groups() : [],
            'tabs' => $tabs,
            'cats' => $cats,
            'menu' => $menu,
            'pending' => $pending,
            'lastOrder' => $this->lastOrderId ? Order::find($this->lastOrderId) : null,
        ]);
    }
}
