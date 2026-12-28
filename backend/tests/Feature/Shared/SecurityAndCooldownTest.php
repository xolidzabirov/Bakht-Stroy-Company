<?php

use App\Modules\Auth\Notifications\PasswordResetCodeNotification;
use App\Modules\Auth\Notifications\RegistrationCodeNotification;
use App\Modules\Auth\Support\RegistrationTicket;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use App\Modules\Content\Models\ContactMessage;
use App\Modules\Order\Models\Order;
use App\Modules\User\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

it('enforces a 60s cooldown on successful contact requests without blocking failed validation retries', function () {
    Notification::fake();

    // Validation error (422) does not trigger cooldown.
    $this->postJson('/api/v1/contact', [
        'name' => 'Сардор', 'phone' => '123', 'message' => 'Вопрос о цементе',
    ])->assertUnprocessable();

    $payload = [
        'name' => 'Сардор', 'phone' => '+992 93 123 45 67', 'message' => 'Сколько стоит доставка 10 мешков цемента?',
    ];

    $this->postJson('/api/v1/contact', $payload)->assertCreated();

    // Second request within 60s from the same visitor or same phone from another IP is blocked.
    $this->postJson('/api/v1/contact', $payload)
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'TOO_MANY_REQUESTS')
        ->assertHeader('Retry-After');

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
        ->postJson('/api/v1/contact', $payload)
        ->assertTooManyRequests();

    $this->travel(61)->seconds();

    $this->postJson('/api/v1/contact', $payload)->assertCreated();
    expect(ContactMessage::query()->count())->toBe(2);
});

it('enforces a 60s cooldown on placed orders without blocking retries after failed validation or stock conflicts', function () {
    Notification::fake();
    $user = User::factory()->client()->create(['phone' => '+992931112233'])->fresh();
    $other = User::factory()->client()->create(['phone' => '+992931112244'])->fresh();
    $product = Product::factory()->create(['price' => 50000, 'stock' => 20]);

    // Stock conflict (409) does not consume the 60s cooldown.
    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/orders', [
            'product_id' => $product->id,
            'quantity' => 999,
            'delivery_type' => 'pickup',
            'payment_method' => 'cash',
        ])
        ->assertConflict();

    // Validation error (422) does not consume the 60s cooldown.
    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/orders', [
            'product_id' => $product->id,
            'quantity' => 1,
            'delivery_type' => 'delivery',
            'payment_method' => 'cash',
        ])
        ->assertUnprocessable();

    // First successful order goes through immediately.
    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/orders', [
            'product_id' => $product->id,
            'quantity' => 1,
            'delivery_type' => 'pickup',
            'payment_method' => 'cash',
        ])
        ->assertCreated();

    // Second order within 60s (double-click / script) is rejected.
    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/orders', [
            'product_id' => $product->id,
            'quantity' => 1,
            'delivery_type' => 'pickup',
            'payment_method' => 'cash',
        ])
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'TOO_MANY_REQUESTS')
        ->assertHeader('Retry-After');

    // Another customer is unaffected.
    $this->actingAs($other, 'sanctum')
        ->postJson('/api/v1/orders', [
            'product_id' => $product->id,
            'quantity' => 1,
            'delivery_type' => 'pickup',
            'payment_method' => 'cash',
        ])
        ->assertCreated();

    $this->travel(61)->seconds();

    CartItem::factory()->create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1]);
    $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/orders', [
            'delivery_type' => 'pickup',
            'payment_method' => 'cash',
        ])
        ->assertCreated();

    expect(Order::query()->where('user_id', $user->id)->count())->toBe(2);
});

it('enforces a 60s cooldown on password reset emails equally for known and unknown addresses', function () {
    Notification::fake();
    $user = User::factory()->client()->create(['email' => 'resetme@gmail.com']);

    // Invalid email does not consume cooldown.
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'not-an-email'])->assertUnprocessable();

    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ResetMe@Gmail.com'])->assertAccepted();
    Notification::assertSentToTimes($user, PasswordResetCodeNotification::class, 1);

    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'resetme@gmail.com'])
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'TOO_MANY_REQUESTS')
        ->assertHeader('Retry-After');

    // Unknown address behaves identically so email existence cannot be enumerated via 429 vs 202.
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'unknown@gmail.com'])->assertAccepted();
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'unknown@gmail.com'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');

    $this->travel(61)->seconds();
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'resetme@gmail.com'])->assertAccepted();
    Notification::assertSentToTimes($user, PasswordResetCodeNotification::class, 2);
});

it('includes Retry-After on registration code cooldown and blocks multi-recipient email change spam', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register/email', ['email' => 'newbie@gmail.com'])->assertAccepted();
    Notification::assertSentOnDemand(RegistrationCodeNotification::class, fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === 'newbie@gmail.com');

    $this->postJson('/api/v1/auth/register/email', ['email' => 'newbie@gmail.com'])
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'CODE_RECENTLY_SENT')
        ->assertHeader('Retry-After');

    $client = User::factory()->client()->create()->fresh();
    $this->actingAs($client, 'sanctum')
        ->postJson('/api/v1/me/email/send-code', ['email' => 'first-target@gmail.com'])
        ->assertAccepted();

    // Same user cannot target another victim email within 60 seconds.
    $this->actingAs($client, 'sanctum')
        ->postJson('/api/v1/me/email/send-code', ['email' => 'second-target@gmail.com'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');
});

