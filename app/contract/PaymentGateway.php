<?php
// app/Contracts/PaymentGateway.php
namespace App\Contracts;

interface PaymentGateway
{
    public function request(int $amount, string $description, string $callbackUrl): array;
    public function verify(string $authority, int $amount): array;
    public function redirectUrl(string $authority): string;
}
