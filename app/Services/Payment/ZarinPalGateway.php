<?php
// app/Services/Payment/ZarinPalGateway.php
namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use Illuminate\Support\Facades\Http;

class ZarinPalGateway implements PaymentGateway
{
    private string $merchantId;
    private bool $sandbox;
    private string $baseUrl;

    public function __construct()
    {
        $this->merchantId = config('payment.zarinpal.merchant_id');
        $this->sandbox = config('payment.zarinpal.sandbox', true);
        $this->baseUrl = $this->sandbox
            ? 'https://sandbox.zarinpal.com/pg/v4/payment'
            : 'https://api.zarinpal.com/pg/v4/payment';
    }

    public function request(int $amount, string $description, string $callbackUrl): array
    {
        $response = Http::post("{$this->baseUrl}/request.json", [
            'merchant_id' => $this->merchantId,
            'amount' => $amount,
            'description' => $description,
            'callback_url' => $callbackUrl,
        ]);

        $data = $response->json();

        if (($data['data']['code'] ?? null) === 100) {
            return ['success' => true, 'authority' => $data['data']['authority']];
        }

        return ['success' => false, 'message' => $data['errors']['message'] ?? 'خطای ناشناس'];
    }

    public function verify(string $authority, int $amount): array
    {
        $response = Http::post("{$this->baseUrl}/verify.json", [
            'merchant_id' => $this->merchantId,
            'amount' => $amount,
            'authority' => $authority,
        ]);

        $data = $response->json();
        $code = $data['data']['code'] ?? null;

        if (in_array($code, [100, 101])) {
            return [
                'success' => true,
                'ref_id' => $data['data']['ref_id'],
                'already_paid' => $code === 101,
            ];
        }

        return ['success' => false, 'message' => $data['errors']['message'] ?? 'پرداخت تأیید نشد'];
    }

    public function redirectUrl(string $authority): string
    {
        $gate = $this->sandbox ? 'sandbox' : 'www';
        return "https://{$gate}.zarinpal.com/pg/StartPay/{$authority}";
    }
}
