<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Http\Request;
use PDF;

class TransactionReportController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePermission('sales.view');
        $filters = $this->filters($request);
        $filtered = $request->boolean('filtered');
        $rows = $filtered ? $this->rows($filters) : collect();

        return view('transactions.report', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'transactions.report',
            'filters' => $filters,
            'filtered' => $filtered,
            'rows' => $rows,
            'customers' => $this->customers(),
            'received' => (int) $rows->sum('received'),
            'sent' => (int) $rows->sum('sent'),
        ]));
    }

    public function pdf(Request $request)
    {
        $this->authorizePermission('sales.view');
        $filters = $this->filters($request);
        $rows = $this->rows($filters);
        $pdf = PDF::loadView('transactions.report-pdf', [
            'filters' => $filters,
            'rows' => $rows,
            'received' => (int) $rows->sum('received'),
            'sent' => (int) $rows->sum('sent'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('transaction-report.pdf');
    }

    private function filters(Request $request): array
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $type = $request->input('type', 'all');
        if (! in_array($type, ['all', 'received', 'sent'], true)) {
            $type = 'all';
        }

        return [
            'from' => $from,
            'to' => $to,
            'customer_id' => $request->input('customer_id') ?: '',
            'type' => $type,
        ];
    }

    private function customers()
    {
        return Customer::query()
            ->where('is_walk_in', false)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    private function rows(array $filters)
    {
        $types = [Sale::TYPE_LAUNDRY_RECEIVED, Sale::TYPE_LAUNDRY_SENT];
        if ($filters['type'] === 'received') {
            $types = [Sale::TYPE_LAUNDRY_RECEIVED];
        } elseif ($filters['type'] === 'sent') {
            $types = [Sale::TYPE_LAUNDRY_SENT];
        }

        return Sale::query()
            ->with(['customer', 'items'])
            ->whereIn('document_type', $types)
            ->whereDate('sale_date', '>=', $filters['from'])
            ->whereDate('sale_date', '<=', $filters['to'])
            ->when($filters['customer_id'], function ($query) use ($filters) {
                $query->where('customer_id', $filters['customer_id']);
            })
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get()
            ->flatMap(function (Sale $sale) {
                $isSent = $sale->document_type === Sale::TYPE_LAUNDRY_SENT;
                $items = $sale->items->isEmpty() ? collect([null]) : $sale->items;

                return $items->map(function ($item) use ($sale, $isSent) {
                    $qty = $item ? (int) round((float) $item->quantity) : 0;

                    return [
                        'id' => $sale->id,
                        'date' => optional($sale->sale_date)->format('d-M-y'),
                        'code' => $sale->customer ? $sale->customer->displayCode() : '—',
                        'customer' => optional($sale->customer)->name ?: '—',
                        'item' => optional($item)->name ?: '—',
                        'received' => $isSent ? 0 : $qty,
                        'sent' => $isSent ? $qty : 0,
                    ];
                });
            })
            ->values();
    }
}
