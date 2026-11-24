<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use App\Services\DocumentNumberService;
use App\Services\AccountingPoster;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePermission('expenses.view');
        $this->ensureCategories();

        $user = auth()->user();
        $tab = $request->query('tab') === 'categories' ? 'categories' : 'list';
        $category = (int) $request->query('category', 0);
        $month = trim((string) $request->query('month', ''));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = '';
        }
        $from = $this->dateQuery($request->query('from'));
        $to = $this->dateQuery($request->query('to'));
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        $sort = $request->query('sort') === 'asc' ? 'asc' : 'desc';
        $search = trim((string) $request->query('q', ''));
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();
        $store = (int) $request->query('store', 0);
        if (! $user->canSwitchBranches() || ! $branches->contains('id', $store)) {
            $store = 0;
        }

        $query = Expense::query()
            ->with(['category', 'user', 'branch', 'vendor'])
            ->when($store > 0, function ($query) use ($store) {
                $query->where('branch_id', $store);
            })
            ->when($category > 0, function ($query) use ($category) {
                $query->where('expense_category_id', $category);
            })
            ->when($from !== '' || $to !== '', function ($query) use ($from, $to) {
                $query->when($from !== '', function ($inner) use ($from) {
                    $inner->whereDate('expense_date', '>=', $from);
                })->when($to !== '', function ($inner) use ($to) {
                    $inner->whereDate('expense_date', '<=', $to);
                });
            }, function ($query) use ($month) {
                if ($month === '') {
                    return;
                }
                $start = $month . '-01';
                $query->whereDate('expense_date', '>=', $start)
                    ->whereDate('expense_date', '<=', \Carbon\Carbon::parse($start)->endOfMonth()->toDateString());
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('description', 'like', '%' . $search . '%')
                        ->orWhere('notes', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('expense_date', $sort)
            ->orderBy('id', $sort);

        if ($request->query('export') === 'csv') {
            return $this->csv($query->get());
        }

        $expenses = $query->get();
        $partialExpenses = $expenses->where('status', Expense::STATUS_PARTIAL);

        return view('expenses.index', array_merge(fleet_shared_view_data(), [
            'activeMenu' => 'expenses.index',
            'expenses' => $expenses,
            'categories' => ExpenseCategory::query()->orderBy('name')->get(),
            'tab' => $tab,
            'category' => $category,
            'month' => $month,
            'from' => $from,
            'to' => $to,
            'sort' => $sort,
            'search' => $search,
            'store' => $store,
            'branches' => $branches,
            'canSwitch' => $user->canSwitchBranches(),
            'branchName' => optional(Branch::query()->find($this->currentBranchId()))->name ?: 'Store',
            'total' => round((float) $expenses->sum('amount'), 2),
            'paidTotal' => round((float) $expenses->where('status', Expense::STATUS_PAID)->sum('amount'), 2),
            'partialTotal' => round((float) $partialExpenses->sum('amount'), 2),
            'partialPaid' => round((float) $partialExpenses->sum('paid_amount'), 2),
            'unpaidTotal' => round((float) $expenses->where('status', Expense::STATUS_UNPAID)->sum(function ($row) {
                return max(0, (float) $row->amount - (float) $row->paid_amount);
            }), 2),
            'methods' => config('sellix.payment_methods', []),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'currencySymbol' => optional($user->company)->currency_symbol ?: 'KSh',
            'canCreate' => $user->hasPermission('expenses.create'),
            'canUpdate' => $user->hasPermission('expenses.update'),
            'canDelete' => $user->hasPermission('expenses.delete'),
        ]));
    }

    public function create(Request $request)
    {
        $this->authorizePermission('expenses.create');

        $this->ensureCategories();

        $type = $request->input('type', Expense::TYPE_DIRECT);
        if (! in_array($type, [Expense::TYPE_DIRECT, Expense::TYPE_BILL], true)) {
            $type = Expense::TYPE_DIRECT;
        }

        return view('expenses.form', array_merge(fleet_shared_view_data(), $this->formData(new Expense([
            'expense_date' => now()->toDateString(),
            'entry_type' => $type,
            'vat_type' => Expense::VAT_EXEMPT,
            'amount' => null,
            'paid_amount' => 0,
            'status' => $type === Expense::TYPE_BILL ? Expense::STATUS_UNPAID : Expense::STATUS_PAID,
        ]))));
    }

    public function store(Request $request, DocumentNumberService $numbers, AccountingPoster $accounting, AuditLogger $audit)
    {
        $this->authorizePermission('expenses.create');

        $data = $this->validated($request);
        $data['company_id'] = auth()->user()->company_id;
        $data['branch_id'] = $this->currentBranchId();
        if ($request->filled('branch_id') && auth()->user()->canSwitchBranches()) {
            $branch = Branch::query()->whereKey($request->input('branch_id'))->first();
            if ($branch) {
                $data['branch_id'] = $branch->id;
            }
        }
        $data['user_id'] = auth()->id();
        $data['number'] = $numbers->next((int) $data['company_id'], 'expense');
        $data['attachment_path'] = $this->storeAttachment($request);

        DB::transaction(function () use ($data, $accounting, $audit) {
            $expense = Expense::query()->create($data);
            if (($expense->status ?? null) === Expense::STATUS_PAID || (float) $expense->paid_amount >= (float) $expense->amount) {
                $accounting->postExpense($expense);
            }
            $audit->record('create', 'expenses', $expense, null, $expense->only(['number', 'amount', 'status', 'payment_method']));
        });

        return redirect()->route('expenses.index')->with('success', 'Expense saved.');
    }

    public function edit(Expense $expense)
    {
        $this->authorizePermission('expenses.update');

        $this->ensureCategories();

        return view('expenses.form', array_merge(fleet_shared_view_data(), $this->formData($expense)));
    }

    public function update(Request $request, Expense $expense)
    {
        $this->authorizePermission('expenses.update');

        $data = $this->validated($request, $expense);
        $path = $this->storeAttachment($request);
        if ($path) {
            $this->deleteAttachment($expense->attachment_path);
            $data['attachment_path'] = $path;
        }

        $expense->update($data);

        return redirect()->route('expenses.index')->with('success', 'Expense updated.');
    }

    public function destroy(Expense $expense)
    {
        $this->authorizePermission('expenses.delete');

        $this->deleteAttachment($expense->attachment_path);
        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Expense deleted.');
    }

    public function pay(Expense $expense, AccountingPoster $accounting, AuditLogger $audit)
    {
        $this->authorizePermission('expenses.update');

        if ($expense->isPaid()) {
            return back()->with('error', 'This expense is already paid.');
        }

        DB::transaction(function () use ($expense, $accounting, $audit) {
            $before = $expense->only(['status', 'paid_amount']);
            $expense->update([
                'paid_amount' => $expense->amount,
                'status' => Expense::STATUS_PAID,
                'paying_account' => $expense->paying_account ?: $expense->payment_method ?: 'cash',
                'payment_method' => $expense->payment_method ?: $expense->paying_account ?: 'cash',
            ]);
            $accounting->postExpense($expense->fresh());
            $audit->record('pay', 'expenses', $expense, $before, $expense->only(['status', 'paid_amount']));
        });

        return back()->with('success', 'Expense marked as paid.');
    }

    public function storeCategory(Request $request)
    {
        $this->authorizePermission('expenses.create');

        $companyId = auth()->user()->company_id;
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('expense_categories', 'name')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId);
                }),
            ],
        ]);

        $category = ExpenseCategory::query()->create([
            'company_id' => $companyId,
            'name' => $data['name'],
            'is_active' => true,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['id' => $category->id, 'name' => $category->name, 'label' => $category->name]);
        }

        return back()->with('success', 'Expense category saved.');
    }

    private function validated(Request $request, ?Expense $expense = null): array
    {
        $companyId = auth()->user()->company_id;
        $type = $request->input('entry_type', Expense::TYPE_DIRECT);
        $isBill = $type === Expense::TYPE_BILL;
        $accounts = array_keys(config('sellix.payment_methods', []));
        $choice = $request->input('payment_status');
        if (! in_array($choice, [Expense::STATUS_PAID, Expense::STATUS_PARTIAL, Expense::STATUS_UNPAID], true)) {
            $choice = null;
        }
        $requireAccount = ! $isBill && $choice !== Expense::STATUS_UNPAID;

        $data = $request->validate([
            'entry_type' => ['required', Rule::in([Expense::TYPE_DIRECT, Expense::TYPE_BILL])],
            'expense_date' => 'required|date',
            'expense_category_id' => [
                'nullable',
                Rule::exists('expense_categories', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId);
                }),
            ],
            'purpose' => 'nullable|string|max:255',
            'vendor_id' => [
                $isBill ? 'required' : 'nullable',
                Rule::exists('suppliers', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId);
                }),
            ],
            'paying_account' => [$requireAccount ? 'required' : 'nullable', Rule::in($accounts)],
            'payment_status' => ['nullable', Rule::in([Expense::STATUS_PAID, Expense::STATUS_PARTIAL, Expense::STATUS_UNPAID])],
            'paid_amount' => 'nullable|numeric|min:0',
            'amount' => 'required|numeric|min:0.01',
            'voucher_no' => 'nullable|string|max:100',
            'vat_type' => ['required', Rule::in([Expense::VAT_EXEMPT, Expense::VAT_EXCLUSIVE, Expense::VAT_INCLUSIVE])],
            'notes' => 'nullable|string|max:2000',
            'attachment' => 'nullable|file|max:5120',
        ]);

        $amount = round((float) $data['amount'], 2);
        $vatType = $data['vat_type'];
        $rate = ((float) config('sellix.default_tax_rate', 16)) / 100;
        $vatAmount = 0.0;
        if ($vatType === Expense::VAT_EXCLUSIVE) {
            $vatAmount = round($amount * $rate, 2);
        } elseif ($vatType === Expense::VAT_INCLUSIVE) {
            $vatAmount = round($amount - ($amount / (1 + $rate)), 2);
        }

        $account = ($data['paying_account'] ?? null) ?: null;
        if ($choice === Expense::STATUS_UNPAID) {
            $account = null;
        }
        $paidAmount = $expense ? (float) $expense->paid_amount : 0.0;
        if (! $expense && $choice === Expense::STATUS_UNPAID) {
            $paidAmount = 0.0;
        } elseif (! $expense && $choice === Expense::STATUS_PARTIAL) {
            $paidAmount = round((float) ($data['paid_amount'] ?? 0), 2);
            if ($paidAmount <= 0) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Enter the amount already paid.',
                ]);
            }
            if ($paidAmount > $amount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Amount paid cannot be more than the expense amount.',
                ]);
            }
        } elseif (! $expense && $choice === Expense::STATUS_PAID) {
            $paidAmount = $amount;
        } elseif (! $expense) {
            $paidAmount = $isBill && empty($account) ? 0.0 : $amount;
        } elseif ($expense->isPaid()) {
            $paidAmount = $amount;
        } else {
            $paidAmount = min($paidAmount, $amount);
        }

        $status = Expense::STATUS_UNPAID;
        if ($paidAmount >= $amount) {
            $status = Expense::STATUS_PAID;
        } elseif ($paidAmount > 0) {
            $status = Expense::STATUS_PARTIAL;
        }

        $categoryId = ($data['expense_category_id'] ?? null) ?: null;
        $category = $categoryId ? ExpenseCategory::query()->find($categoryId) : null;
        $purpose = trim((string) ($data['purpose'] ?? ''));
        $notes = trim((string) ($data['notes'] ?? ''));
        $description = $purpose !== '' ? $purpose : ($notes !== '' ? $notes : (optional($category)->name ?: 'Expense'));
        if ($notes === '') {
            $notes = $description;
        }

        return [
            'entry_type' => $data['entry_type'],
            'expense_date' => $data['expense_date'],
            'expense_category_id' => $categoryId,
            'vendor_id' => $data['vendor_id'] ?? null,
            'paying_account' => $account,
            'payment_method' => $account,
            'amount' => $amount,
            'paid_amount' => $paidAmount,
            'vat_type' => $vatType,
            'vat_amount' => $vatAmount,
            'voucher_no' => $data['voucher_no'] ?? null,
            'notes' => $notes,
            'description' => $description,
            'status' => $status,
        ];
    }

    private function csv($expenses)
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['Date', 'Amount', 'Expense', 'Category', 'Supplier', 'Store', 'Tax', 'Payment Mode', 'Status', 'Created By']);
        foreach ($expenses as $row) {
            fputcsv($handle, [
                optional($row->expense_date)->format('Y-m-d'),
                number_format((float) $row->amount, 2, '.', ''),
                $row->description,
                optional($row->category)->name ?: '',
                optional($row->vendor)->name ?: '',
                optional($row->branch)->name ?: '',
                $row->vat_type === Expense::VAT_EXEMPT ? 'No' : 'Yes',
                $row->payModeLabel(),
                $row->statusLabel(),
                optional($row->user)->name ?: '',
            ]);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="expenses.csv"',
        ]);
    }

    private function formData(Expense $expense): array
    {
        $taxRate = (int) config('sellix.default_tax_rate', 16);

        return [
            'activeMenu' => $expense->exists ? 'expenses.index' : 'expenses.create',
            'expense' => $expense,
            'isBill' => $expense->entry_type === Expense::TYPE_BILL,
            'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'vendors' => Supplier::query()->orderBy('name')->get(),
            'accounts' => config('sellix.payment_methods', []),
            'vatTypes' => [
                Expense::VAT_EXEMPT => 'Tax exempt',
                Expense::VAT_EXCLUSIVE => $taxRate . '% Exclusive',
                Expense::VAT_INCLUSIVE => $taxRate . '% Inclusive',
            ],
        ];
    }

    private function ensureCategories(): void
    {
        if (ExpenseCategory::query()->exists()) {
            return;
        }

        $companyId = auth()->user()->company_id;
        foreach (ExpenseCategory::defaultNames() as $name) {
            ExpenseCategory::query()->create([
                'company_id' => $companyId,
                'name' => $name,
                'is_active' => true,
            ]);
        }
    }

    private function dateQuery($value): string
    {
        $value = trim((string) $value);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }

    private function storeAttachment(Request $request): ?string
    {
        if (! $request->hasFile('attachment')) {
            return null;
        }

        return $request->file('attachment')->store('expenses', 'public');
    }

    private function deleteAttachment(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
