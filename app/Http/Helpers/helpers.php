<?php

function fleet_system_name(): string
{
    return (string) config('fleet.system_name', 'Laundry System');
}

function fleet_system_short_name(): string
{
    return (string) config('fleet.system_short_name', 'Laundry');
}

function fleet_document_profile(string $type): array
{
    $base = fleet_company_profile();

    return array_merge($base, [
        'documentHeader' => '',
        'documentFooter' => $base['invoiceFooter'] ?? '',
        'documentHeaderImageUrl' => null,
        'documentHeaderImagePdfPath' => null,
        'hasDocumentHeaderImage' => false,
        'documentFooterImageUrl' => null,
        'documentFooterImagePdfPath' => null,
        'hasDocumentFooterImage' => false,
        'documentHeaderImageHeightMm' => null,
        'documentFooterImageHeightMm' => null,
        'documentHeaderImageHeightPt' => null,
        'documentFooterImageHeightPt' => null,
        'documentFooterIsCustom' => false,
    ]);
}

function receipt_print_options(int $companyId): array
{
    $settings = app(\App\Services\SettingsService::class);
    $yes = function (string $key, string $default = 'No') use ($settings, $companyId): bool {
        return (string) $settings->get($companyId, $key, $default) === 'Yes';
    };
    $paybill = trim((string) $settings->get($companyId, 'till_paybill', ''));
    if ($paybill === '0') {
        $paybill = '';
    }

    $company = \App\Models\Company::query()->find($companyId);
    $hasLogo = $company && filled($company->logo_path);
    $logoChoice = (string) $settings->get($companyId, 'display_logo', 'Yes');

    return [
        'show_logo' => $hasLogo && $logoChoice !== 'No',
        'show_name' => $yes('display_name', 'Yes'),
        'show_address' => $yes('display_address', 'Yes'),
        'show_phone' => $yes('display_phone'),
        'show_email' => $yes('display_email'),
        'show_pin' => $yes('display_vat_kra', 'Yes'),
        'heading' => trim((string) $settings->get($companyId, 'receipt_heading', 'Original Cash Sale Receipt')) ?: 'Original Cash Sale Receipt',
        'confirm_note' => trim((string) $settings->get($companyId, 'receipt_confirm_note', 'PLEASE CONFIRM YOUR GOODS AND CHANGE')),
        'vat_note' => trim((string) $settings->get($companyId, 'receipt_vat_note', 'All Prices are VAT inclusive')),
        'footer' => trim((string) $settings->get($companyId, 'receipt_footer', 'Thank You')) ?: 'Thank You',
        'paybill' => $paybill,
        'account_no' => trim((string) $settings->get($companyId, 'till_account_no', '')),
    ];
}

function receipt_logo_src(array $profile): string
{
    $path = (string) ($profile['logo_pdf_path'] ?? '');
    if ($path !== '' && is_file($path)) {
        $mime = function_exists('mime_content_type') ? mime_content_type($path) : false;
        if (! is_string($mime) || strpos($mime, 'image/') !== 0) {
            $mime = 'image/png';
        }
        $bytes = @file_get_contents($path);
        if ($bytes !== false && $bytes !== '') {
            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }
    }

    return (string) ($profile['logo_url'] ?? '');
}

function fleet_company_profile(): array
{
    try {
        $user = auth()->user();
        if ($user && method_exists($user, 'isSystemOwner') && $user->isSystemOwner()) {
            throw new RuntimeException('System owner has no tenant profile');
        }
        $company = optional($user)->company ?? \App\Models\Company::query()->orderBy('id')->first();
        if (! $company) {
            throw new RuntimeException('No company');
        }

        $logoUrl = $company->logo_path ? asset('storage/' . ltrim($company->logo_path, '/')) : null;

        return [
            'companyName' => $company->name,
            'companyAddress' => $company->address ?: '-',
            'companyPhone' => $company->phone ?: '-',
            'companyEmail' => $company->email ?: '-',
            'companyWebsite' => $company->website ?: '',
            'companyTaxPin' => $company->tax_pin ?: '',
            'invoiceFooter' => 'Thank you for your business.',
            'logo_url' => $logoUrl,
            'logo_pdf_path' => $company->logo_path ? storage_path('app/public/' . ltrim($company->logo_path, '/')) : null,
        ];
    } catch (\Throwable $e) {
        return [
            'companyName' => fleet_system_name(),
            'companyAddress' => '-',
            'companyPhone' => '-',
            'companyEmail' => '-',
            'companyWebsite' => '',
            'companyTaxPin' => '',
            'invoiceFooter' => 'Thank you for your business.',
            'logo_url' => null,
            'logo_pdf_path' => null,
        ];
    }
}

