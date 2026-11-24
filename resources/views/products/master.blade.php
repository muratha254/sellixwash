@extends('layouts.fleet')

@section('title', 'Item Master')

@push('css')
<link rel="stylesheet" href="{{ asset('AdminLTE-2/bower_components/datatables.net-bs/css/dataTables.bootstrap.css') }}">
<style>
    .im-modal { position: fixed; inset: 0; background: rgba(24, 28, 38, .45); display: none; align-items: center; justify-content: center; z-index: 10050; padding: 16px; }
    .im-modal.is-open { display: flex; }
    .im-dialog { width: 100%; max-width: 460px; background: #fff; border-radius: 8px; padding: 18px 18px 16px; box-shadow: 0 20px 50px rgba(0,0,0,.18); }
    .im-dialog h2 { margin: 0; font-size: 18px; font-weight: 700; }
    .im-dialog-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .im-x { border: 0; background: transparent; font-size: 22px; line-height: 1; color: #667085; }
    .im-field { margin-bottom: 12px; }
    .im-field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #344054; }
    .im-field input[type="text"], .im-field input[type="number"] { width: 100%; height: 40px; border: 1px solid #d0d5dd; border-radius: 4px; padding: 0 12px; }
    .im-file { font-size: 12px; color: #667085; margin-bottom: 6px; }
    .im-foot { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
    .im-cancel { height: 38px; padding: 0 16px; border-radius: 4px; border: 1px solid #d0d5dd; background: #fff; }
    .im-save { height: 38px; padding: 0 16px; border-radius: 4px; border: 0; background: #00a65a; color: #fff; font-weight: 700; }
    .im-error { color: #d92d20; font-size: 12px; margin-top: 4px; }
    .im-thumb { width: 34px; height: 34px; object-fit: cover; border-radius: 4px; margin-right: 8px; vertical-align: middle; background: #eef1f6; }
    .im-name { display: flex; align-items: center; }
</style>
@endpush

@section('content')
@include('layouts.partials.page-header', [
    'title' => 'Item Master',
    'subtitle' => 'Manage laundry items',
    'backUrl' => route('dashboard'),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('dashboard'), 'icon' => 'fa-home'],
        ['label' => 'Item Master'],
    ],
])

@php
    $showAction = $canUpdate || $canDelete;
    $actionIndex = $showAction ? 2 : -1;
@endphp

<div class="sx-box sx-items-card">
    <div class="sx-items-toolbar">
        @if($canCreate)
            <button type="button" class="btn sx-btn-gold" id="im-open">
                <i class="fa fa-plus"></i> Add Item
            </button>
        @endif
    </div>

    <div class="sx-box-body sx-items-body">
        <div class="sx-dt-row">
            <div id="item-length"></div>
            <div class="sx-export-btns" id="item-export">
                <button type="button" class="btn" data-export="copy">Copy</button>
                <button type="button" class="btn" data-export="excel">Excel</button>
                <button type="button" class="btn" data-export="pdf">PDF</button>
                <button type="button" class="btn" data-export="print">Print</button>
                <button type="button" class="btn" data-export="csv">CSV</button>
                <div class="btn-group">
                    <button type="button" class="btn dropdown-toggle" data-toggle="dropdown">Columns <span class="caret"></span></button>
                    <ul class="dropdown-menu dropdown-menu-right sx-colvis" id="item-colvis"></ul>
                </div>
            </div>
            <div id="item-search"></div>
        </div>

        <div class="table-responsive">
            <table id="item-table" class="table table-bordered sx-gold-table" width="100%">
                <thead>
                    <tr>
                        <th>Item Name</th>
                        <th>Rate</th>
                        @if($showAction)
                            <th class="sx-no-export">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $product)
                        @php
                            $photo = $product->image_path ? asset('storage/' . ltrim($product->image_path, '/')) : null;
                        @endphp
                        <tr>
                            <td>
                                <span class="im-name">
                                    @if($photo)
                                        <img src="{{ $photo }}" alt="" class="im-thumb">
                                    @endif
                                    {{ $product->name }}
                                </span>
                            </td>
                            <td data-order="{{ (float) $product->selling_price }}">{{ $currencySymbol }} {{ number_format((float) $product->selling_price, 2) }}</td>
                            @if($showAction)
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-primary btn-xs dropdown-toggle" data-toggle="dropdown">
                                            Action <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-right sx-action-menu">
                                            @if($canUpdate)
                                                <li>
                                                    <a href="#" class="im-edit"
                                                        data-name="{{ $product->name }}"
                                                        data-rate="{{ (float) $product->selling_price }}"
                                                        data-url="{{ route('products.master.update', $product) }}">
                                                        <i class="fa fa-pencil"></i> Edit
                                                    </a>
                                                </li>
                                            @endif
                                            @if($canDelete)
                                                <li>
                                                    <form method="post" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Delete this item?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-link" style="padding:3px 20px;color:#dd4b39;">
                                                            <i class="fa fa-trash"></i> Delete
                                                        </button>
                                                    </form>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($canCreate || $canUpdate)
<div class="im-modal {{ $errors->any() ? 'is-open' : '' }}" id="im-modal">
    <div class="im-dialog" role="dialog" aria-modal="true" aria-labelledby="im-dialog-title">
        <div class="im-dialog-head">
            <h2 id="im-dialog-title">Add Item</h2>
            <button type="button" class="im-x" id="im-close" aria-label="Close">&times;</button>
        </div>
        <form method="post" action="{{ route('products.master.store') }}" enctype="multipart/form-data" id="im-form">
            @csrf
            <input type="hidden" name="_method" id="im-method" value="POST" disabled>
            <div class="im-field">
                <label for="item_name">Item Name <span style="color:#d92d20">*</span></label>
                <input type="text" name="item_name" id="item_name" value="{{ old('item_name') }}" required>
                @error('item_name')<div class="im-error">{{ $message }}</div>@enderror
            </div>
            <div class="im-field">
                <label for="rate">Rate ({{ $currencySymbol }}) <span style="color:#d92d20">*</span></label>
                <input type="number" name="rate" id="rate" min="0" step="0.01" value="{{ old('rate') }}" required>
                @error('rate')<div class="im-error">{{ $message }}</div>@enderror
            </div>
            <div class="im-field">
                <label for="image">Item Picture</label>
                <div class="im-file">Max 40KB. Larger photos are compressed automatically.</div>
                <input type="file" name="image" id="image" accept="image/*">
                @error('image')<div class="im-error">{{ $message }}</div>@enderror
            </div>
            <div class="im-foot">
                <button type="button" class="im-cancel" id="im-cancel">Cancel</button>
                <button type="submit" class="im-save">Save Item</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script src="{{ asset('AdminLTE-2/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('AdminLTE-2/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
<script>
(function ($) {
    var actionIndex = {{ (int) $actionIndex }};
    var columnDefs = [];
    if (actionIndex >= 0) {
        columnDefs.push({ targets: [actionIndex], orderable: false, searchable: false });
    }
    var table = $('#item-table').DataTable({
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'asc']],
        autoWidth: false,
        columnDefs: columnDefs,
        language: {
            lengthMenu: 'Show _MENU_ entries',
            search: 'Search:',
            zeroRecords: 'No matching items found',
            info: 'Showing _START_ to _END_ of _TOTAL_ entries',
            infoEmpty: 'Showing 0 to 0 of 0 entries',
            paginate: { previous: 'Previous', next: 'Next' }
        },
        initComplete: function () {
            var wrap = $(this.api().table().container());
            wrap.find('.dataTables_length').appendTo('#item-length');
            wrap.find('.dataTables_filter').appendTo('#item-search');
        }
    });

    table.columns().every(function () {
        var header = $(this.header());
        var title = header.clone().children().remove().end().text().trim();
        if (!title) return;
        $('#item-colvis').append(
            '<li><label><input type="checkbox" data-col="' + this.index() + '" checked> ' + $('<div>').text(title).html() + '</label></li>'
        );
    });
    $('#item-colvis').on('click', function (e) { e.stopPropagation(); });
    $('#item-colvis').on('change', 'input', function () {
        table.column($(this).data('col')).visible(this.checked);
    });

    function exportRows() {
        var headers = [];
        var skip = {};
        table.columns().every(function () {
            var header = $(this.header());
            if (!this.visible() || header.hasClass('sx-no-export')) {
                skip[this.index()] = true;
                return;
            }
            headers.push(header.clone().children().remove().end().text().trim());
        });
        var rows = [];
        table.rows({ search: 'applied' }).every(function () {
            var row = [];
            $(this.node()).find('td').each(function (i) {
                if (skip[i]) return;
                row.push($(this).text().replace(/\s+/g, ' ').trim());
            });
            rows.push(row);
        });
        return { headers: headers, rows: rows };
    }

    function toCsv(data) {
        function cell(v) {
            v = String(v == null ? '' : v);
            if (/[",\n]/.test(v)) v = '"' + v.replace(/"/g, '""') + '"';
            return v;
        }
        return [data.headers].concat(data.rows).map(function (r) {
            return r.map(cell).join(',');
        }).join('\n');
    }

    function download(filename, content, mime) {
        var blob = new Blob([content], { type: mime });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = filename;
        a.click();
        URL.revokeObjectURL(a.href);
    }

    function printTable(data) {
        var html = '<html><head><title>Item Master</title>';
        html += '<style>body{font-family:sans-serif;font-size:13px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:6px 8px;text-align:left}th{background:#c9a027;color:#fff}</style></head><body>';
        html += '<h3>Item Master</h3><table><thead><tr>';
        data.headers.forEach(function (h) { html += '<th>' + h + '</th>'; });
        html += '</tr></thead><tbody>';
        data.rows.forEach(function (r) {
            html += '<tr>' + r.map(function (c) { return '<td>' + c + '</td>'; }).join('') + '</tr>';
        });
        html += '</tbody></table></body></html>';
        var w = window.open('', '_blank');
        if (!w) return;
        w.document.write(html);
        w.document.close();
        w.focus();
        w.print();
    }

    $('#item-export').on('click', '[data-export]', function () {
        var type = $(this).data('export');
        var data = exportRows();
        if (type === 'copy') {
            var text = [data.headers.join('\t')].concat(data.rows.map(function (r) { return r.join('\t'); })).join('\n');
            if (navigator.clipboard) navigator.clipboard.writeText(text);
            return;
        }
        if (type === 'csv') {
            download('item-master.csv', '\ufeff' + toCsv(data), 'text/csv;charset=utf-8');
            return;
        }
        if (type === 'excel') {
            download('item-master.xls', '\ufeff' + toCsv(data), 'application/vnd.ms-excel');
            return;
        }
        if (type === 'print' || type === 'pdf') printTable(data);
    });

    var modal = document.getElementById('im-modal');
    var form = document.getElementById('im-form');
    if (!modal || !form) return;
    var title = document.getElementById('im-dialog-title');
    var method = document.getElementById('im-method');
    var nameInput = document.getElementById('item_name');
    var rateInput = document.getElementById('rate');
    var storeUrl = @json(route('products.master.store'));

    function openModal() { modal.classList.add('is-open'); }
    function closeModal() { modal.classList.remove('is-open'); }

    $('#im-open').on('click', function () {
        form.action = storeUrl;
        method.disabled = true;
        method.value = 'POST';
        title.textContent = 'Add Item';
        nameInput.value = '';
        rateInput.value = '';
        document.getElementById('image').value = '';
        openModal();
        nameInput.focus();
    });
    $('#im-close, #im-cancel').on('click', closeModal);
    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });
    $(document).on('click', '.im-edit', function (event) {
        event.preventDefault();
        var button = this;
        form.action = button.getAttribute('data-url');
        method.disabled = false;
        method.value = 'PUT';
        title.textContent = 'Edit Item';
        nameInput.value = button.getAttribute('data-name');
        rateInput.value = button.getAttribute('data-rate');
        document.getElementById('image').value = '';
        openModal();
        nameInput.focus();
    });
})(jQuery);
</script>
@endpush
