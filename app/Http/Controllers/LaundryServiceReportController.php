<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Support\LaundryCatalog;
use Illuminate\Http\Request;
use PDF;

class LaundryServiceReportController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePermission('reports.view');
        $filters = $this->filters($request);
        $report = $this->report($filters);

        return view('laundry.reports.services', array_merge(fleet_shared_view_data(), $report, [
            'activeMenu' => 'reports.services',
            'filters' => $filters,
            'sections' => LaundryCatalog::SECTIONS,
            'currencySymbol' => optional(auth()->user()->company)->currency_symbol ?: 'KSh',
        ]));
    }

    public function pdf(Request $request)
    {
        $this->authorizePermission('reports.view');
        $filters = $this->filters($request);
        $pdf = PDF::loadView('laundry.reports.services-pdf', array_merge($this->report($filters), [
            'filters' => $filters,
            'currencySymbol' => optional(auth()->user()->company)->currency_symbol ?: 'KSh',
        ]))->setPaper('a4', 'portrait');

        return $pdf->download('service-report.pdf');
    }

    private function filters(Request $request): array
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $section = $request->input('section', '');
        if ($section !== '' && ! array_key_exists($section, LaundryCatalog::SECTIONS)) {
            $section = '';
        }

        return compact('from', 'to', 'section');
    }

    /**
     * @param  array{from: string, to: string, section: string}  $filters
     * @return array<string, mixed>
     */
    private function report(array $filters): array
    {
        $branchId = $this->currentBranchId();
        $items = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.document_type', Sale::TYPE_LAUNDRY_ORDER)
            ->when($branchId, function ($query) use ($branchId) {
                $query->where('sales.branch_id', $branchId);
            })
            ->where('sales.status', Sale::STATUS_COMPLETED)
            ->whereNull('sales.deleted_at')
            ->whereDate('sales.sale_date', '>=', $filters['from'])
            ->whereDate('sales.sale_date', '<=', $filters['to'])
            ->when($filters['section'] !== '', function ($query) use ($filters) {
                $query->where('sale_items.service_section', $filters['section']);
            })
            ->get([
                'sale_items.name',
                'sale_items.service_section',
                'sale_items.pricing_method',
                'sale_items.measure',
                'sale_items.measure_unit',
                'sale_items.line_total',
            ]);

        $bySection = [];
        foreach (LaundryCatalog::SECTIONS as $key => $label) {
            $bySection[$key] = ['key' => $key, 'label' => $label, 'revenue' => 0.0];
        }
        $services = [];
        $kg = 0.0;
        $pieces = 0.0;
        foreach ($items as $item) {
            $section = (string) $item->service_section;
            $revenue = (float) $item->line_total;
            if (isset($bySection[$section])) {
                $bySection[$section]['revenue'] += $revenue;
            }
            if ($item->measure_unit === 'kg') {
                $kg += (float) $item->measure;
            }
            if ($item->measure_unit === 'pcs') {
                $pieces += (float) $item->measure;
            }
            $name = (string) $item->name;
            if (! isset($services[$name])) {
                $services[$name] = [
                    'name' => $name,
                    'section' => LaundryCatalog::sectionLabel($section),
                    'method' => LaundryCatalog::methodLabel((string) $item->pricing_method),
                    'revenue' => 0.0,
                    'kg' => 0.0,
                    'pieces' => 0.0,
                    'count' => 0,
                ];
            }
            $services[$name]['revenue'] += $revenue;
            $services[$name]['count']++;
            if ($item->measure_unit === 'kg') {
                $services[$name]['kg'] += (float) $item->measure;
            }
            if ($item->measure_unit === 'pcs') {
                $services[$name]['pieces'] += (float) $item->measure;
            }
        }

        $services = collect($services)->sortByDesc('revenue')->values();
        $outstanding = Sale::query()
            ->with('customer')
            ->where('document_type', Sale::TYPE_LAUNDRY_ORDER)
            ->where('status', Sale::STATUS_COMPLETED)
            ->where('balance', '>', 0)
            ->whereDate('sale_date', '>=', $filters['from'])
            ->whereDate('sale_date', '<=', $filters['to'])
            ->orderByDesc('id')
            ->get();

        return [
            'sectionTotals' => $bySection,
            'services' => $services,
            'kilograms' => round($kg, 3),
            'pieces' => round($pieces, 3),
            'revenue' => round((float) $items->sum('line_total'), 2),
            'outstanding' => $outstanding,
            'outstandingTotal' => round((float) $outstanding->sum('balance'), 2),
        ];
    }
}