function fleet_shared_view_data(int $notificationCount = 0): array
{
    $documentProfile = fleet_company_profile();
    $branches = collect();
    $branch = null;
    $outOfStockNotifications = collect();
    $resolvedNotificationCount = $notificationCount;

    try {
        if (auth()->check()) {
            $user = auth()->user();
            if (method_exists($user, 'isSystemOwner') && $user->isSystemOwner()) {
                $branches = collect();
            } else {
                $branches = \App\Models\Branch::query()->where('is_active', true)->orderBy('name')->get();

                if (! $user->canSwitchBranches()) {
                    $branches = $branches->where('id', $user->branch_id)->values();
                }

                $currentId = session('current_branch_id', $user->branch_id);
                if (! $user->canSwitchBranches()) {
                    $currentId = $user->branch_id;
                }
                $branch = $branches->firstWhere('id', $currentId) ?: $branches->first();

                $canSeeStockAlerts = $user->hasPermission('inventory.view')
                    || $user->hasPermission('products.view')
                    || $user->hasPermission('pos.view');

                if ($canSeeStockAlerts && $branch) {
                    $alerts = app(\App\Services\StockAlertService::class);
                    $resolvedNotificationCount = $alerts->outOfStockCount((int) $branch->id);
                    $outOfStockNotifications = $alerts->outOfStock((int) $branch->id, 8);
                }
            }
        }
    } catch (\Throwable $e) {
        $branches = collect();
        $branch = null;
        $outOfStockNotifications = collect();
        $resolvedNotificationCount = $notificationCount;
    }

    return [
        'companyName' => $documentProfile['companyName'] ?? fleet_system_name(),
        'systemName' => fleet_system_name(),
        'systemShortName' => fleet_system_short_name(),
        'documentCompanyProfile' => $documentProfile,
        'companyProfile' => $documentProfile,
        'companyLogoUrl' => $documentProfile['logo_url'] ?? null,
        'notificationCount' => $resolvedNotificationCount,
        'outOfStockNotifications' => $outOfStockNotifications,
        'fleetSetting' => null,
        'branches' => $branches,
        'branch' => $branch,
        'subscriptionWarning' => (auth()->check() && ! auth()->user()->isSystemOwner())
            ? app(\App\Services\FeatureAccess::class)->warningMessage()
            : null,
    ];
}

function subscription_allows(string $feature): bool
{
    try {
        return app(\App\Services\FeatureAccess::class)->allows($feature);
    } catch (\Throwable $e) {
        return false;
    }
}

function subscription_status_class(string $status): string
{
    $map = [
        'pending_approval' => 'sx-sub-soon',
        'rejected' => 'sx-sub-expired',
        'trial' => 'sx-sub-trial',
        'active' => 'sx-sub-active',
        'expiring_soon' => 'sx-sub-soon',
        'expired' => 'sx-sub-expired',
        'suspended' => 'sx-sub-suspended',
        'cancelled' => 'sx-sub-cancelled',
        'deactivated' => 'sx-sub-expired',
    ];

    return $map[$status] ?? 'sx-sub-expired';
}

function format_uang ($angka) {
    return number_format((float) ($angka ?? 0), 0, ',', ',');
}

function format_kes($amount, $decimals = 2): string
{
    return 'KSh ' . number_format((float) ($amount ?? 0), $decimals);
}

function kes_symbol(): string
{
    return 'KSh';
}

