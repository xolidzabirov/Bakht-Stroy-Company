<?php

declare(strict_types=1);

namespace App\Modules\Order\Exceptions;

use App\Shared\Exceptions\DomainException;
use Symfony\Component\HttpFoundation\Response;

final class InvalidPaymentStatusException extends DomainException
{
    public function __construct(string $message)
    {
        parent::__construct(
            $message,
            'INVALID_PAYMENT_STATUS',
            Response::HTTP_CONFLICT,
        );
    }
}
