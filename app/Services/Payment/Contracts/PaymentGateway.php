<?php
// app/Services/Payment/Contracts/PaymentGateway.php
interface PaymentGateway
{
    public function request(Order $order): PaymentResult;
    public function verify(string $authority, int $amount): PaymentResult;
}