function format_fleet_date($date, bool $withTime = false): string
{
    if ($date === null || $date === '') {
        return '-';
    }

    try {
        $parsed = $date instanceof \Carbon\CarbonInterface
            ? $date
            : \Carbon\Carbon::parse($date);
    } catch (\Throwable $e) {
        return (string) $date;
    }

    try {
        $settingFormat = \App\Models\FleetSetting::current()->date_format ?? 'd/m/Y';
    } catch (\Throwable $e) {
        $settingFormat = 'd/m/Y';
    }

    $dateFormat = preg_replace('/\s*[HhGgIiSsAa]+.*$/', '', $settingFormat) ?: 'd/m/Y';

    if (! $withTime || ! preg_match('/[HhGgIi]/', $settingFormat)) {
        return $parsed->format($dateFormat);
    }

    return $parsed->format($settingFormat);
}

function parse_fleet_date_input(?string $value): ?string
{
    $value = trim((string) $value);

    if ($value === '') {
        return null;
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return $value;
    }

    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $matches)) {
        $day = (int) $matches[1];
        $month = (int) $matches[2];
        $year = (int) $matches[3];

        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    try {
        return \Carbon\Carbon::createFromFormat('d/m/Y', $value)->format('Y-m-d');
    } catch (\Throwable $e) {
        return null;
    }
}

function fleet_date_input_value($date): string
{
    if ($date === null || $date === '') {
        return '';
    }

    if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', (string) $date)) {
        return (string) $date;
    }

    return format_fleet_date($date) === '-' ? '' : format_fleet_date($date);
}

function terbilang($angka)
{
    $angka = abs($angka);
    $baca = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'
    ];

    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    if ($angka < 20) {
        $terbilang = ' ' . $baca[$angka];
    } elseif ($angka < 100) {
        $terbilang = ' ' . $tens[(int)($angka / 10)];
        if ($angka % 10 !== 0) {
            $terbilang .= ' ' . $baca[$angka % 10];
        }
    } elseif ($angka < 1000) {
        $terbilang = ' ' . $baca[(int)($angka / 100)] . ' Hundred';
        if ($angka % 100 !== 0) {
            $terbilang .= ' and' . terbilang($angka % 100);
        }
    } elseif ($angka < 1000000) {
        $terbilang = terbilang((int)($angka / 1000)) . ' Thousand';
        if ($angka % 1000 !== 0) {
            $terbilang .= terbilang($angka % 1000);
        }
    } elseif ($angka < 1000000000) {
        $terbilang = terbilang((int)($angka / 1000000)) . ' Million';
        if ($angka % 1000000 !== 0) {
            $terbilang .= terbilang($angka % 1000000);
        }
    } elseif ($angka < 1000000000000) {
        $terbilang = terbilang((int)($angka / 1000000000)) . ' Billion';
        if ($angka % 1000000000 !== 0) {
            $terbilang .= terbilang($angka % 1000000000);
        }
    } else {
        $terbilang = 'Number is too large to convert.';
    }

    return $terbilang;
}
// visit "codeastro" for more projects!
function tanggal_indonesia($tgl, $tampil_hari = true)
{
    $nama_hari  = array(
        'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'
    );
    $nama_bulan = array(1 =>
        'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'
    );

    $tahun   = substr($tgl, 0, 4);
    $bulan   = $nama_bulan[(int) substr($tgl, 5, 2)];
    $tanggal = substr($tgl, 8, 2);
    $text    = '';

    if ($tampil_hari) {
        $urutan_hari = date('w', mktime(0,0,0, substr($tgl, 5, 2), $tanggal, $tahun));
        $hari        = $nama_hari[$urutan_hari];
        $text       .= "$hari, $tanggal $bulan $tahun";
    } else {
        $text       .= "$tanggal $bulan $tahun";
    }
    
    return $text; 
}
// visit "codeastro" for more projects!
function tambah_nol_didepan($value, $threshold = null)
{
    return sprintf("%0". $threshold . "s", $value);
}

function can_view_item_buying_price(): bool
{
    $user = auth()->user();

    return $user && $user->hasPermission('products.view_cost');
}