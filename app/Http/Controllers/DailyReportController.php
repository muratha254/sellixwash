<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Http\Request;
use PDF;

class DailyReportController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePermission('reports.view');
        $filters = $this->filters($request);
        $rows = $this->rows($filters);

        return view('reports.daily', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'daily-report',
            'filters' => $filters,
            'rows' => $rows,
            'customers' => $this->customers(),
        ]));
    }

    public function pdf(Request $request)
    {
        $this->authorizePermission('reports.view');
        $filters = $this->filters($request);
        $pdf = PDF::loadView('reports.daily-pdf', [
            'filters' => $filters,
            'rows' => $this->rows($filters),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('daily-report.pdf');
    }

    private function filters(Request $request): array
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from,
            'to' => $to,
            'customer_id' => $request->input('customer_id') ?: '',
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
        $sales = Sale::query()
            ->with('items')
            ->whereIn('document_type', [Sale::TYPE_LAUNDRY_RECEIVED, Sale::TYPE_LAUNDRY_SENT])
            ->whereDate('sale_date', '>=', $filters['from'])
            ->whereDate('sale_date', '<=', $filters['to'])
            ->when($filters['customer_id'], function ($query) use ($filters) {
                $query->where('customer_id', $filters['customer_id']);
            })
            ->get();

        $items = [];
        foreach ($sales as $sale) {
            $sent = $sale->document_type === Sale::TYPE_LAUNDRY_SENT;
            foreach ($sale->items as $item) {
                $name = (string) $item->name;
                if (! isset($items[$name])) {
                    $items[$name] = ['item' => $name, 'received' => 0, 'sent' => 0];
                }
                $qty = (int) round((float) $item->quantity);
                if ($sent) {
                    $items[$name]['sent'] += $qty;
                } else {
                    $items[$name]['received'] += $qty;
                }
            }
        }

        return collect($items)
            ->map(function (array $row) {
                $due = max(0, $row['received'] - $row['sent']);
                $row['due'] = $due;
                $row['status'] = $due > 0 ? 'Pending' : 'Cleared';

                return $row;
            })
            ->sortBy('item', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
