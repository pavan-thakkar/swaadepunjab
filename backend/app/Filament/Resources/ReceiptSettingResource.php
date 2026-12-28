<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReceiptSettingResource\Pages;
use App\Models\ReceiptSetting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ReceiptSettingResource extends Resource
{
    use \App\Filament\Concerns\HasRoleAccess;

    protected static function roleAccess(): array
    {
        return ['view' => ['owner'], 'edit' => ['owner'], 'delete' => ['owner']];
    }

    protected static ?string $model = ReceiptSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Store & Receipt Config';
    protected static ?string $navigationGroup = 'Settings';
    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('🧾 Thermal Receipt Template Config')
                    ->description('Set your outlet name, address, contact, GST numbers, and custom thank you messages.')
                    ->schema([
                        Forms\Components\TextInput::make('outlet_name')
                            ->label('Outlet Name')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('e.g. Swad E Punjab'),
                        Forms\Components\TextInput::make('outlet_phone')
                            ->label('Outlet Phone/Contact')
                            ->required()
                            ->maxLength(50)
                            ->placeholder('e.g. +91 98765 43210'),
                        Forms\Components\TextInput::make('gst_number')
                            ->label('GSTIN (Optional)')
                            ->maxLength(50)
                            ->placeholder('e.g. 07AAAAA1111A1Z1 (leave blank if not applicable)'),
                        Forms\Components\TextInput::make('footer_message')
                            ->label('Footer Slogan / Message')
                            ->maxLength(200)
                            ->placeholder('e.g. Swad E Punjab Taste of Tradition'),
                        Forms\Components\Textarea::make('outlet_address')
                            ->label('Outlet Address')
                            ->required()
                            ->columnSpanFull()
                            ->rows(3)
                            ->placeholder('e.g. 123, Food Court, Corporate Tower, Amritsar'),
                    ])->columns(2),

                Forms\Components\Section::make('🧾 GST on Bill')
                    ->description('Choose whether GST is charged on orders, and how. Applies to new website and counter orders; old orders keep what they were billed.')
                    ->schema([
                        Forms\Components\Toggle::make('gst_enabled')
                            ->label('Charge GST on bills')
                            ->helperText('OFF = no GST line on the bill, website or reports.')
                            ->default(false)
                            ->live()
                            ->columnSpanFull(),
                        Forms\Components\Radio::make('gst_mode')
                            ->label('How is GST charged?')
                            ->options([
                                'exclusive' => 'Add GST on top of the price  (₹200 food + 5% = customer pays ₹210)',
                                'inclusive' => 'Price already includes GST  (customer pays ₹200; bill shows ₹190.48 + ₹9.52 GST)',
                            ])
                            ->default('exclusive')
                            ->live()
                            ->visible(fn (Forms\Get $get) => (bool) $get('gst_enabled'))
                            ->dehydrateStateUsing(fn ($state) => in_array($state, ['exclusive', 'inclusive'], true) ? $state : 'exclusive')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('gst_rate')
                            ->label('GST rate')
                            ->numeric()->minValue(0)->maxValue(28)->step(0.01)
                            ->suffix('%')
                            ->default(5)
                            ->helperText('Restaurants usually charge 5% (CGST 2.5% + SGST 2.5%). The bill shows CGST and SGST as half each.')
                            ->visible(fn (Forms\Get $get) => (bool) $get('gst_enabled'))
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : 5),
                        Forms\Components\Placeholder::make('gst_example')
                            ->label('Example on a ₹200 order')
                            ->visible(fn (Forms\Get $get) => (bool) $get('gst_enabled'))
                            ->content(function (Forms\Get $get) {
                                $rate = (float) ($get('gst_rate') ?: 0);
                                if ($rate <= 0) {
                                    return 'Enter a rate above 0%.';
                                }
                                if ($get('gst_mode') === 'inclusive') {
                                    $gst = round(200 - 200 / (1 + $rate / 100), 2);
                                    return 'Customer pays ₹200.00 — food ₹' . number_format(200 - $gst, 2) . ' + GST ₹' . number_format($gst, 2);
                                }
                                $gst = round(200 * $rate / 100, 2);
                                return 'Food ₹200.00 + GST ₹' . number_format($gst, 2) . ' = customer pays ₹' . number_format(200 + $gst, 2);
                            }),
                    ])->columns(2),

                Forms\Components\Section::make('💬 Automated WhatsApp Marketing Gateway Config')
                    ->description('Integrate with any bulk WhatsApp API provider (e.g. UltraMsg, Wati, Twilio, or custom gateways) for 1-click background broadcasts.')
                    ->schema([
                        Forms\Components\TextInput::make('whatsapp_gateway_url')
                            ->label('WhatsApp Text API URL')
                            ->placeholder('e.g. https://api.ultramsg.com/instance123/messages/chat')
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('whatsapp_gateway_image_url')
                            ->label('WhatsApp Image API URL')
                            ->placeholder('e.g. https://api.ultramsg.com/instance123/messages/image')
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('whatsapp_gateway_token')
                            ->label('API Token / Auth Key')
                            ->placeholder('e.g. your_secret_token_here')
                            ->password()
                            ->revealable()
                            ->columnSpan(1),
                        Forms\Components\Textarea::make('whatsapp_gateway_payload_template')
                            ->label('JSON Payload Template')
                            ->placeholder('e.g. {"token": "{token}", "to": "{phone}", "body": "{message}", "image": "{image}"}')
                            ->helperText('Use placeholder tokens: {token} for the token, {phone} for recipient number, {message} for text content/caption, and {image} for the public image URL. Must be valid JSON.')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(3),

                Forms\Components\Section::make('📍 Delivery Area — how far you deliver')
                    ->description('Customers farther than this from your restaurant cannot place a delivery order (they can still order Take Away / Dine In). Distance is measured from the customer\'s map pin.')
                    ->schema([
                        Forms\Components\TextInput::make('delivery_max_distance')
                            ->label('Deliver up to')
                            ->numeric()
                            ->required()
                            ->minValue(0.5)
                            ->maxValue(100)
                            ->step(0.5)
                            ->suffix('km')
                            ->default(20)
                            ->live(debounce: 500)
                            ->helperText('e.g. 5 = only customers within 5 km. Straight-line distance; roads are usually a little longer.'),
                        Forms\Components\TextInput::make('outlet_latitude')
                            ->label('Restaurant latitude')
                            ->numeric()
                            ->required()
                            ->minValue(-90)->maxValue(90)
                            ->placeholder('23.1648274')
                            ->live(debounce: 500),
                        Forms\Components\TextInput::make('outlet_longitude')
                            ->label('Restaurant longitude')
                            ->numeric()
                            ->required()
                            ->minValue(-180)->maxValue(180)
                            ->placeholder('72.6826934')
                            ->live(debounce: 500),
                        Forms\Components\Placeholder::make('area_help')
                            ->hiddenLabel()
                            ->columnSpanFull()
                            ->content(fn (\Filament\Forms\Get $get) => new \Illuminate\Support\HtmlString(
                                '<div x-data="{ busy: false, msg: \'\' }" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center">'
                                . '<button type="button" x-on:click="if (!navigator.geolocation) { msg = \'This browser cannot share location\'; return; } busy = true; msg = \'\'; navigator.geolocation.getCurrentPosition(p => { const f = $el.closest(\'form\') || document; const put = (k, v) => { const i = f.querySelector(\'input[id$=&quot;\' + k + \'&quot;]\'); if (i) { i.value = v; i.dispatchEvent(new Event(\'input\', { bubbles: true })); i.dispatchEvent(new Event(\'change\', { bubbles: true })); } }; put(\'outlet_latitude\', p.coords.latitude.toFixed(7)); put(\'outlet_longitude\', p.coords.longitude.toFixed(7)); busy = false; msg = \'✓ Location filled — press Save\'; }, e => { busy = false; msg = \'Could not get location: \' + e.message; }, { enableHighAccuracy: true, timeout: 15000 })" '
                                . 'style="padding:9px 14px;border-radius:10px;border:1px solid #C98F0F;background:#E6A817;color:#1A0F00;font-weight:800;cursor:pointer">'
                                . '<span x-show="!busy">📍 Use my current location (stand in the restaurant)</span><span x-show="busy" x-cloak>Getting location…</span></button>'
                                . (filled($get('outlet_latitude')) && filled($get('outlet_longitude'))
                                    ? '<a target="_blank" rel="noopener" href="https://www.google.com/maps?q=' . (float) $get('outlet_latitude') . ',' . (float) $get('outlet_longitude') . '" style="padding:9px 14px;border-radius:10px;border:1px solid #E5D9C3;font-weight:700;text-decoration:none">🗺️ Check this point on Google Maps</a>'
                                    : '')
                                . '<span x-text="msg" style="font-weight:700;color:#15803D"></span>'
                                . '</div>'
                                . '<div style="font-size:12.5px;color:#6B5A3E;margin-top:8px">Or: open Google Maps, long-press / right-click your restaurant, and copy the two numbers shown (latitude, longitude) into the boxes above.'
                                . (filled($get('delivery_max_distance')) ? ' <b>Right now: delivery within ' . e(rtrim(rtrim(number_format((float) $get('delivery_max_distance'), 1), '0'), '.')) . ' km.</b>' : '')
                                . '</div>'
                            )),
                    ])->columns(3),

                Forms\Components\Section::make('🚗 Distance-Based Delivery Fee Config')
                    ->description('Automatically calculate delivery fees based on the actual road distance (in kilometers) between your outlet and the customer.')
                    ->schema([
                        Forms\Components\TextInput::make('google_maps_api_key')
                            ->label('Google Maps API Key')
                            ->placeholder('AIzaSy...')
                            ->password()
                            ->revealable()
                            ->helperText('Required for actual driving distance calculations using Google Distance Matrix API. If left empty, fallback fee will be used.')
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('delivery_fallback_fee')
                            ->label('Fallback Delivery Fee (₹)')
                            ->numeric()
                            ->required()
                            ->prefix('₹')
                            ->placeholder('50.00')
                            ->helperText('Used if Google API key is missing or distance cannot be computed.')
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('delivery_base_km')
                            ->label('Base Distance (KM)')
                            ->numeric()
                            ->required()
                            ->placeholder('3.00')
                            ->helperText('Distance range covered under base fee.')
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('delivery_base_fee')
                            ->label('Base Delivery Fee (₹)')
                            ->numeric()
                            ->required()
                            ->prefix('₹')
                            ->placeholder('30.00')
                            ->helperText('Fee charged for deliveries within the base distance.')
                            ->columnSpan(1),
                        Forms\Components\TextInput::make('delivery_extra_fee_per_km')
                            ->label('Extra Fee Per KM (₹)')
                            ->numeric()
                            ->required()
                            ->prefix('₹')
                            ->placeholder('10.00')
                            ->helperText('Additional fee charged per kilometer beyond the base distance.')
                            ->columnSpan(1),
                    ])->columns(3),

                Forms\Components\Section::make('🛎️ Services on the website')
                    ->description('Choose which options customers see under “Service Type” at checkout. Only the ones switched ON are shown. (Counter Mode in admin can still take any type.)')
                    ->schema([
                        Forms\Components\Toggle::make('delivery_enabled')
                            ->label('🛵 Delivery')
                            ->helperText('Home delivery. Hours below.')
                            ->default(true)
                            ->live(),
                        Forms\Components\Toggle::make('takeaway_enabled')
                            ->label('🛍️ Take Away')
                            ->helperText('Customer collects from the restaurant.')
                            ->default(false),
                        Forms\Components\Toggle::make('dine_in_enabled')
                            ->label('🍽️ Dine In')
                            ->helperText('Customer eats at the restaurant.')
                            ->default(false),
                    ])->columns(3),

                Forms\Components\Section::make('🛵 Delivery hours')
                    ->description('Allow delivery only during set hours (when Delivery is ON above).')
                    ->schema([
                        Forms\Components\Toggle::make('delivery_hours_enabled')
                            ->label('Only deliver during these hours')
                            ->default(false)
                            ->live()
                            ->visible(fn (Forms\Get $get) => (bool) $get('delivery_enabled'))
                            ->columnSpanFull(),
                        Forms\Components\TimePicker::make('delivery_start_time')
                            ->label('Delivery starts at')
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('h:i A')
                            ->visible(fn (Forms\Get $get) => $get('delivery_enabled') && $get('delivery_hours_enabled'))
                            ->required(fn (Forms\Get $get) => $get('delivery_enabled') && $get('delivery_hours_enabled')),
                        Forms\Components\TimePicker::make('delivery_end_time')
                            ->label('Delivery ends at')
                            ->helperText('Can be after midnight, e.g. 6:00 PM to 2:00 AM.')
                            ->seconds(false)
                            ->native(false)
                            ->displayFormat('h:i A')
                            ->visible(fn (Forms\Get $get) => $get('delivery_enabled') && $get('delivery_hours_enabled'))
                            ->required(fn (Forms\Get $get) => $get('delivery_enabled') && $get('delivery_hours_enabled')),
                        Forms\Components\TextInput::make('delivery_off_message')
                            ->label('Message to customers when delivery is not available (optional)')
                            ->placeholder('e.g. Delivery band hai, Take Away available hai 🙏')
                            ->maxLength(200)
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('⭐ Loyalty Points')
                    ->description('Customers earn points when an order is delivered and use them as a discount on later orders.')
                    ->schema([
                        Forms\Components\Toggle::make('loyalty_enabled')
                            ->label('Loyalty Points are ON')
                            ->helperText('Switch off to stop earning and using points. Customers keep their balance for when you switch it on again.')
                            ->default(false)
                            ->live()
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('loyalty_earn_per_100')
                            ->label('Points earned per ₹100 spent')
                            ->numeric()->minValue(0)->default(5)
                            ->helperText('e.g. 5 → a ₹600 order earns 30 points.')
                            ->visible(fn (Forms\Get $get) => (bool) $get('loyalty_enabled'))
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : 5), // never save empty into a required column
                        Forms\Components\TextInput::make('loyalty_point_value')
                            ->label('Value of 1 point')
                            ->numeric()->minValue(0.01)->default(1)->prefix('₹')
                            ->helperText('e.g. ₹1 → 100 points = ₹100 off.')
                            ->visible(fn (Forms\Get $get) => (bool) $get('loyalty_enabled'))
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : 1), // never save empty into a required column
                        Forms\Components\TextInput::make('loyalty_min_redeem')
                            ->label('Minimum points to use')
                            ->numeric()->integer()->minValue(0)->default(50)
                            ->visible(fn (Forms\Get $get) => (bool) $get('loyalty_enabled'))
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : 50), // never save empty into a required column
                        Forms\Components\TextInput::make('loyalty_max_redeem_percent')
                            ->label('Max part of an order paid with points')
                            ->numeric()->integer()->minValue(1)->maxValue(100)->default(50)->suffix('%')
                            ->visible(fn (Forms\Get $get) => (bool) $get('loyalty_enabled'))
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : 50), // never save empty into a required column
                    ])->columns(2),

                Forms\Components\Section::make('🤝 Refer a friend')
                    ->description('Customers share their own link. When a NEW customer\'s first order is delivered, both get these points. Needs Loyalty Points ON.')
                    ->collapsible()
                    ->schema([
                        Forms\Components\Toggle::make('referral_enabled')
                            ->label('Refer a friend is ON')
                            ->helperText(fn (Forms\Get $get) => $get('loyalty_enabled') ? 'Customers see "Refer a friend" in My Orders → Points.' : '⚠️ Turn Loyalty Points ON first.')
                            ->live(),
                        Forms\Components\TextInput::make('referral_points')
                            ->label('Points for each person')
                            ->numeric()->integer()->minValue(0)->maxValue(10000)->default(50)->suffix('points')
                            ->helperText('Both the customer who shares and the new friend get this.')
                            ->visible(fn (Forms\Get $get) => (bool) $get('referral_enabled'))
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : 50),
                    ])->columns(2),

                Forms\Components\Section::make('🔐 Delivery code (OTP)')
                    ->description('When the delivery boy marks an order Delivered, he must type the 4-digit code the customer sees on their tracking page. Stops "delivered" being tapped without reaching the customer.')
                    ->collapsible()
                    ->schema([
                        Forms\Components\Toggle::make('delivery_otp_enabled')
                            ->label('Ask delivery boys for the customer\'s code')
                            ->helperText('Owner and manager can still mark any order delivered from Manage Orders.')
                            ->default(true),
                    ]),

                Forms\Components\Section::make('🛵 Free delivery')
                    ->description('Delivery becomes free when the order is above this amount. The cart shows "Add ₹… more for FREE delivery".')
                    ->collapsible()
                    ->schema([
                        Forms\Components\TextInput::make('free_delivery_above')
                            ->label('Free delivery on orders above')
                            ->numeric()->minValue(0)->prefix('₹')
                            ->placeholder('e.g. 299 — leave empty for no free delivery')
                            ->helperText('Empty or 0 = no free delivery (normal distance fee).'),
                    ])->columns(2),

                Forms\Components\Section::make('⭐ Google rating on the website')
                    ->description('Shows "⭐ 4.6 on Google (230 reviews)" on the home page. Copy the numbers from your Google Business profile.')
                    ->collapsible()
                    ->schema([
                        Forms\Components\TextInput::make('google_rating')
                            ->label('Google rating')
                            ->numeric()->minValue(1)->maxValue(5)->step(0.1)->placeholder('e.g. 4.6')
                            ->helperText('Empty = badge hidden.'),
                        Forms\Components\TextInput::make('google_reviews_count')
                            ->label('Number of reviews')
                            ->numeric()->integer()->minValue(0)->placeholder('e.g. 230'),
                        Forms\Components\TextInput::make('google_reviews_url')
                            ->label('Link to your Google reviews (optional)')
                            ->url()->maxLength(500)->placeholder('https://g.page/r/…')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('🔐 Customer Login on the website')
                    ->description('Choose how customers can log in. Only the options switched ON are shown on the login page.')
                    ->collapsible()
                    ->schema([
                        Forms\Components\Toggle::make('login_phone_enabled')
                            ->label('📱 Mobile number + SMS OTP')
                            ->helperText('SMS is sent by Firebase (needs the Blaze plan in Firebase).')
                            ->default(true),
                        Forms\Components\Toggle::make('login_email_enabled')
                            ->label('✉️ Email + OTP in mail')
                            ->helperText('Needs the email account below.')
                            ->default(true),
                        Forms\Components\Toggle::make('login_google_enabled')
                            ->label('🟢 Continue with Google')
                            ->helperText('One tap with their Google account.')
                            ->default(true),

                        Forms\Components\Placeholder::make('mail_status')
                            ->label('Email for login codes — status')
                            ->content(fn () => \App\Services\OtpMail::configured()
                                ? new \Illuminate\Support\HtmlString('<span style="color:#15803d;font-weight:700">🟢 Email account saved — press “Send test email” to be sure it works</span>')
                                : new \Illuminate\Support\HtmlString('<span style="color:#b91c1c;font-weight:700">🔴 Not set up — customers will NOT receive email codes until you fill this in</span>'))
                            ->columnSpanFull(),
                        Forms\Components\Placeholder::make('mail_help')
                            ->hiddenLabel()
                            ->columnSpanFull()
                            ->content(new \Illuminate\Support\HtmlString(
                                '<div style="font-size:13px;line-height:1.7">'
                                . '<b>Gmail:</b> server <code>smtp.gmail.com</code>, port <code>587</code>. Password = a Google <b>App Password</b> (Google Account → Security → 2-Step Verification ON → App passwords → create one, 16 letters). Your normal Gmail password will not work.<br>'
                                . '<b>Hostinger email</b> (e.g. info@swaadepunjab.com): server <code>smtp.hostinger.com</code>, port <code>465</code>, password = that mailbox’s password.'
                                . '</div>'
                            )),
                        Forms\Components\TextInput::make('mail_host')
                            ->label('Mail server')
                            ->placeholder('smtp.gmail.com')
                            ->maxLength(150),
                        Forms\Components\Select::make('mail_port')
                            ->label('Port')
                            ->options([587 => '587 (Gmail / TLS)', 465 => '465 (Hostinger / SSL)', 2525 => '2525'])
                            ->default(587),
                        Forms\Components\TextInput::make('mail_username')
                            ->label('Email address (login)')
                            ->email()
                            ->placeholder('yourshop@gmail.com')
                            ->maxLength(150),
                        Forms\Components\TextInput::make('mail_password')
                            ->label('App password')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->placeholder(fn ($record) => $record && filled($record->getRawOriginal('mail_password')) ? '•••••••• saved — leave empty to keep' : 'Paste the app password')
                            ->helperText('Stored encrypted. Never shown again after saving. Spaces are removed automatically.')
                            ->maxLength(200)
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? preg_replace('/\s+/', '', $state) : $state)
                            ->dehydrated(fn ($state) => filled($state)),
                        Forms\Components\TextInput::make('mail_from_address')
                            ->label('Send from (optional)')
                            ->email()
                            ->placeholder('Same as the email address')
                            ->maxLength(150),
                        Forms\Components\TextInput::make('mail_from_name')
                            ->label('Sender name (optional)')
                            ->placeholder('Swaad E Punjab')
                            ->maxLength(100),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('testMail')
                                ->label('Send test email')
                                ->icon('heroicon-o-envelope')
                                ->color('gray')
                                ->form([
                                    Forms\Components\TextInput::make('to')
                                        ->label('Send the test to')
                                        ->email()
                                        ->required()
                                        ->default(fn () => auth()->user()?->email),
                                ])
                                ->action(function (array $data, Forms\Get $get) {
                                    // Try what is typed in the boxes right now (empty password = use the saved one)
                                    [$ok, $msg] = \App\Services\OtpMail::test($data['to'], array_filter([
                                        'host'      => $get('mail_host'),
                                        'port'      => $get('mail_port'),
                                        'username'  => $get('mail_username'),
                                        'password'  => $get('mail_password'),
                                        'from'      => $get('mail_from_address'),
                                        'from_name' => $get('mail_from_name'),
                                    ], fn ($v) => filled($v)));
                                    \Filament\Notifications\Notification::make()
                                        ->title($ok ? 'Email works' : 'Email not working')
                                        ->body($msg)
                                        ->{$ok ? 'success' : 'danger'}()
                                        ->persistent()
                                        ->send();
                                }),
                        ])->columnSpanFull(),
                    ])->columns(3),

                Forms\Components\Section::make('💳 Online Payments (Razorpay)')
                    ->description('Customers pay by UPI, card, wallet or netbanking. An order reaches the kitchen only after Razorpay confirms the payment.')
                    ->collapsible()
                    ->schema([
                        Forms\Components\Placeholder::make('razorpay_help')
                            ->hiddenLabel()
                            ->columnSpanFull()
                            ->content(fn () => new \Illuminate\Support\HtmlString(
                                '<ol style="margin:0;padding-left:18px;line-height:1.7;font-size:13px">'
                                . '<li>Razorpay Dashboard → <b>Account &amp; Settings → API Keys</b> → <b>Generate Key</b>. Copy the <b>Key ID</b> and <b>Key Secret</b> into the boxes below.</li>'
                                . '<li>Razorpay Dashboard → <b>Account &amp; Settings → Webhooks</b> → <b>Add New Webhook</b>.<br>Webhook URL: <code style="background:#FFF1CC;padding:2px 6px;border-radius:6px;user-select:all">' . e(url('/api/razorpay/webhook')) . '</code><br>Secret: make up a long password and paste the same one below. Active events: <b>payment.captured</b>, <b>payment.failed</b>, <b>order.paid</b>.</li>'
                                . '<li>Save, click <b>Test connection</b>, then turn on <b>Accept online payments</b>.</li>'
                                . '<li>Start with <b>Test</b> keys (rzp_test_…) — no real money. When your Razorpay account is activated, switch to <b>Live</b> keys (rzp_live_…) and set up the webhook again in Live mode.</li>'
                                . '</ol>'
                            )),
                        Forms\Components\Placeholder::make('razorpay_status')
                            ->label('Status on the website right now')
                            ->content(fn () => \App\Services\Razorpay::statusText())
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('razorpay_enabled')
                            ->label('Accept online payments on the website')
                            ->helperText('Needs the Key ID and Key Secret below.')
                            ->inline(false)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('razorpay_key_id')
                            ->label('Key ID')
                            ->placeholder('rzp_test_xxxxxxxxxxxxxx or rzp_live_xxxxxxxxxxxxxx')
                            ->regex('/^rzp_(test|live)_[A-Za-z0-9]+$/')
                            ->validationMessages(['regex' => 'The Key ID starts with rzp_test_ or rzp_live_.'])
                            ->maxLength(64)
                            ->helperText(fn (?string $state) => str_starts_with((string) $state, 'rzp_live_') ? '🟢 LIVE mode — real payments' : (str_starts_with((string) $state, 'rzp_test_') ? '🧪 TEST mode — no real money' : null)),
                        Forms\Components\TextInput::make('razorpay_key_secret')
                            ->label('Key Secret')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->placeholder(fn ($record) => $record && filled($record->getRawOriginal('razorpay_key_secret')) ? '•••••••• saved — leave empty to keep' : 'Paste the Key Secret')
                            ->helperText('Stored encrypted. Never shown again after saving.')
                            ->maxLength(128)
                            ->dehydrated(fn ($state) => filled($state)),
                        Forms\Components\TextInput::make('razorpay_webhook_secret')
                            ->label('Webhook Secret')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->placeholder(fn ($record) => $record && filled($record->getRawOriginal('razorpay_webhook_secret')) ? '•••••••• saved — leave empty to keep' : 'Same secret you typed in Razorpay Webhooks')
                            ->helperText('Confirms payments even if the customer closes the page right after paying.')
                            ->maxLength(128)
                            ->dehydrated(fn ($state) => filled($state)),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('testRazorpay')
                                ->label('Test connection')
                                ->icon('heroicon-o-signal')
                                ->color('gray')
                                ->action(function (Forms\Get $get) {
                                    // Test what is typed in the boxes right now (empty secret = use the saved one)
                                    [$ok, $msg] = \App\Services\Razorpay::testConnection($get('razorpay_key_id'), $get('razorpay_key_secret'));
                                    \Filament\Notifications\Notification::make()
                                        ->title($ok ? 'Razorpay connected' : 'Razorpay not connected')
                                        ->body($msg)
                                        ->{$ok ? 'success' : 'danger'}()
                                        ->send();
                                }),
                        ])->columnSpanFull(),
                    ])->columns(3),

                Forms\Components\Section::make('🛵 Default delivery boy')
                    ->description('New delivery orders (website and counter) are given to this delivery boy automatically. You can change the delivery boy on any order in Manage Orders.')
                    ->collapsible()
                    ->schema([
                        Forms\Components\Select::make('default_rider_id')
                            ->label('Default delivery boy')
                            ->options(fn () => \App\Models\Order::riderOptions())
                            ->placeholder('None — choose for each order')
                            ->helperText('Add delivery boys in Staff Accounts (role “Rider”).'),
                    ]),

                Forms\Components\Section::make('📱 Shop UPI (for delivery boys)')
                    ->description('When a COD customer wants to pay by UPI at the door, the delivery boy shows a QR of this UPI ID with the exact bill amount filled in.')
                    ->schema([
                        Forms\Components\TextInput::make('shop_upi_id')
                            ->label('Shop UPI ID')
                            ->placeholder('e.g. swaadepunjab@okaxis or 98xxxxxxxx@ybl')
                            ->regex('/^[a-zA-Z0-9._\-]{2,}@[a-zA-Z0-9]{2,}$/')
                            ->validationMessages(['regex' => 'A UPI ID looks like name@bank (e.g. swaad@okaxis)'])
                            ->maxLength(100),
                        Forms\Components\TextInput::make('shop_upi_name')
                            ->label('Name shown in the UPI app')
                            ->placeholder('Swaad E Punjab')
                            ->maxLength(100),
                    ])->columns(2),

                Forms\Components\Section::make('⏰ New orders not accepted in time')
                    ->description('Like Swiggy / Zomato: if nobody accepts a new order within these minutes, it is rejected automatically ("restaurant did not accept") so the customer is not left waiting. Orders already PAID ONLINE are never auto-rejected — they keep ringing until someone acts (refund needs a person).')
                    ->schema([
                        Forms\Components\Select::make('auto_reject_minutes')
                            ->label('Auto-reject after')
                            ->options([0 => 'Off — never auto-reject', 3 => '3 minutes', 5 => '5 minutes', 7 => '7 minutes', 10 => '10 minutes', 15 => '15 minutes'])
                            ->default(0)
                            ->required()
                            ->selectablePlaceholder(false),
                    ])->columns(2),

                Forms\Components\Section::make('✏️ Customer Order Changes')
                    ->description('How long customers can add/remove items or change special instructions after placing an order.')
                    ->schema([
                        Forms\Components\TextInput::make('order_edit_minutes')
                            ->label('Time allowed to change order')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(60)
                            ->default(2)
                            ->required()
                            ->suffix('minutes')
                            ->helperText('Set 0 to turn off order changes. Changes also stop as soon as you accept the order.'),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            // Remember filters, search and sorting when the admin leaves and comes back
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->persistSortInSession()
            ->columns([
                Tables\Columns\TextColumn::make('outlet_name')
                    ->label('Outlet Name')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('outlet_phone')
                    ->label('Contact'),
                Tables\Columns\TextColumn::make('gst_number')
                    ->label('GSTIN')
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('outlet_address')
                    ->label('Address')
                    ->limit(50),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageReceiptSettings::route('/'),
        ];
    }
}
