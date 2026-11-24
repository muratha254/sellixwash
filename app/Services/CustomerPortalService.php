<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerNotification;
use App\Models\Sale;
use Illuminate\Support\Facades\Hash;

class CustomerPortalService
{
    public function customer(): ?Customer
    {
        $id = (int) session('portal_customer_id', 0);
        if ($id < 1) {
            return null;
        }

        return $this->accounts()
            ->where('is_active', true)
            ->find($id);
    }

    public function attempt(string $phone, string $pin): ?Customer
    {
        $tail = $this->phoneKey($phone);
        if ($tail === '' || ! preg_match('/^\d{4}$/', $pin)) {
            return null;
        }

        $customers = $this->accounts()
            ->where('is_active', true)
            ->whereNotNull('portal_pin')
            ->where(function ($query) use ($tail) {
                $query->where('phone', 'like', '%' . $tail)
                    ->orWhere('mobile', 'like', '%' . $tail);
            })
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        foreach ($customers as $customer) {
            $stored = $this->phoneKey((string) ($customer->mobile ?: $customer->phone));
            if ($stored !== $tail) {
                continue;
            }
            if (Hash::check($pin, (string) $customer->portal_pin)) {
                return $customer;
            }
        }

        return null;
    }

    public function notifyReady(Sale $sale): void
    {
        $sale->loadMissing('customer');
        $customer = $sale->customer;
        if (! $customer || $customer->is_walk_in) {
            return;
        }

        $number = (string) ($sale->number ?: $sale->id);
        CustomerNotification::query()->withoutGlobalScope('company')->create([
            'company_id' => $sale->company_id,
            'customer_id' => $customer->id,
            'sale_id' => $sale->id,
            'title' => 'Ready for delivery',
            'body' => 'Order ' . $number . ' is ready for delivery.',
        ]);
    }

    public function phoneKey(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits !== '' && $digits[0] === '0') {
            $digits = substr($digits, 1);
        }
        if (strpos($digits, '254') === 0 && strlen($digits) > 9) {
            $digits = substr($digits, 3);
        }

        return strlen($digits) > 9 ? substr($digits, -9) : $digits;
    }

    private function accounts()
    {
        return Customer::query()
            ->withoutGlobalScope('company')
            ->withoutGlobalScope('branch')
            ->where('is_walk_in', false);
    }
}
