<?php

use App\Modules\Account\Notifications\EmailChangeCodeNotification;
use App\Modules\Auth\Notifications\PasswordResetCodeNotification;
use App\Modules\Auth\Notifications\RegistrationCodeNotification;
use App\Modules\Catalog\Enums\ProductUnit;
use App\Modules\Content\Support\DatabaseShopSettings;
use App\Modules\Content\Support\GmailConnection;
use App\Modules\Order\Enums\DeliveryType;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentMethod;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Notifications\OrderPlacedNotification;
use App\Modules\Order\Notifications\OrderStatusChangedNotification;
use App\Modules\User\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    config([
        'app.frontend_url' => 'https://bakhtstroy.tj',
        'app.url' => 'https://api.bakhtstroy.tj',
    ]);

    app(DatabaseShopSettings::class)->update('store', [
        'name' => 'Bakht Stroy Company',
        'email' => 'bakhtstroy.9@gmail.com',
        'phones' => ['+992907666609', '+992929666609'],
        'address' => 'Душанбе, ул. Джабор Расулов',
        'work_hours' => 'Пн–Сб 08:00–19:00',
    ]);

    app(DatabaseShopSettings::class)->update('payment', [
        'bank' => 'Алиф Банк',
        'card_number' => '5058 1234 5678 9012',
        'card_holder' => 'Bakht Stroy LLC',
        'note' => 'Отправьте чек в WhatsApp.',
    ]);

    app(DatabaseShopSettings::class)->update('delivery', [
        'pickup_address' => 'Душанбе, склад №1',
    ]);
});

it('renders distinct branded HTML and text emails for each code request', function () {
    $reg = (new RegistrationCodeNotification('123456', 15))
        ->toMail(Notification::route('mail', 'new@example.com'));
    $regHtml = view($reg->view['html'], $reg->viewData)->render();
    $regText = view($reg->view['text'], $reg->viewData)->render();

    expect($reg->subject)->toContain('123456')
        ->and($regHtml)->toContain('Подтвердите ваш email')
        ->toContain('123456')
        ->toContain('new@example.com')
        ->toContain('BAKHT STROY')
        ->toContain('+992 90 766 66 09')
        ->toContain('mail/logo.png')
        ->not->toContain('Regards')
        ->and($regText)->toContain('123456')
        ->toContain('Регистрация нового аккаунта');

    $user = User::factory()->create(['name' => 'Халид', 'email' => 'khalid@example.com']);
    $reset = (new PasswordResetCodeNotification('654321', 10))->toMail($user);
    $resetHtml = view($reset->view['html'], $reset->viewData)->render();

    expect($resetHtml)->toContain('Сброс пароля аккаунта')
        ->toContain('Здравствуйте, Халид!')
        ->toContain('654321')
        ->toContain('khalid@example.com')
        ->toContain('Безопасность');

    $change = (new EmailChangeCodeNotification('987654', 15))
        ->toMail(Notification::route('mail', 'updated@example.com'));
    $changeHtml = view($change->view['html'], $change->viewData)->render();

    expect($changeHtml)->toContain('Подтвердите новый адрес почты')
        ->toContain('987654')
        ->toContain('updated@example.com');
});

it('renders itemized order placed emails with payment instructions for card transfer', function () {
    $order = Order::factory()->create([
        'delivery_type' => DeliveryType::Delivery,
        'payment_method' => PaymentMethod::CardTransfer,
        'payment_status' => PaymentStatus::Pending,
        'address' => ['city' => 'Душанбе', 'street' => 'пр. Рудаки', 'house' => '10', 'apartment' => '5'],
        'customer_name' => 'Халид',
        'customer_phone' => '+992907666609',
        'subtotal' => 150000,
        'delivery_price' => 5000,
        'discount' => 10050,
        'total' => 144950,
        'comment' => 'Позвонить за час',
    ]);
    $order->items()->create([
        'product_name' => 'Цемент М500',
        'product_sku' => 'CEM-500',
        'unit' => ProductUnit::Bag,
        'price' => 7500,
        'quantity' => 20,
        'total' => 150000,
    ]);

    $mail = (new OrderPlacedNotification($order))->toMail($order->user);
    $html = view($mail->view['html'], $mail->viewData)->render();
    $text = view($mail->view['text'], $mail->viewData)->render();

    expect($html)->toContain($order->number)
        ->toContain('Цемент М500')
        ->toContain('CEM-500')
        ->toContain('20 мешков')
        ->toContain('75 сом.')
        ->toContain('1 500 сом.')
        ->toContain('100,5 сом.')
        ->toContain('1 449,5 сом.')
        ->toContain('Алиф Банк')
        ->toContain('5058 1234 5678 9012')
        ->toContain('Позвонить за час')
        ->toContain('https://bakhtstroy.tj/account/orders/'.$order->number)
        ->and($text)->toContain('Цемент М500')
        ->toContain('20 мешков')
        ->toContain('1 449,5 сом.')
        ->toContain('5058 1234 5678 9012');
});

it('renders status-specific emails with escaped manager comments and paid cancellation refund warning', function () {
    $order = Order::factory()->create([
        'delivery_type' => DeliveryType::Pickup,
        'payment_method' => PaymentMethod::Cash,
        'payment_status' => PaymentStatus::Paid,
        'customer_name' => 'Али',
        'customer_phone' => '+992929666609',
    ]);

    $assembling = (new OrderStatusChangedNotification($order, OrderStatus::Assembling, 'Готовим к 16:00 <script>alert(1)</script>'))
        ->toMail($order->user);
    $assemblingHtml = view($assembling->view['html'], $assembling->viewData)->render();

    expect($assemblingHtml)->toContain('Комплектация заказа')
        ->toContain('самовывозу')
        ->toContain('Душанбе, склад №1')
        ->toContain('Готовим к 16:00')
        ->not->toContain('<script>');

    $cancelled = (new OrderStatusChangedNotification($order, OrderStatus::Cancelled, 'Нет нужной партии'))
        ->toMail($order->user);
    $cancelledHtml = view($cancelled->view['html'], $cancelled->viewData)->render();

    expect($cancelledHtml)->toContain('Требуется возврат оплаты')
        ->toContain('Нет нужной партии')
        ->toContain('+992 90 766 66 09');
});

it('sends the admin test letter as multipart HTML with embedded logo PNG', function () {
    config([
        'services.google.client_id' => 'client-id',
        'services.google.client_secret' => 'client-secret',
        'mail.default' => 'gmail',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'gmail-access', 'expires_in' => 3600]),
        'gmail.googleapis.com/*' => Http::response(['id' => 'sent-html-1']),
    ]);

    app(GmailConnection::class)->save('bakhtstroy.9@gmail.com', 'refresh-token');
    $adminToken = User::factory()->admin()->create()->createToken('Pest')->plainTextToken;

    $this->withToken($adminToken)->postJson('/api/v1/admin/mail/test')
        ->assertOk()
        ->assertJsonPath('data.sent_to', 'bakhtstroy.9@gmail.com');

    $request = Http::recorded(fn (Request $r) => str_contains($r->url(), 'gmail.googleapis.com'))->last()[0];
    $rawMime = (string) base64_decode(strtr($request['raw'], '-_', '+/'));

    expect($rawMime)->toContain('multipart/')
        ->toContain('text/html')
        ->toContain('text/plain')
        ->toContain('image/png')
        ->toContain('cid:')
        ->toContain('logo.png');
});
