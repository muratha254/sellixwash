<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerNotification;
use App\Models\Sale;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

class CustomerPortalService
{
    public function customer(): ?Customer
    {
        $id = (int) session('portal_customer_id', 0);
        if ($id < 1) {
            return null;
        }

        $customer = $this->accounts()
            ->where('is_active', true)
            ->find($id);
        $companyId = (int) session('portal_company_id', 0);
        if ($customer && $companyId > 0 && (int) $customer->company_id !== $companyId) {
            session()->forget('portal_customer_id');

            return null;
        }

        return $customer;
    }

    public function resolveCompany(?string $slug = null): ?Company
    {
        if ($slug !== null && $slug !== '') {
            return Company::query()->where('slug', $slug)->where('is_active', true)->first();
        }

        $sessionId = (int) session('portal_company_id', 0);
        if ($sessionId > 0) {
            $company = Company::query()->where('is_active', true)->find($sessionId);
            if ($company) {
                return $company;
            }
        }

        $companies = Company::query()->where('is_active', true)->limit(2)->get();

        return $companies->count() === 1 ? $companies->first() : null;
    }

    public function rememberCompany(Company $company): void
    {
        session(['portal_company_id' => $company->id]);
    }

    public function attempt(string $phone, string $pin, ?int $companyId = null): ?Customer
    {
        $matches = $this->pinMatches($phone, $pin, $companyId);
        if ($matches->isEmpty()) {
            return null;
        }
        if (! $companyId && $matches->pluck('company_id')->unique()->count() !== 1) {
            return null;
        }

        return $matches->first();
    }

    public function findByPhone(int $companyId, string $phone): ?Customer
    {
        $tail = $this->phoneKey($phone);
        if ($tail === '') {
            return null;
        }

        return $this->accounts()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where(function ($query) use ($tail) {
                $query->where('phone', 'like', '%' . $tail)
                    ->orWhere('mobile', 'like', '%' . $tail);
            })
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->first(function (Customer $customer) use ($tail) {
                return $this->phoneKey((string) ($customer->mobile ?: $customer->phone)) === $tail;
            });
    }

    public function openAccount(Company $company, string $name, string $phone, string $pin): Customer
    {
        $existing = $this->findByPhone($company->id, $phone);
        $branchId = Branch::query()
            ->withoutGlobalScope('company')
            ->withoutGlobalScope('branch')
            ->where('company_id', $company->id)
            ->orderByDesc('is_default')
            ->value('id');

        if ($existing) {
            $existing->name = mb_strtoupper(trim($name));
            $existing->portal_pin = Hash::make($pin);
            $existing->is_walk_in = false;
            $existing->is_active = true;
            if (! $existing->branch_id) {
                $existing->branch_id = $branchId;
            }
            $existing->save();

            return $existing;
        }

        return Customer::query()->create([
            'company_id' => $company->id,
            'branch_id' => $branchId,
            'type' => Customer::TYPE_REGULAR,
            'name' => mb_strtoupper(trim($name)),
            'phone' => trim($phone),
            'mobile' => trim($phone),
            'is_walk_in' => false,
            'is_active' => true,
            'portal_pin' => Hash::make($pin),
        ]);
    }

    public function phoneIsShared(string $phone): bool
    {
        $tail = $this->phoneKey($phone);
        if ($tail === '') {
            return false;
        }

        return $this->accounts()
            ->where('is_active', true)
            ->whereNotNull('portal_pin')
            ->where(function ($query) use ($tail) {
                $query->where('phone', 'like', '%' . $tail)
                    ->orWhere('mobile', 'like', '%' . $tail);
            })
            ->get()
            ->filter(function (Customer $customer) use ($tail) {
                return $this->phoneKey((string) ($customer->mobile ?: $customer->phone)) === $tail;
            })
            ->pluck('company_id')
            ->unique()
            ->count() > 1;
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

    private function pinMatches(string $phone, string $pin, ?int $companyId): Collection
    {
        $tail = $this->phoneKey($phone);
        if ($tail === '' || ! preg_match('/^\d{4}$/', $pin)) {
            return collect();
        }

        $query = $this->accounts()
            ->where('is_active', true)
            ->whereNotNull('portal_pin')
            ->where(function ($query) use ($tail) {
                $query->where('phone', 'like', '%' . $tail)
                    ->orWhere('mobile', 'like', '%' . $tail);
            });
        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        return $query->orderByDesc('id')->limit(20)->get()->filter(function (Customer $customer) use ($tail, $pin) {
            $stored = $this->phoneKey((string) ($customer->mobile ?: $customer->phone));

            return $stored === $tail && Hash::check($pin, (string) $customer->portal_pin);
        })->values();
    }

    private function accounts()
    {
        return Customer::query()
            ->withoutGlobalScope('company')
            ->withoutGlobalScope('branch')
            ->where('is_walk_in', false);
    }
}
