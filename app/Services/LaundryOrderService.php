<?php

namespace App\Services;

use App\Models\LaundryService;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaundryOrderService
{
    public function __construct(
        private DocumentNumberService $numbers,
        private AccountingPoster $accounting
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function place(array $data, int $branchId, int $userId): Sale
    {
        $token = trim((string) ($data['client_token'] ?? ''));
        if ($token !== '') {
            $existing = Sale::query()->where('client_token', $token)->first();
            if ($existing) {
                return $existing;
            }
        }

        try {
            return DB::transaction(function () use ($data, $branchId, $userId, $token) {
                if ($token !== '') {
                    $existing = Sale::query()->where('client_token', $token)->lockForUpdate()->first();
                    if ($existing) {
                        return $existing;
                    }
                }

                $lines = $this->lines($data['lines'] ?? []);
                $subtotal = round(collect($lines)->sum('line_total'), 2);
                $discount = min($subtotal, round((float) ($data['discount'] ?? 0), 2));
                $total = round(max(0, $subtotal - $discount), 2);
                $paid = $this->paidAmount($data, $total);

                $sale = Sale::query()->create([
                    'company_id' => auth()->user()->company_id,
                    'branch_id' => $branchId,
                    'customer_id' => $data['customer_id'],
                    'user_id' => $data['staff_id'] ?? $userId,
                    'document_type' => Sale::TYPE_LAUNDRY_ORDER,
                    'number' => $this->numbers->next((int) auth()->user()->company_id, 'laundry_order'),
                    'sale_date' => now(),
                    'due_date' => $data['delivery_date'] ?? null,
                    'status' => Sale::STATUS_COMPLETED,
                    'payment_status' => $this->paymentStatus($paid, $total),
                    'subtotal' => $subtotal,
                    'discount_amount' => $discount,
                    'tax_amount' => 0,
                    'total' => $total,
                    'paid_amount' => $paid,
                    'balance' => round(max(0, $total - $paid), 2),
                    'laundry_status' => 'received',
                    'client_token' => $token !== '' ? $token : null,
                    'notes' => $this->notes($data),
                ]);

                foreach ($lines as $line) {
                    SaleItem::query()->create([
                        'company_id' => $sale->company_id,
                        'sale_id' => $sale->id,
                        'laundry_service_id' => $line['service_id'],
                        'laundry_service_rate_id' => $line['rate_id'],
                        'product_variant_id' => 0,
                        'name' => $line['name'],
                        'size' => $line['size'],
                        'pricing_method' => $line['method'],
                        'service_section' => $line['section'],
                        'measure' => $line['measure'],
                        'measure_unit' => $line['unit'],
                        'quantity' => $line['measure'],
                        'quantity_base' => $line['measure'],
                        'unit_factor' => 1,
                        'unit_price' => $line['unit_price'],
                        'cost_price' => 0,
                        'line_total' => $line['line_total'],
                    ]);
                }

                if ($paid > 0) {
                    Payment::query()->create([
                        'company_id' => $sale->company_id,
                        'branch_id' => $sale->branch_id,
                        'user_id' => $userId,
                        'customer_id' => $sale->customer_id,
                        'number' => $this->numbers->next((int) $sale->company_id, 'payment'),
                        'payable_type' => Sale::class,
                        'payable_id' => $sale->id,
                        'method' => $data['payment_method'] ?: Payment::METHOD_CASH,
                        'amount' => $paid,
                        'paid_at' => now(),
                        'notes' => 'Received with laundry order',
                    ]);
                }

                $sale->load(['items', 'payments']);
                $this->accounting->postSale($sale);

                return $sale;
            });
        } catch (QueryException $exception) {
            if ($token !== '') {
                $existing = Sale::query()->where('client_token', $token)->first();
                if ($existing) {
                    return $existing;
                }
            }

            throw $exception;
        }
    }

    public function takePayment(Sale $sale, float $amount, string $method, int $userId, ?string $notes = null, ?string $paidAt = null): Payment
    {
        $amount = round($amount, 2);
        $balance = round((float) $sale->balance, 2);
        if ($amount <= 0 || $amount - $balance > 0.009) {
            throw ValidationException::withMessages([
                'amount' => 'Enter an amount up to the balance of ' . number_format($balance, 2) . '.',
            ]);
        }

        $note = trim((string) $notes);
        $when = $paidAt ? \Carbon\Carbon::parse($paidAt) : now();

        return DB::transaction(function () use ($sale, $amount, $method, $userId, $note, $when) {
            $payment = Payment::query()->create([
                'company_id' => $sale->company_id,
                'branch_id' => $sale->branch_id,
                'user_id' => $userId,
                'customer_id' => $sale->customer_id,
                'number' => $this->numbers->next((int) $sale->company_id, 'payment'),
                'payable_type' => Sale::class,
                'payable_id' => $sale->id,
                'method' => $method,
                'amount' => $amount,
                'paid_at' => $when,
                'notes' => $note !== '' ? $note : 'Laundry collection payment',
            ]);

            $paid = round((float) $sale->paid_amount + $amount, 2);
            $total = round((float) $sale->total, 2);
            $sale->update([
                'paid_amount' => $paid,
                'balance' => round(max(0, $total - $paid), 2),
                'payment_status' => $this->paymentStatus($paid, $total),
            ]);

            $this->accounting->postSalePayment($sale->fresh(), $payment);

            return $payment;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function revise(Sale $sale, array $data): Sale
    {
        abort_unless($sale->document_type === Sale::TYPE_LAUNDRY_ORDER, 404);

        return DB::transaction(function () use ($sale, $data) {
            $sale->load('items', 'payments');
            $lines = $this->lines($data['lines'] ?? [], $sale);
            $subtotal = round(collect($lines)->sum('line_total'), 2);
            $discount = min($subtotal, round((float) ($data['discount'] ?? 0), 2));
            $total = round(max(0, $subtotal - $discount), 2);
            $paid = round((float) $sale->payments->sum('amount'), 2);

            if ($paid - $total > 0.009) {
                throw ValidationException::withMessages([
                    'lines' => 'The new total is less than the ' . number_format($paid, 2) . ' already paid.',
                ]);
            }

            $sale->items()->delete();
            foreach ($lines as $line) {
                SaleItem::query()->create([
                    'company_id' => $sale->company_id,
                    'sale_id' => $sale->id,
                    'laundry_service_id' => $line['service_id'],
                    'laundry_service_rate_id' => $line['rate_id'],
                    'product_variant_id' => 0,
                    'name' => $line['name'],
                    'size' => $line['size'],
                    'pricing_method' => $line['method'],
                    'service_section' => $line['section'],
                    'measure' => $line['measure'],
                    'measure_unit' => $line['unit'],
                    'quantity' => $line['measure'],
                    'quantity_base' => $line['measure'],
                    'unit_factor' => 1,
                    'unit_price' => $line['unit_price'],
                    'cost_price' => 0,
                    'line_total' => $line['line_total'],
                ]);
            }

            $sale->update([
                'customer_id' => $data['customer_id'],
                'user_id' => $data['staff_id'] ?? $sale->user_id,
                'due_date' => $data['delivery_date'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => 0,
                'total' => $total,
                'paid_amount' => $paid,
                'balance' => round(max(0, $total - $paid), 2),
                'payment_status' => $this->paymentStatus($paid, $total),
                'notes' => $this->notes($data),
            ]);
            $sale->payments()->update(['customer_id' => $data['customer_id']]);

            $entry = $this->accounting->findExisting($sale, 'sale_complete');
            if ($entry && ! $entry->trashed()) {
                $entry->delete();
            }

            $sale->load(['items', 'payments']);
            $this->accounting->postSale($sale);

            return $sale;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function lines(array $rows, ?Sale $sale = null): array
    {
        if ($rows === []) {
            throw ValidationException::withMessages([
                'lines' => 'Add at least one service.',
            ]);
        }

        $ids = collect($rows)->pluck('service_id')->filter()->map(function ($id) {
            return (int) $id;
        })->unique()->values();

        $services = LaundryService::query()
            ->with('rates')
            ->when($sale, function ($query) {
                $query->withTrashed();
            }, function ($query) {
                $query->where('is_active', true);
            })
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        if ($services->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'lines' => 'Choose an active service.',
            ]);
        }

        $snapshots = [];
        if ($sale) {
            foreach ($sale->items as $item) {
                $snapshots[$item->laundry_service_id . '-' . ($item->laundry_service_rate_id ?: 0)] = $item;
            }
        }

        $lines = [];
        $fixed = [];
        foreach ($rows as $row) {
            $service = $services->get((int) $row['service_id']);
            $rateId = ! empty($row['rate_id']) ? (int) $row['rate_id'] : null;
            $entered = round((float) ($row['quantity'] ?? 0), 3);

            if ($service->pricing_method === LaundryService::METHOD_FIXED) {
                if (isset($fixed[$service->id])) {
                    throw ValidationException::withMessages([
                        'lines' => $service->name . ' is charged once per order.',
                    ]);
                }
                $fixed[$service->id] = true;
                $snapshot = $snapshots[$service->id . '-0'] ?? null;
                $price = $snapshot ? (float) $snapshot->unit_price : round((float) $service->price, 2);
                $lines[] = [
                    'service_id' => $service->id,
                    'rate_id' => null,
                    'name' => $snapshot ? $snapshot->name : $service->name,
                    'size' => null,
                    'method' => $service->pricing_method,
                    'section' => $service->section,
                    'measure' => 1,
                    'unit' => 'order',
                    'unit_price' => $price,
                    'line_total' => round($price, 2),
                ];
                continue;
            }

            [$price, $name, $rate] = $this->resolvePrice($service, $rateId);
            $snapshotKey = $service->id . '-' . ($rate ? $rate->id : ($rateId ?: 0));
            if (isset($snapshots[$snapshotKey])) {
                $price = (float) $snapshots[$snapshotKey]->unit_price;
                $name = $snapshots[$snapshotKey]->name;
            }

            if ($service->pricing_method === LaundryService::METHOD_KG) {
                if ($entered <= 0) {
                    throw ValidationException::withMessages([
                        'lines' => 'Enter the weight for ' . $service->name . '.',
                    ]);
                }
                $minimum = $service->min_billable_weight !== null ? (float) $service->min_billable_weight : 0;
                $measure = $minimum > 0 ? max($entered, $minimum) : $entered;
                $unit = 'kg';
            } else {
                $measure = max(1, (int) round($entered));
                $unit = 'pcs';
            }

            $measure = round((float) $measure, 3);
            $price = round((float) $price, 2);
            $lines[] = [
                'service_id' => $service->id,
                'rate_id' => $rate ? $rate->id : null,
                'name' => $name,
                'size' => $rate ? $rate->name : null,
                'method' => $service->pricing_method,
                'section' => $service->section,
                'measure' => $measure,
                'unit' => $unit,
                'unit_price' => $price,
                'line_total' => round($measure * $price, 2),
            ];
        }

        return $lines;
    }

    /**
     * @return array{0: float, 1: string, 2: ?\App\Models\LaundryServiceRate}
     */
    private function resolvePrice(LaundryService $service, ?int $rateId): array
    {
        $rates = $service->rates->where('is_active', true)->values();
        if ($service->pricing_method !== LaundryService::METHOD_FIXED && $rates->isNotEmpty()) {
            $rate = $rates->firstWhere('id', $rateId);
            if (! $rate) {
                throw ValidationException::withMessages([
                    'lines' => 'Choose a size for ' . $service->name . '.',
                ]);
            }

            return [(float) $rate->price, $service->name . ' - ' . $rate->name, $rate];
        }

        return [(float) $service->price, $service->name, null];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function paidAmount(array $data, float $total): float
    {
        $mode = $data['payment_mode'] ?? 'unpaid';
        if ($mode === 'full') {
            return $total;
        }
        if ($mode !== 'partial') {
            return 0.0;
        }

        $amount = round((float) ($data['payment_amount'] ?? 0), 2);
        if ($amount <= 0 || $amount - $total > 0.009) {
            throw ValidationException::withMessages([
                'payment_amount' => 'A partial payment must be greater than zero and not more than the total.',
            ]);
        }

        return $amount;
    }

    private function paymentStatus(float $paid, float $total): string
    {
        if ($paid <= 0) {
            return Sale::PAYMENT_UNPAID;
        }
        if ($total - $paid <= 0.009) {
            return Sale::PAYMENT_PAID;
        }

        return Sale::PAYMENT_PARTIAL;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function notes(array $data): ?string
    {
        $parts = array_filter([
            trim((string) ($data['garment_name'] ?? '')) !== '' ? 'Name: ' . trim($data['garment_name']) : null,
            trim((string) ($data['shelf'] ?? '')) !== '' ? 'Shelf: ' . trim($data['shelf']) : null,
            trim((string) ($data['note'] ?? '')) !== '' ? 'Note: ' . trim($data['note']) : null,
            trim((string) ($data['instructions'] ?? '')) !== '' ? 'Instructions: ' . trim($data['instructions']) : null,
        ]);

        return $parts ? implode("\n", $parts) : null;
    }
}
