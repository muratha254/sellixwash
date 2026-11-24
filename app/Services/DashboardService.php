<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function data(User $user, ?int $branchId = null): array
    {
        $company = $user->company;
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();
        if (! $user->canSwitchBranches()) {
            $branches = $branches->where('id', $user->branch_id)->values();
            $branch = $branches->first();
        } elseif ($branchId && $branches->contains('id', $branchId)) {
            $branch = $branches->firstWhere('id', $branchId);
        } else {
            $currentId = session('current_branch_id', $user->branch_id);
            $branch = $branches->firstWhere('id', $currentId) ?: $branches->first();
        }

        $now = Carbon::now(optional($company)->timezone ?: config('app.timezone'));
        $resolvedBranchId = $branch ? (int) $branch->id : null;
        $sellerId = $user->seesOwnSalesOnly() ? (int) $user->id : null;
        $canSales = $user->hasPermission('sales.view');
        $canCustomers = $user->hasPermission('customers.view');

        $received = 0.0;
        $sent = 0.0;
        $totalTrans = 0;
        $weekly = $this->emptyWeek($now);
        $topItems = [];
        $topCustomers = [];
        $dueStock = [];
        $recent = [];

        if ($canSales) {
            $totalTrans = $this->salesQuery($resolvedBranchId, $sellerId)->count();
            $totals = $this->itemQuery($resolvedBranchId, $sellerId)
                ->selectRaw('COALESCE(SUM(' . $this->receivedSql() . '), 0) as received, COALESCE(SUM(' . $this->sentSql() . '), 0) as sent')
                ->first();
            $received = (float) ($totals->received ?? 0);
            $sent = (float) ($totals->sent ?? 0);
            $weekly = $this->weekly($resolvedBranchId, $sellerId, $now);
            $topItems = $this->topItems($resolvedBranchId, $sellerId);
            $topCustomers = $this->topCustomers($resolvedBranchId, $sellerId);
            $dueStock = $this->dueStock($resolvedBranchId, $sellerId);
            $recent = $this->recent($resolvedBranchId, $sellerId);
        }

        return [
            'company' => $company,
            'branches' => $branches,
            'branch' => $branch,
            'totalTrans' => $totalTrans,
            'totalReceived' => $received,
            'totalSent' => $sent,
            'totalDue' => max(0, $received - $sent),
            'totalCustomers' => $canCustomers ? $this->customerCount(false) : 0,
            'totalHotels' => $canCustomers ? $this->customerCount(true) : 0,
            'weekly' => $weekly,
            'topItems' => $topItems,
            'topCustomers' => $topCustomers,
            'dueStock' => $dueStock,
            'recent' => $recent,
            'pipeline' => $this->pipeline($resolvedBranchId, $sellerId),
            'salesGraph' => $this->salesGraph($resolvedBranchId, $sellerId, $now),
            'salesSplit' => $this->salesSplit($resolvedBranchId, $sellerId),
            'cashFlow' => $this->cashFlow($resolvedBranchId, $now),
            'currencySymbol' => optional($company)->currency_symbol ?: 'KSh',
            'can' => [
                'sales' => $canSales,
                'customers' => $canCustomers,
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function pipeline(?int $branchId, ?int $sellerId): array
    {
        $row = $this->salesQuery($branchId, $sellerId)
            ->where('document_type', Sale::TYPE_LAUNDRY_ORDER)
            ->selectRaw("
                SUM(CASE WHEN COALESCE(laundry_status, 'received') = 'received' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN laundry_status IN ('washing', 'drying') THEN 1 ELSE 0 END) as factory,
                SUM(CASE WHEN laundry_status IN ('ironing', 'folding') THEN 1 ELSE 0 END) as ironing,
                SUM(CASE WHEN laundry_status = 'ready' THEN 1 ELSE 0 END) as ready,
                SUM(CASE WHEN laundry_status = 'collected' AND payment_status <> ? THEN 1 ELSE 0 END) as delivered_unpaid
            ", [Sale::PAYMENT_PAID])
            ->first();

        return [
            'pending' => (int) ($row->pending ?? 0),
            'factory' => (int) ($row->factory ?? 0),
            'ironing' => (int) ($row->ironing ?? 0),
            'ready' => (int) ($row->ready ?? 0),
            'delivered_unpaid' => (int) ($row->delivered_unpaid ?? 0),
        ];
    }

    /**
     * @return array<int, array{label: string, sales: float, costs: float}>
     */
    private function salesGraph(?int $branchId, ?int $sellerId, Carbon $now): array
    {
        $start = $now->copy()->subDays(13)->startOfDay();
        $end = $now->copy()->endOfDay();
        $days = [];
        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $days[$cursor->toDateString()] = [
                'label' => $cursor->format('M j'),
                'sales' => 0.0,
                'costs' => 0.0,
            ];
        }

        $sales = $this->salesQuery($branchId, $sellerId)
            ->whereBetween('sale_date', [$start, $end])
            ->get(['sale_date', 'total']);
        foreach ($sales as $sale) {
            $key = Carbon::parse($sale->sale_date)->toDateString();
            if (isset($days[$key])) {
                $days[$key]['sales'] += (float) $sale->total;
            }
        }

        $expenses = Expense::query()
            ->when($branchId, function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->get(['expense_date', 'amount']);
        foreach ($expenses as $expense) {
            $key = Carbon::parse($expense->expense_date)->toDateString();
            if (isset($days[$key])) {
                $days[$key]['costs'] += (float) $expense->amount;
            }
        }

        $purchases = PurchaseOrder::query()
            ->when($branchId, function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)
            ->whereBetween('order_date', [$start->toDateString(), $end->toDateString()])
            ->get(['order_date', 'total']);
        foreach ($purchases as $purchase) {
            $key = Carbon::parse($purchase->order_date)->toDateString();
            if (isset($days[$key])) {
                $days[$key]['costs'] += (float) $purchase->total;
            }
        }

        return array_values($days);
    }

    /**
     * @return array{delivered: float, undelivered: float, total: float}
     */
    private function salesSplit(?int $branchId, ?int $sellerId): array
    {
        $orders = $this->salesQuery($branchId, $sellerId)
            ->where('document_type', Sale::TYPE_LAUNDRY_ORDER)
            ->get(['laundry_status', 'total']);

        $delivered = 0.0;
        $undelivered = 0.0;
        foreach ($orders as $order) {
            if ($order->laundry_status === 'collected') {
                $delivered += (float) $order->total;
            } else {
                $undelivered += (float) $order->total;
            }
        }

        return [
            'delivered' => $delivered,
            'undelivered' => $undelivered,
            'total' => $delivered + $undelivered,
        ];
    }

    /**
     * @return array{cash: float, bank: float, total: float}
     */
    private function cashFlow(?int $branchId, Carbon $now): array
    {
        $start = $now->copy()->startOfMonth();
        $end = $now->copy()->endOfMonth();
        $cashMethods = ['cash'];
        $bankMethods = ['bank', 'bank_transfer', 'cheque'];

        $net = function (array $methods) use ($branchId, $start, $end): float {
            $incoming = (float) Payment::query()
                ->when($branchId, function ($query) use ($branchId) {
                    $query->where('branch_id', $branchId);
                })
                ->where('payable_type', Sale::class)
                ->whereIn('method', $methods)
                ->whereBetween('paid_at', [$start, $end])
                ->sum('amount');

            $outgoing = (float) Payment::query()
                ->when($branchId, function ($query) use ($branchId) {
                    $query->where('branch_id', $branchId);
                })
                ->where('payable_type', PurchaseOrder::class)
                ->whereIn('method', $methods)
                ->whereBetween('paid_at', [$start, $end])
                ->sum('amount');

            $expenses = (float) Expense::query()
                ->when($branchId, function ($query) use ($branchId) {
                    $query->where('branch_id', $branchId);
                })
                ->whereIn('payment_method', $methods)
                ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
                ->sum('paid_amount');

            return round($incoming - $outgoing - $expenses, 2);
        };

        $cash = $net($cashMethods);
        $bank = $net($bankMethods);

        return [
            'cash' => $cash,
            'bank' => $bank,
            'total' => round($cash + $bank, 2),
        ];
    }

    private function salesQuery(?int $branchId, ?int $sellerId): Builder
    {
        return Sale::query()
            ->where('status', Sale::STATUS_COMPLETED)
            ->when($branchId, function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })
            ->when($sellerId, function ($query) use ($sellerId) {
                $query->where('user_id', $sellerId);
            });
    }

    private function itemQuery(?int $branchId, ?int $sellerId): Builder
    {
        return SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', Sale::STATUS_COMPLETED)
            ->whereNull('sales.deleted_at')
            ->when($branchId, function ($query) use ($branchId) {
                $query->where('sales.branch_id', $branchId);
            })
            ->when($sellerId, function ($query) use ($sellerId) {
                $query->where('sales.user_id', $sellerId);
            });
    }

    private function receivedSql(): string
    {
        return "CASE
            WHEN sales.document_type = '" . Sale::TYPE_LAUNDRY_SENT . "' THEN 0
            WHEN sales.document_type = '" . Sale::TYPE_LAUNDRY_ORDER . "' THEN 0
            ELSE sale_items.quantity END";
    }

    private function sentSql(): string
    {
        return "CASE
            WHEN sales.document_type = '" . Sale::TYPE_LAUNDRY_ORDER . "' THEN 0
            WHEN sales.document_type = '" . Sale::TYPE_LAUNDRY_SENT . "' THEN sale_items.quantity
            WHEN sales.document_type = '" . Sale::TYPE_LAUNDRY_RECEIVED . "' THEN 0
            WHEN sales.payment_status = '" . Sale::PAYMENT_PAID . "' THEN sale_items.quantity
            WHEN sales.payment_status = '" . Sale::PAYMENT_PARTIAL . "' AND sales.total > 0
                THEN sale_items.quantity * (CASE WHEN (sales.paid_amount / sales.total) > 1 THEN 1 ELSE (sales.paid_amount / sales.total) END)
            ELSE 0
        END";
    }

    /**
     * @return array<int, array{label: string, received: float, sent: float}>
     */
    private function emptyWeek(Carbon $now): array
    {
        $days = [];
        for ($i = 5; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $days[] = [
                'key' => $day->toDateString(),
                'label' => $day->format('j M'),
                'received' => 0.0,
                'sent' => 0.0,
            ];
        }

        return $days;
    }

    /**
     * @return array<int, array{label: string, received: float, sent: float}>
     */
    private function weekly(?int $branchId, ?int $sellerId, Carbon $now): array
    {
        $days = $this->emptyWeek($now);
        $start = $now->copy()->subDays(5)->startOfDay();
        $rows = $this->itemQuery($branchId, $sellerId)
            ->whereBetween('sales.sale_date', [$start, $now->copy()->endOfDay()])
            ->selectRaw('sales.sale_date as sold_at, ' . $this->receivedSql() . ' as received, ' . $this->sentSql() . ' as sent')
            ->get();

        $bucket = [];
        foreach ($rows as $row) {
            $key = Carbon::parse($row->sold_at)->toDateString();
            if (! isset($bucket[$key])) {
                $bucket[$key] = ['received' => 0.0, 'sent' => 0.0];
            }
            $bucket[$key]['received'] += (float) $row->received;
            $bucket[$key]['sent'] += (float) $row->sent;
        }

        foreach ($days as $index => $day) {
            if (! isset($bucket[$day['key']])) {
                continue;
            }
            $days[$index]['received'] = $bucket[$day['key']]['received'];
            $days[$index]['sent'] = $bucket[$day['key']]['sent'];
        }

        return $days;
    }

    /**
     * @return array<int, array{label: string, received: float, percent: float, color: string}>
     */
    private function topItems(?int $branchId, ?int $sellerId): array
    {
        $colors = ['#3b82f6', '#22c55e', '#f59e0b', '#8b5cf6', '#ec4899'];
        $rows = $this->itemQuery($branchId, $sellerId)
            ->selectRaw('sale_items.name as item_name, SUM(' . $this->receivedSql() . ') as received')
            ->groupBy('sale_items.name')
            ->orderByDesc('received')
            ->limit(5)
            ->get();
        $total = (float) $rows->sum('received');

        return $rows->values()->map(function ($row, $index) use ($colors, $total) {
            $received = (float) $row->received;

            return [
                'label' => (string) $row->item_name,
                'received' => $received,
                'percent' => $total > 0 ? round(($received / $total) * 100, 1) : 0,
                'color' => $colors[$index] ?? '#94a3b8',
            ];
        })->all();
    }

    /**
     * @return array<int, array{label: string, received: float, sent: float}>
     */
    private function topCustomers(?int $branchId, ?int $sellerId): array
    {
        return $this->itemQuery($branchId, $sellerId)
            ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
            ->selectRaw("COALESCE(customers.name, 'Walk-in') as customer_name, SUM(" . $this->receivedSql() . ") as received, SUM(" . $this->sentSql() . ") as sent")
            ->groupBy('sales.customer_id', 'customers.name')
            ->orderByDesc('received')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                return [
                    'label' => (string) $row->customer_name,
                    'received' => (float) $row->received,
                    'sent' => (float) $row->sent,
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{name: string, received: float, sent: float, due: float}>
     */
    private function dueStock(?int $branchId, ?int $sellerId): array
    {
        $received = $this->receivedSql();
        $sent = $this->sentSql();

        return $this->itemQuery($branchId, $sellerId)
            ->selectRaw('sale_items.name as item_name, SUM(' . $received . ') as received, SUM(' . $sent . ') as sent')
            ->groupBy('sale_items.name')
            ->havingRaw('SUM(' . $received . ') - SUM(' . $sent . ') > 0.049')
            ->orderByRaw('SUM(' . $received . ') - SUM(' . $sent . ') DESC')
            ->limit(8)
            ->get()
            ->map(function ($row) {
                $received = (float) $row->received;
                $sentQty = (float) $row->sent;

                return [
                    'name' => (string) $row->item_name,
                    'received' => $received,
                    'sent' => $sentQty,
                    'due' => max(0, $received - $sentQty),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{number: string, customer: string, item: string, received: float, sent: float}>
     */
    private function recent(?int $branchId, ?int $sellerId): array
    {
        return $this->itemQuery($branchId, $sellerId)
            ->leftJoin('customers', 'customers.id', '=', 'sales.customer_id')
            ->selectRaw("sales.number, sales.invoice_number, sales.receipt_number, COALESCE(customers.name, 'Walk-in') as customer_name, sale_items.name as item_name, " . $this->receivedSql() . ' as received, ' . $this->sentSql() . ' as sent')
            ->orderByDesc('sales.sale_date')
            ->orderByDesc('sale_items.id')
            ->limit(8)
            ->get()
            ->map(function ($row) {
                $number = $row->invoice_number ?: $row->receipt_number ?: $row->number;

                return [
                    'number' => (string) $number,
                    'customer' => (string) $row->customer_name,
                    'item' => (string) $row->item_name,
                    'received' => (float) $row->received,
                    'sent' => (float) $row->sent,
                ];
            })
            ->all();
    }

    private function customerCount(bool $hotelsOnly): int
    {
        return Customer::query()
            ->where('is_active', true)
            ->where('is_walk_in', false)
            ->when($hotelsOnly, function ($query) {
                $query->where(function ($inner) {
                    $inner->where('name', 'like', '%hotel%')
                        ->orWhereHas('category', function ($category) {
                            $category->where('name', 'like', '%hotel%');
                        });
                });
            })
            ->count();
    }
}
