<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CustomerMessageService
{
    public function notifyReady(Sale $sale): string
    {
        $sale->loadMissing(['customer', 'company']);
        $settings = app(SettingsService::class);
        $companyId = (int) $sale->company_id;

        if ((string) $settings->get($companyId, 'sms_enabled', '0') !== '1') {
            return 'Collection messaging is turned off, so no message was sent.';
        }

        $phone = $this->digits((string) (optional($sale->customer)->mobile ?: optional($sale->customer)->phone));
        if ($phone === null) {
            return 'No phone number on the customer, so the collection message was not sent.';
        }

        $username = trim((string) $settings->get($companyId, 'sms_username', ''));
        $apiKey = trim((string) $settings->get($companyId, 'sms_api_key', ''));
        if ($username === '' || $apiKey === '') {
            return 'Add the SMS username and API key under Company Profile, Messages.';
        }

        $template = trim((string) $settings->get($companyId, 'sms_ready_template', ''));
        if ($template === '') {
            $template = 'Hello {name}, your laundry order {order} is ready for collection at {company}.';
        }

        $name = $this->customerName($sale);
        $message = strtr($template, [
            '{name}' => $name,
            '{order}' => (string) ($sale->number ?: $sale->id),
            '{company}' => (string) (optional($sale->company)->name ?: 'the laundry'),
        ]);

        $payload = [
            'username' => $username,
            'to' => '+' . $phone,
            'message' => $message,
        ];
        $sender = trim((string) $settings->get($companyId, 'sms_sender', ''));
        if ($sender !== '') {
            $payload['from'] = $sender;
        }

        $sandbox = (string) $settings->get($companyId, 'sms_sandbox', '0') === '1' || strcasecmp($username, 'sandbox') === 0;
        $url = $sandbox
            ? 'https://api.sandbox.africastalking.com/version1/messaging'
            : 'https://api.africastalking.com/version1/messaging';

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'apiKey' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->asForm()
                ->post($url, $payload);
        } catch (\Throwable $e) {
            Log::warning('Collection SMS failed', ['sale' => $sale->id, 'error' => $e->getMessage()]);

            return 'The collection message could not be sent. Check the internet connection and try again.';
        }

        $recipient = data_get($response->json(), 'SMSMessageData.Recipients.0', []);
        $code = (int) ($recipient['statusCode'] ?? 0);
        if ($response->successful() && $code === 101) {
            return 'A collection message was sent to +' . $phone . '.';
        }

        $reason = (string) ($recipient['status'] ?? data_get($response->json(), 'SMSMessageData.Message', 'The SMS provider rejected the message.'));
        Log::warning('Collection SMS rejected', ['sale' => $sale->id, 'status' => $reason]);

        return 'The collection message was not sent. ' . $reason;
    }

    private function customerName(Sale $sale): string
    {
        foreach (preg_split("/\r\n|\r|\n/", (string) $sale->notes) as $line) {
            if (preg_match('/^Name:\s*(.+)$/', $line, $matches) && trim($matches[1]) !== '') {
                return trim($matches[1]);
            }
        }

        $name = trim((string) optional($sale->customer)->name);

        return $name !== '' ? $name : 'Customer';
    }

    private function digits(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '254' . substr($digits, 1);
        }
        if (str_starts_with($digits, '254') === false && strlen($digits) === 9) {
            $digits = '254' . $digits;
        }

        return strlen($digits) >= 11 ? $digits : null;
    }
}
