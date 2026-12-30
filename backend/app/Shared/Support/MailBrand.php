<?php

declare(strict_types=1);

namespace App\Shared\Support;

use App\Shared\Contracts\ShopSettings;
use Illuminate\Support\Carbon;

/**
 * Shared brand metadata and formatting helpers for transactional HTML and plain-text emails.
 */
final class MailBrand
{
    public const TIME_ZONE = 'Asia/Dushanbe';

    /**
     * @return array{
     *     storeName: string,
     *     description: string,
     *     email: string|null,
     *     phones: list<array{raw: string, display: string}>,
     *     address: string|null,
     *     workHours: string,
     *     pickupAddress: string|null,
     *     deliveryNote: string|null,
     *     paymentCard: array{number: string|null, holder: string|null, bank: string|null, note: string|null},
     *     frontendUrl: string,
     *     appUrl: string,
     *     logoUrl: string,
     *     logoPath: string,
     *     year: string,
     * }
     */
    public static function context(): array
    {
        $settings = app(ShopSettings::class);
        $store = $settings->get('store');
        $delivery = $settings->get('delivery');
        $payment = $settings->get('payment');

        $rawPhones = is_array($store['phones'] ?? null) ? $store['phones'] : [];
        $phones = [];
        foreach ($rawPhones as $phone) {
            if (is_string($phone) && trim($phone) !== '') {
                $clean = trim($phone);
                $phones[] = ['raw' => $clean, 'display' => self::formatPhone($clean)];
            }
        }

        $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/');
        $appUrl = rtrim((string) config('app.url', 'http://localhost:8000'), '/');

        $storeEmail = self::nonEmptyString($store['email'] ?? null)
            ?? self::nonEmptyString(config('mail.from.address'));
        $storeAddress = self::nonEmptyString($store['address'] ?? null);

        return [
            'storeName' => self::nonEmptyString($store['name'] ?? null) ?? 'Bakht Stroy Company',
            'description' => self::nonEmptyString($store['description'] ?? null) ?? 'Интернет-магазин строительных материалов',
            'email' => $storeEmail,
            'phones' => $phones,
            'address' => $storeAddress,
            'workHours' => self::nonEmptyString($store['work_hours'] ?? null) ?? 'Пн–Сб 08:00–19:00, Вс — выходной',
            'pickupAddress' => self::nonEmptyString($delivery['pickup_address'] ?? null) ?? $storeAddress,
            'deliveryNote' => self::nonEmptyString($delivery['note'] ?? null),
            'paymentCard' => [
                'number' => self::nonEmptyString($payment['card_number'] ?? null),
                'holder' => self::nonEmptyString($payment['card_holder'] ?? null),
                'bank' => self::nonEmptyString($payment['bank'] ?? null),
                'note' => self::nonEmptyString($payment['note'] ?? null),
            ],
            'frontendUrl' => $frontendUrl,
            'appUrl' => $appUrl,
            'logoUrl' => $appUrl.'/mail/logo.png',
            'logoPath' => public_path('mail/logo.png'),
            'year' => Carbon::now(self::TIME_ZONE)->format('Y'),
        ];
    }

    public static function formatMoney(int $dirams): string
    {
        $minor = max(1, (int) config('shop.currency.minor_units', 100));
        $symbol = (string) config('shop.currency.symbol', 'сом.');
        $value = $dirams / $minor;

        $formatted = ($dirams % $minor === 0)
            ? number_format($value, 0, ',', ' ')
            : rtrim(rtrim(number_format($value, 2, ',', ' '), '0'), ',');

        return $formatted.' '.$symbol;
    }

    public static function formatQuantity(int $quantity, string $unitValue, string $fallbackLabel): string
    {
        $forms = match ($unitValue) {
            'bag' => ['мешок', 'мешка', 'мешков'],
            'roll' => ['рулон', 'рулона', 'рулонов'],
            'sheet' => ['лист', 'листа', 'листов'],
            default => null,
        };

        if ($forms === null) {
            return $quantity.' '.$fallbackLabel;
        }

        $mod100 = abs($quantity) % 100;
        $mod10 = abs($quantity) % 10;
        $label = match (true) {
            $mod100 >= 11 && $mod100 <= 14 => $forms[2],
            $mod10 === 1 => $forms[0],
            $mod10 >= 2 && $mod10 <= 4 => $forms[1],
            default => $forms[2],
        };

        return $quantity.' '.$label;
    }

    public static function formatPhone(string $phone): string
    {
        $digits = (string) preg_replace('/\D+/', '', $phone);

        if (strlen($digits) === 12 && str_starts_with($digits, '992')) {
            return sprintf(
                '+992 %s %s %s %s',
                substr($digits, 3, 2),
                substr($digits, 5, 3),
                substr($digits, 8, 2),
                substr($digits, 10, 2),
            );
        }

        return $phone;
    }

    public static function formatDateTime(?Carbon $dateTime): string
    {
        if ($dateTime === null) {
            return '';
        }

        return $dateTime->copy()->timezone(self::TIME_ZONE)->format('d.m.Y в H:i');
    }

    /**
     * @param  array<string, mixed>|null  $address
     */
    public static function formatAddress(?array $address): string
    {
        if ($address === null) {
            return '';
        }

        $parts = [];
        foreach (['city', 'street'] as $key) {
            $value = self::nonEmptyString($address[$key] ?? null);
            if ($value !== null) {
                $parts[] = $value;
            }
        }

        $house = self::nonEmptyString($address['house'] ?? null);
        if ($house !== null) {
            $parts[] = 'д. '.$house;
        }

        $apartment = self::nonEmptyString($address['apartment'] ?? null);
        if ($apartment !== null) {
            $parts[] = 'кв./офис '.$apartment;
        }

        $line = implode(', ', $parts);
        $comment = self::nonEmptyString($address['comment'] ?? null);

        if ($comment !== null) {
            $line .= ($line !== '' ? ' ' : '').'('.$comment.')';
        }

        return $line;
    }

    private static function nonEmptyString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