it('enforces a 60s cooldown across new reviews while letting customers edit their own review', function () {
    $client = User::factory()->client()->create()->fresh();
    $first = Product::factory()->create(['slug' => 'prod-a']);
    $second = Product::factory()->create(['slug' => 'prod-b']);

    // Validation failure does not set cooldown.
    $this->actingAs($client, 'sanctum')
        ->postJson("/api/v1/products/{$first->slug}/reviews", ['rating' => 5, 'body' => '  '])
        ->assertUnprocessable();

    $this->actingAs($client, 'sanctum')
        ->postJson("/api/v1/products/{$first->slug}/reviews", ['rating' => 4, 'body' => 'Хороший материал'])
        ->assertCreated();

    // Editing own existing review on the same product stays allowed.
    $this->actingAs($client, 'sanctum')
        ->postJson("/api/v1/products/{$first->slug}/reviews", ['rating' => 5, 'body' => 'Отличный материал'])
        ->assertOk();

    // Creating a new review on another product within 60s is rejected.
    $this->actingAs($client, 'sanctum')
        ->postJson("/api/v1/products/{$second->slug}/reviews", ['rating' => 5, 'body' => 'Ещё один отзыв'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');

    $this->travel(61)->seconds();

    $this->actingAs($client, 'sanctum')
        ->postJson("/api/v1/products/{$second->slug}/reviews", ['rating' => 5, 'body' => 'После паузы всё ок'])
        ->assertCreated();
});

it('throttles account deletion password guessing and distributed or spraying logins', function () {
    $client = User::factory()->client()->create(['email' => 'target@gmail.com', 'password' => 'Secret2026!'])->fresh();

    // Account deletion brute-force protection (5/min).
    foreach (range(1, 5) as $_) {
        $this->actingAs($client, 'sanctum')
            ->deleteJson('/api/v1/me', ['password' => 'wrong-pass'])
            ->assertUnprocessable();
    }

    $this->actingAs($client, 'sanctum')
        ->deleteJson('/api/v1/me', ['password' => 'Secret2026!'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');

    // Password spraying from 1 IP across 15 emails.
    foreach (range(1, 15) as $i) {
        $this->postJson('/api/v1/auth/login', ['email' => "spray{$i}@gmail.com", 'password' => 'Secret2026!'])
            ->assertUnauthorized();
    }

    $this->postJson('/api/v1/auth/login', ['email' => 'target@gmail.com', 'password' => 'Secret2026!'])
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');
});

it('strips null bytes and bidi/zero-width spoofing and blocks invalid inputs cleanly', function () {
    Notification::fake();

    // Zero-width-only spam must be rejected (422), never bypassing min-length.
    $this->postJson('/api/v1/contact', [
        'name' => "\u{200B}\u{200B}\u{200B}",
        'phone' => '+992931234567',
        'message' => "\u{200B}\u{FEFF}\u{202E}\u{200B}\u{200B}",
    ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'message']);

    // Null bytes must be sanitized before PostgreSQL instead of throwing SQLSTATE 22021 (500).
    $this->postJson('/api/v1/contact', [
        'name' => "Сардор\0",
        'phone' => '+992 93 123 45 67',
        'message' => "Нужен цемент\0 срочно\u{202E}!",
    ])->assertCreated();

    $msg = ContactMessage::query()->sole();
    expect($msg->name)->toBe('Сардор')
        ->and($msg->message)->toBe('Нужен цемент срочно!');

    // Digits/punctuation-only names are rejected on contact, profile and registration.
    $this->travel(61)->seconds();
    $this->postJson('/api/v1/contact', [
        'name' => '12345',
        'phone' => '+992931234567',
        'message' => 'Нужна консультация',
    ])->assertUnprocessable()->assertJsonValidationErrors('name');

    $this->postJson('/api/v1/auth/register', [
        'registration_token' => RegistrationTicket::issue('clean@gmail.com'),
        'first_name' => '999',
        'last_name' => '---',
        'phone' => '+992931234568',
        'password' => 'Stroy2026!',
        'password_confirmation' => 'Stroy2026!',
    ])->assertUnprocessable()->assertJsonValidationErrors(['first_name', 'last_name']);

    // Non-HTTP Google redirect_uri schemes (e.g. javascript: / ftp:) are rejected.
    $this->getJson('/api/v1/auth/google/url?redirect_uri=javascript:alert(1)&state=abc')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('redirect_uri');

    // Single-letter city rejected on address creation.
    $client = User::factory()->client()->create()->fresh();
    $this->actingAs($client, 'sanctum')
        ->postJson('/api/v1/me/addresses', ['city' => 'А', 'street' => 'Сомони', 'house' => '1'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('city');
});
