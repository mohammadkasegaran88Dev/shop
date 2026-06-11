<?php

// app/Services/Payment/PaymentResult.php
class PaymentResult
{
    public function __construct(
        public readonly bool $success,
        public readonly ?string $authority = null,
        public readonly ?string $transactionId = null,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $message = null,
        public readonly array $raw = [],
    ) {
    }
}
