@extends('layouts.pos')

@section('content')
<div class="pos-wrap">
    <div class="pos-left">
        <div class="pos-filters">
            <form action="{{ route('branch.switch') }}" method="post" class="pos-branch-form">
                @csrf
                <select name="branch_id" class="form-control" onchange="this.form.submit()">
                    @foreach($branches as $option)
                        <option value="{{ $option->id }}" @if(!empty($branch) && (int) $branch->id === (int) $option->id) selected @endif>{{ $option->name }}</option>
                    @endforeach
                </select>
            </form>
            <div class="pos-customer-wrap">
                <select id="sx-pos-customer" class="form-control">
                    @foreach($customers as $customer)
                        <option
                            value="{{ $customer->id }}"
                            data-walk-in="{{ $customer->is_walk_in ? '1' : '0' }}"
                            data-credit-limit="{{ (float) $customer->credit_limit }}"
                            data-credit-used="{{ $customer->creditAmount() }}"
                            @if((int) $customer->id === (int) $walkInId) selected @endif
                        >
                            {{ $customer->is_walk_in ? 'WALK-IN' : $customer->name }}{{ $customer->phone ? ' - '.$customer->phone : '' }}
                        </option>
                    @endforeach
                </select>
                @if($canCreateCustomer)
                    <button type="button" class="pos-cust-btn" id="sx-pos-add-cust" title="Add customer"><i class="fa fa-user-plus"></i></button>
                @endif
            </div>
        </div>
        <div class="pos-filters">
            <div class="pos-date-wrap">
                <span class="pos-search-icon"><i class="fa fa-calendar"></i></span>
                <input type="date" id="sx-pos-date" class="form-control" value="{{ now()->toDateString() }}">
            </div>
            <div class="pos-search-wrap">
                <span class="pos-search-icon"><i class="fa fa-th"></i></span>
                <input type="text" id="sx-pos-search" class="form-control" placeholder="Item name/Barcode/Itemcode (F10)" autocomplete="off">
                <div id="sx-pos-results" class="pos-search-results" hidden></div>
            </div>
        </div>

        <div class="pos-cart-wrap">
            <table class="table pos-cart">
                <thead>
                    <tr>
                        <th class="pos-col-name">ITEM NAME</th>
                        <th class="pos-col-qty">ITEM QTY</th>
                        <th class="pos-col-price">PRICE<br>INC. TAX</th>
                        <th class="pos-col-type">TYPE</th>
                        <th class="pos-col-sub">SUBTOTAL</th>
                        <th class="pos-col-tax">TAX</th>
                        <th class="pos-x"><span class="pos-x-icon"><i class="fa fa-times"></i></span></th>
                    </tr>
                </thead>
                <tbody id="sx-pos-rows"></tbody>
            </table>
        </div>

        <div class="pos-footer">
            <div class="pos-totals">
                <div>
                    <span>Total Item Qty:</span>
                    <strong id="sx-pos-qty">0</strong>
                </div>
                <div>
                    <span>Total Amount:</span>
                    <strong>Ksh <span id="sx-pos-amount">0.00</span></strong>
                </div>
                <div>
                    <span>Total Discount: <a href="#" id="sx-pos-disc-btn" title="Discount">Disc. <i class="fa fa-edit"></i></a></span>
                    <strong>Ksh <span id="sx-pos-discount">0.00</span></strong>
                </div>
                <div>
                    <span>Grand Total:</span>
                    <strong>Ksh <span id="sx-pos-grand">0.00</span></strong>
                </div>
            </div>

            <div class="pos-meta">
                <div class="pos-meta-field">
                    <label for="sx-pos-due">Due Date</label>
                    <input type="date" id="sx-pos-due" class="form-control" value="{{ now()->toDateString() }}">
                </div>
                <div class="pos-meta-field">
                    <label for="sx-pos-doctype">Inv No</label>
                    <select id="sx-pos-doctype" class="form-control">
                        <option value="pos" selected>Receipt</option>
                        <option value="invoice">Invoice</option>
                    </select>
                </div>
            </div>

            <div class="pos-actions">
                <button type="button" class="btn pos-btn-order" id="sx-pos-order"><i class="fa fa-check"></i> ORDER</button>
                <button type="button" class="btn pos-btn-hold" id="sx-pos-hold"><i class="fa fa-hand-stop-o"></i> HOLD (F4)</button>
                <button type="button" class="btn pos-btn-cust" id="sx-pos-cust"><i class="fa fa-user"></i> CUST (F7)</button>
            </div>
            <div class="pos-links">
                <a href="{{ route('stock.conversion') }}"><i class="fa fa-barcode"></i> Stock Conversion</a>
                <a href="{{ route('stock.manager') }}"><i class="fa fa-balance-scale"></i> +/- ADJUST</a>
                <a href="#" id="sx-pos-holds-link"><i class="fa fa-list"></i> HOLD LIST</a>
            </div>
        </div>
    </div>

    <div class="pos-right">
        <div class="pos-cats" id="sx-pos-cats"></div>
        <div class="pos-grid-wrap">
            <div class="pos-grid" id="sx-pos-grid"></div>
            <div class="pos-nav" id="sx-pos-nav">
                <button type="button" class="pos-nav-btn" id="sx-pos-prev" title="Previous page" aria-label="Previous page"><i class="fa fa-arrow-left"></i></button>
                <button type="button" class="pos-nav-btn" id="sx-pos-next" title="Next page" aria-label="Next page"><i class="fa fa-arrow-right"></i></button>
                <button type="button" class="pos-nav-btn" id="sx-pos-ok" title="Reload items" aria-label="Reload items"><i class="fa fa-thumbs-up"></i></button>
                <button type="button" class="pos-nav-btn" id="sx-pos-cust-nav" title="Add customer" aria-label="Add customer"><i class="fa fa-user"></i></button>
                <div class="pos-page-indicator" id="sx-pos-page" aria-live="polite">1 / 1</div>
                <button type="button" class="pos-nav-btn pos-nav-refresh" id="sx-pos-refresh" title="Refresh catalog" aria-label="Refresh catalog"><i class="fa fa-refresh"></i></button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sx-pos-discount-modal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content sx-conversion-modal">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Discount</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Type</label>
                    <select id="sx-pos-disc-type" class="form-control">
                        <option value="fixed">Fixed amount (Ksh)</option>
                        <option value="percent">Percentage (%)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Value</label>
                    <input type="number" step="0.01" min="0" id="sx-pos-disc-value" class="form-control" value="0">
                </div>
                <div class="sx-form-actions">
                    <button type="button" class="btn btn-success" id="sx-pos-disc-apply">Apply</button>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sx-pos-customer-modal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content sx-conversion-modal">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Add Customer</h4>
            </div>
            <div class="modal-body">
                <form id="sx-pos-customer-form">
                    <div class="form-group">
                        <label class="sx-req">Name*</label>
                        <input type="text" name="name" class="form-control" required placeholder="Customer name">
                    </div>
                    <div class="form-group">
                        <label>Mobile</label>
                        <input type="text" name="phone" class="form-control" placeholder="Mobile Number">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" placeholder="Email Address">
                    </div>
                    <div class="sx-form-actions">
                        <button type="submit" class="btn btn-success">Save</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sx-pos-sell-modal" tabindex="-1">
    <div class="modal-dialog" style="max-width:380px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="sx-sell-name">Sell</h4>
            </div>
            <div class="modal-body">
                <p class="help-block" id="sx-sell-stock" style="margin-top:0;"></p>
                <div class="form-group">
                    <label>Sell As</label>
                    <select id="sx-sell-as" class="form-control"></select>
                </div>
                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" id="sx-sell-qty" class="form-control" min="0.0001" step="0.0001" value="1">
                </div>
                <div class="form-group">
                    <label>Price</label>
                    <input type="text" id="sx-sell-price" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>Total</label>
                    <input type="text" id="sx-sell-total" class="form-control" readonly>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" id="sx-sell-add">Add to Cart</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="sx-pos-pay-modal" tabindex="-1">
    <div class="modal-dialog pos-pay-dialog">
        <div class="modal-content pos-pay-modal">
            <div class="pos-pay-head">
                <i class="fa fa-money"></i> RECEIVE PAYMENT
            </div>
            <form id="sx-pos-pay-form">
                <div class="pos-pay-body">
                    <div class="pos-pay-fields">
                        <div class="pos-pay-row">
                            <label for="sx-pay-cash">Cash (F1)</label>
                            <input type="number" step="0.01" min="0" id="sx-pay-cash" class="form-control pos-tender" data-method="cash" value="0.00">
                        </div>
                        <div class="pos-pay-row pos-pay-mpesa">
                            <label for="sx-pay-mpesa">Mpesa (F2)</label>
                            <div class="pos-pay-stack">
                                <input type="number" step="0.01" min="0" id="sx-pay-mpesa" class="form-control pos-tender" data-method="mpesa" value="0.00">
                                <div class="pos-pay-extra" id="sx-mpesa-extra" hidden>
                                    <label for="sx-pay-mpesa-code">Trans Code</label>
                                    <input type="text" id="sx-pay-mpesa-code" class="form-control" placeholder="Transaction Code">
                                </div>
                            </div>
                        </div>
                        <div class="pos-pay-row pos-pay-bank">
                            <label for="sx-pay-bank">Bank (F3)</label>
                            <div class="pos-pay-stack">
                                <input type="number" step="0.01" min="0" id="sx-pay-bank" class="form-control pos-tender" data-method="bank_transfer" value="0.00">
                                <div class="pos-pay-extra" id="sx-bank-extra" hidden>
                                    <label for="sx-pay-bank-name">Bank Name</label>
                                    <input type="text" id="sx-pay-bank-name" class="form-control" placeholder="Enter bank name">
                                    <label for="sx-pay-bank-ref">Reference</label>
                                    <input type="text" id="sx-pay-bank-ref" class="form-control" placeholder="Ref No">
                                </div>
                            </div>
                        </div>
                        <div class="pos-pay-row">
                            <label for="sx-pay-comp">COMPLEMENTARY</label>
                            <input type="number" step="0.01" min="0" id="sx-pay-comp" class="form-control pos-tender" data-method="complementary" placeholder="COMPLEMENTARY">
                        </div>
                        <div class="pos-pay-row">
                            <label for="sx-pay-advance">Advance pay</label>
                            <input type="number" step="0.01" min="0" id="sx-pay-advance" class="form-control pos-tender" data-method="advance" value="0.00">
                        </div>
                        <div class="pos-pay-row">
                            <label for="sx-pay-note">SALES NOTE</label>
                            <textarea id="sx-pay-note" class="form-control" rows="2" placeholder="SALES NOTE"></textarea>
                        </div>
                        <div class="pos-pay-row">
                            <label for="sx-pay-service">EAT IN / TAKE AWAY</label>
                            <select id="sx-pay-service" class="form-control">
                                <option value="">Select</option>
                                <option value="eat_in">Eat In</option>
                                <option value="take_away">Take Away</option>
                            </select>
                        </div>
                    </div>
                    <div class="pos-pay-summary">
                        <div><span>Total items:</span><strong id="sx-pay-items">0</strong></div>
                        <div><span>Total:</span><strong id="sx-pay-exclusive">0.00</strong></div>
                        <div><span>Discount (-):</span><strong id="sx-pay-discount">0.00</strong></div>
                        <div><span>Tax (+):</span><strong id="sx-pay-tax">0.00</strong></div>
                        <div class="is-red"><span>Cur payable amt:</span><strong id="sx-pay-payable">0.00</strong></div>
                        <div class="is-red"><span>Grand To payable:</span><strong id="sx-pay-grand-due">0.00</strong></div>
                        <div><span>Total Received:</span><strong id="sx-pay-received">0.00</strong></div>
                        <div><span>Balance:</span><strong id="sx-pay-balance">0.00</strong></div>
                        <div class="is-orange"><span>Change Return:</span><strong id="sx-pay-change">0.00</strong></div>
                        <div class="pos-pay-credit-note" id="sx-pay-credit-note" hidden>
                            Credit sale allowed for this customer. Leave unpaid amount as account balance.
                        </div>
                    </div>
                </div>
                <div class="pos-pay-actions">
                    <button type="button" class="pos-pay-close" data-dismiss="modal"><i class="fa fa-times"></i> Close</button>
                    <button type="button" class="pos-pay-credit" id="sx-pay-credit" hidden><i class="fa fa-book"></i> Charge Account</button>
                    <button type="submit" class="pos-pay-complete"><i class="fa fa-check"></i> Complete</button>
                    <select id="sx-pay-logout" class="pos-pay-logout">
                        <option value="stay">Don't Logout</option>
                        <option value="logout">Logout</option>
                    </select>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="sx-pos-holds-modal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content sx-conversion-modal">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Hold List</h4>
            </div>
            <div class="modal-body">
                <table class="table table-bordered sx-gold-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Number</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Held at</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="sx-pos-holds-rows">
                        <tr><td colspan="6">No held sales.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function ($) {
    var catalogUrl = @json(route('pos.catalog'));
    var searchUrl = @json(route('pos.search'));
    var customerUrl = @json(route('pos.customers.store'));
    var holdUrl = @json(route('pos.hold'));
    var orderUrl = @json(route('pos.order'));
    var holdsUrl = @json(route('pos.holds'));
    var token = $('meta[name="csrf-token"]').attr('content');
    var cart = [];
    var discountType = 'fixed';
    var discountValue = 0;
    var holdId = null;
    var categoryId = null;
    var page = 1;
    var pages = 1;
    var searchTimer = null;

    function money(n) {
        return (Math.round((n || 0) * 100) / 100).toFixed(2);
    }
    function escapeHtml(v) {
        return $('<div>').text(v == null ? '' : v).html();
    }

    function linePrice(row) {
        var inc = row.price;
        if (row.type === 'W' && row.wholesale_price > 0) {
            inc = row.tax_inclusive ? row.wholesale_price : row.wholesale_price * (1 + (row.tax_rate || 0) / 100);
        }
        return inc;
    }
    function lineTax(row) {
        return row.apply_tax ? (row.tax_amount || 0) : 0;
    }

    function totals() {
        var qty = 0, amount = 0, tax = 0;
        cart.forEach(function (row) {
            qty += row.quantity;
            amount += linePrice(row) * row.quantity;
            tax += lineTax(row) * row.quantity;
        });
        var disc = discountType === 'percent'
            ? Math.min(amount, amount * (Math.min(100, Math.max(0, discountValue)) / 100))
            : Math.min(amount, Math.max(0, discountValue));
        return {
            qty: qty,
            amount: amount,
            exclusive: Math.max(0, amount - tax),
            tax: tax,
            discount: disc,
            grand: Math.max(0, amount - disc)
        };
    }

    function renderCart() {
        var html = '';
        cart.forEach(function (row, i) {
            var price = linePrice(row);
            html += '<tr class="pos-line-row">';
            html += '<td class="pos-line-name">' + escapeHtml(row.name) + (row.unit_name ? ' <small class="pos-unit-tag">' + escapeHtml(row.unit_name) + '</small>' : '') + '</td>';
            html += '<td class="pos-line-qty">';
            html += '<div class="pos-stepper">';
            html += '<button type="button" class="pos-step" data-i="' + i + '" data-d="-1">&minus;</button>';
            html += '<input type="number" min="0.0001" step="0.0001" class="pos-qty" data-i="' + i + '" value="' + row.quantity + '">';
            html += '<button type="button" class="pos-step" data-i="' + i + '" data-d="1">+</button>';
            html += '</div>';
            html += '<input type="text" class="pos-serial" data-i="' + i + '" placeholder="Enter Serial/Key/Unit" value="' + escapeHtml(row.serial || '') + '">';
            html += '</td>';
            html += '<td>' + money(price) + '</td>';
            html += '<td><select class="pos-type" data-i="' + i + '"><option value="R"' + (row.type === 'R' ? ' selected' : '') + '>R</option><option value="W"' + (row.type === 'W' ? ' selected' : '') + '>W</option></select></td>';
            html += '<td>' + money(price * row.quantity) + '</td>';
            html += '<td class="pos-tax-cell"><input type="checkbox" class="pos-tax" data-i="' + i + '"' + (row.apply_tax ? ' checked' : '') + '></td>';
            html += '<td><button type="button" class="pos-remove" data-i="' + i + '" title="Remove"><i class="fa fa-trash-o"></i></button></td>';
            html += '</tr>';
        });
        $('#sx-pos-rows').html(html);
        var t = totals();
        $('#sx-pos-qty').text(t.qty);
        $('#sx-pos-amount').text(money(t.amount));
        $('#sx-pos-discount').text(money(t.discount));
        $('#sx-pos-grand').text(money(t.grand));
    }

    function addProduct(item, qty, unitKey) {
        qty = parseFloat(qty) || 1;
        var units = item.selling_units || [];
        var unit = null;
        if (unitKey) {
            unit = units.filter(function (u) {
                return String(u.key) === String(unitKey) || String(u.id) === String(unitKey);
            })[0];
        }
        if (!unit && item.scan_sell_as) {
            unit = units.filter(function (u) { return String(u.key) === String(item.scan_sell_as); })[0];
        }
        if (!unit && item.scan_unit_id) {
            unit = units.filter(function (u) { return String(u.id) === String(item.scan_unit_id); })[0];
        }
        if (!unit) {
            unit = units.filter(function (u) { return u.is_default; })[0] || units[0] || {
                id: item.unit_id || null,
                key: item.sell_as || 'base',
                name: item.unit_name || '',
                selling_price: item.selling_price,
                factor: item.unit_factor || 1
            };
        }
        var rate = item.tax_rate || 0;
        var selling = Number(unit.selling_price || item.selling_price || 0);
        var inclusive = !!item.tax_inclusive;
        var price = inclusive ? selling : +(selling * (1 + rate / 100)).toFixed(2);
        var taxAmount = rate > 0
            ? (inclusive ? +(selling * rate / (100 + rate)).toFixed(2) : +(selling * rate / 100).toFixed(2))
            : 0;
        var key = String(item.id) + ':' + String(unit.key || unit.id || 0);
        var existing = cart.filter(function (row) { return row.line_key === key; })[0];
        if (existing) {
            existing.quantity = +(existing.quantity + qty).toFixed(4);
        } else {
            cart.push({
                id: item.id,
                line_key: key,
                product_unit_id: unit.id || null,
                sell_as: unit.key || 'base',
                unit_name: unit.name || '',
                name: item.name,
                price: price,
                wholesale_price: item.wholesale_price || 0,
                tax_inclusive: inclusive,
                tax_rate: rate,
                tax_amount: taxAmount,
                apply_tax: true,
                type: 'R',
                serial: '',
                quantity: qty
            });
        }
        renderCart();
    }

    var sellItem = null;
    function openSellModal(item, presetKey) {
        sellItem = item;
        $('#sx-sell-name').text(item.name);
        $('#sx-sell-stock').text('Available stock: ' + (item.qty_display || item.qty || 0));
        var units = item.selling_units || [];
        var html = '';
        units.forEach(function (u) {
            html += '<option value="' + escapeHtml(u.key || '') + '">' + escapeHtml(u.name) + ' — ' + money(u.selling_price) + '</option>';
        });
        $('#sx-sell-as').html(html);
        if (presetKey) $('#sx-sell-as').val(presetKey);
        else if (item.scan_sell_as) $('#sx-sell-as').val(item.scan_sell_as);
        $('#sx-sell-qty').val(1);
        refreshSellPreview();
        $('#sx-pos-sell-modal').modal('show');
        setTimeout(function () { $('#sx-sell-qty').focus().select(); }, 300);
    }
    function currentSellUnit() {
        if (!sellItem) return null;
        var key = $('#sx-sell-as').val();
        return (sellItem.selling_units || []).filter(function (u) { return String(u.key) === String(key); })[0];
    }
    function refreshSellPreview() {
        var unit = currentSellUnit();
        var qty = parseFloat($('#sx-sell-qty').val()) || 0;
        if (!unit) return;
        $('#sx-sell-price').val(money(unit.selling_price) + ' / ' + unit.name);
        $('#sx-sell-total').val(money(unit.selling_price * qty));
    }
    $('#sx-sell-as, #sx-sell-qty').on('input change', refreshSellPreview);
    $('#sx-sell-add').on('click', function () {
        var qty = parseFloat($('#sx-sell-qty').val());
        if (!(qty > 0) || !sellItem) return;
        addProduct(sellItem, qty, $('#sx-sell-as').val());
        $('#sx-pos-sell-modal').modal('hide');
    });
    $('#sx-sell-qty').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#sx-sell-add').click();
        }
    });

    function cartPayload() {
        return {
            hold_id: holdId,
            customer_id: $('#sx-pos-customer').val(),
            sale_date: $('#sx-pos-date').val(),
            due_date: $('#sx-pos-due').val(),
            document_type: $('#sx-pos-doctype').val(),
            discount_type: discountType,
            discount_value: discountValue,
            discount_amount: totals().discount,
            items: cart.map(function (row) {
                return { product_id: row.id, product_unit_id: row.product_unit_id || null, sell_as: row.sell_as || null, quantity: row.quantity, apply_tax: row.apply_tax === false ? 0 : 1 };
            })
        };
    }

    function resetCart() {
        cart = [];
        discountType = 'fixed';
        discountValue = 0;
        holdId = null;
        renderCart();
    }

    function updateNavState() {
        pages = Math.max(1, pages || 1);
        page = Math.min(Math.max(1, page), pages);
        $('#sx-pos-page').text(page + ' / ' + pages);
        $('#sx-pos-prev').prop('disabled', page <= 1).toggleClass('is-disabled', page <= 1);
        $('#sx-pos-next').prop('disabled', page >= pages).toggleClass('is-disabled', page >= pages);
    }

    function flashNav($btn) {
        $btn.addClass('is-flash');
        setTimeout(function () { $btn.removeClass('is-flash'); }, 280);
    }

    function loadCatalog(opts) {
        opts = opts || {};
        var $busy = $('#sx-pos-nav .pos-nav-btn');
        $busy.addClass('is-busy');
        return $.getJSON(catalogUrl, { category_id: categoryId || '', page: page })
            .done(function (data) {
                pages = data.pages || 1;
                if (data.page) {
                    page = data.page;
                }
                updateNavState();
                var cats = '<button type="button" class="pos-cat' + (!categoryId ? ' is-active' : '') + '" data-id="">All</button>';
                (data.categories || []).forEach(function (cat) {
                    cats += '<button type="button" class="pos-cat' + (String(categoryId) === String(cat.id) ? ' is-active' : '') + '" data-id="' + cat.id + '">' + escapeHtml(cat.name) + '</button>';
                });
                $('#sx-pos-cats').html(cats);
                var tiles = '';
                (data.products || []).forEach(function (item) {
                    var empty = !(item.qty > 0);
                    tiles += '<button type="button" class="pos-tile' + (empty ? ' is-empty' : '') + '" data-item=\'' + JSON.stringify(item).replace(/'/g, '&#39;') + '\'>';
                    tiles += '<div class="pos-tile-meta">Qty: ' + escapeHtml(item.qty_display || String(item.qty)) + '</div>';
                    tiles += '<div class="pos-tile-icon">';
                    if (item.image) {
                        tiles += '<img src="' + item.image + '" alt="">';
                    } else {
                        tiles += '<span class="pos-no-photo"><i class="fa fa-camera"></i></span>';
                    }
                    tiles += '</div><div class="pos-tile-name">' + escapeHtml(item.name) + '</div>';
                    if (item.packaging && item.selling_units && item.selling_units.length) {
                        tiles += '<div class="pos-unit-chips">';
                        item.selling_units.filter(function (u) { return u.key === 'purchase' || u.key === 'base'; }).forEach(function (u) {
                            tiles += '<span class="pos-unit-chip" data-unit-key="' + escapeHtml(u.key) + '">' + escapeHtml(u.name) + '<em>' + money(u.selling_price) + '</em></span>';
                        });
                        tiles += '</div>';
                    }
                    tiles += '</button>';
                });
                $('#sx-pos-grid').html(tiles || '<div class="pos-empty">No items</div>');
                if (opts.notify) {
                    var $grid = $('#sx-pos-grid');
                    $grid.addClass('is-reloaded');
                    setTimeout(function () { $grid.removeClass('is-reloaded'); }, 450);
                }
            })
            .fail(function (xhr) {
                updateNavState();
                Swal.fire({
                    icon: 'error',
                    title: 'Catalog failed',
                    text: (xhr.responseJSON && xhr.responseJSON.message) || 'Could not load POS items.'
                });
            })
            .always(function () {
                $busy.removeClass('is-busy');
            });
    }

    $(document).on('click', '.pos-cat', function () {
        categoryId = $(this).data('id') || null;
        page = 1;
        loadCatalog();
    });
    $(document).on('click', '#sx-pos-prev', function (e) {
        e.preventDefault();
        flashNav($(this));
        if (page <= 1) {
            return;
        }
        page -= 1;
        loadCatalog();
    });
    $(document).on('click', '#sx-pos-next', function (e) {
        e.preventDefault();
        flashNav($(this));
        if (page >= pages) {
            return;
        }
        page += 1;
        loadCatalog();
    });
    $(document).on('click', '#sx-pos-refresh, #sx-pos-ok', function (e) {
        e.preventDefault();
        flashNav($(this));
        if ($(this).is('#sx-pos-refresh') && $(this).find('i').length) {
            $(this).find('i').addClass('fa-spin');
            var $icon = $(this).find('i');
            loadCatalog({ notify: true }).always(function () {
                setTimeout(function () { $icon.removeClass('fa-spin'); }, 400);
            });
            return;
        }
        loadCatalog({ notify: true });
    });
    $(document).on('click', '#sx-pos-cust-nav', function (e) {
        e.preventDefault();
        flashNav($(this));
        openCustomer();
    });

    $(document).on('click', '.pos-unit-chip', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var item = $(this).closest('.pos-tile, .pos-search-item').data('item');
        if (typeof item === 'string') {
            item = JSON.parse(item.replace(/&#39;/g, "'"));
        }
        openSellModal(item, $(this).data('unit-key') || null);
        $('#sx-pos-search').val('');
        $('#sx-pos-results').prop('hidden', true).empty();
    });

    $(document).on('click', '.pos-tile', function (e) {
        if ($(e.target).closest('.pos-unit-chip').length) {
            return;
        }
        var item = $(this).data('item');
        if (typeof item === 'string') {
            item = JSON.parse(item.replace(/&#39;/g, "'"));
        }
        if (item.packaging) {
            openSellModal(item, item.scan_sell_as || null);
        } else {
            addProduct(item, 1, item.scan_sell_as || 'base');
        }
    });

    $('#sx-pos-search').on('input', function () {
        var q = $.trim($(this).val());
        clearTimeout(searchTimer);
        if (!q) {
            $('#sx-pos-results').prop('hidden', true).empty();
            return;
        }
        searchTimer = setTimeout(function () {
            $.getJSON(searchUrl, { q: q }).done(function (items) {
                if (!items.length) {
                    $('#sx-pos-results').prop('hidden', true).empty();
                    return;
                }
                var html = '';
                items.forEach(function (item) {
                    html += '<button type="button" class="pos-search-item" data-item=\'' + JSON.stringify(item).replace(/'/g, '&#39;') + '\'><strong>' + escapeHtml(item.name) + '</strong>';
                    if (item.packaging && item.selling_units && item.selling_units.length) {
                        html += '<span class="pos-unit-chips">';
                        item.selling_units.filter(function (u) { return u.key === 'purchase' || u.key === 'base'; }).forEach(function (u) {
                            html += '<span class="pos-unit-chip" data-unit-key="' + escapeHtml(u.key) + '">' + escapeHtml(u.name) + '<em>' + money(u.selling_price) + '</em></span>';
                        });
                        html += '</span>';
                    } else {
                        html += ' <small>' + money(item.price) + '</small>';
                    }
                    html += '</button>';
                });
                $('#sx-pos-results').html(html).prop('hidden', false);
            });
        }, 200);
    });
    $(document).on('click', '.pos-search-item', function (e) {
        if ($(e.target).closest('.pos-unit-chip').length) {
            return;
        }
        var item = $(this).data('item');
        if (typeof item === 'string') item = JSON.parse(item.replace(/&#39;/g, "'"));
        if (item.packaging) {
            openSellModal(item, item.scan_sell_as || null);
        } else {
            addProduct(item, 1, 'base');
        }
        $('#sx-pos-search').val('');
        $('#sx-pos-results').prop('hidden', true).empty();
    });
    $(document).on('click', function (e) {
        if (!$(e.target).closest('.pos-search-wrap').length) {
            $('#sx-pos-results').prop('hidden', true);
        }
    });

    $(document).on('click', '.pos-step', function () {
        var i = $(this).data('i');
        cart[i].quantity += parseInt($(this).data('d'), 10);
        if (cart[i].quantity <= 0) cart.splice(i, 1);
        renderCart();
    });
    $(document).on('change', '.pos-qty', function () {
        var i = $(this).data('i');
        var qty = parseFloat($(this).val());
        if (!(qty > 0)) {
            cart.splice(i, 1);
        } else {
            cart[i].quantity = qty;
        }
        renderCart();
    });
    $(document).on('input', '.pos-serial', function () {
        cart[$(this).data('i')].serial = $(this).val();
    });
    $(document).on('change', '.pos-type', function () {
        cart[$(this).data('i')].type = $(this).val();
        renderCart();
    });
    $(document).on('change', '.pos-tax', function () {
        cart[$(this).data('i')].apply_tax = this.checked;
        renderCart();
    });
    $(document).on('click', '.pos-remove', function () {
        cart.splice($(this).data('i'), 1);
        renderCart();
    });

    $(document).on('click', '#sx-pos-dashboard', function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        window.location.href = this.getAttribute('href') || @json(route('dashboard', [], false));
    });
    $('#sx-pos-new').on('click', resetCart);
    $('#sx-pos-disc-btn').on('click', function (e) {
        e.preventDefault();
        $('#sx-pos-disc-type').val(discountType);
        $('#sx-pos-disc-value').val(discountValue || 0);
        $('#sx-pos-discount-modal').modal('show');
    });
    $('#sx-pos-disc-apply').on('click', function () {
        discountType = $('#sx-pos-disc-type').val() === 'percent' ? 'percent' : 'fixed';
        discountValue = Math.max(0, parseFloat($('#sx-pos-disc-value').val()) || 0);
        if (discountType === 'percent') {
            discountValue = Math.min(100, discountValue);
        }
        $('#sx-pos-discount-modal').modal('hide');
        renderCart();
    });

    function openCustomer() {
        $('#sx-pos-customer-form')[0].reset();
        $('#sx-pos-customer-modal').modal('show');
    }
    $('#sx-pos-add-cust, #sx-pos-cust').on('click', openCustomer);
    $('#sx-pos-customer-form').on('submit', function (e) {
        e.preventDefault();
        $.ajax({
            url: customerUrl,
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
            data: $(this).serialize()
        }).done(function (data) {
            var $opt = $('<option>', {
                value: data.id,
                text: data.name + (data.phone ? ' - ' + data.phone : ''),
                selected: true
            });
            $opt.attr('data-walk-in', '0');
            $opt.attr('data-credit-limit', data.credit_limit != null ? data.credit_limit : 0);
            $opt.attr('data-credit-used', data.credit_used != null ? data.credit_used : 0);
            $('#sx-pos-customer').append($opt);
            updateCreditUi();
            $('#sx-pos-customer-modal').modal('hide');
        }).fail(function () {
            Swal.fire({ icon: 'error', title: 'Could not save customer' });
        });
    });

    function requireCart() {
        if (!cart.length) {
            Swal.fire({ icon: 'warning', title: 'Add an item' });
            return false;
        }
        return true;
    }

    $('#sx-pos-hold').on('click', function () {
        if (!requireCart()) return;
        $.ajax({
            url: holdUrl,
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
            data: cartPayload()
        }).done(function (data) {
            $('#sx-pos-hold-count').text(data.held_count || 0);
            resetCart();
            Swal.fire({ icon: 'success', title: 'Held', text: data.number, timer: 1400, showConfirmButton: false });
        }).fail(function (xhr) {
            Swal.fire({ icon: 'error', title: 'Hold failed', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Could not hold sale.' });
        });
    });

    var walkInId = @json($walkInId);

    function selectedCustomerOption() {
        return $('#sx-pos-customer option:selected');
    }
    function canSellOnCredit() {
        var $opt = selectedCustomerOption();
        if (!$opt.length) return false;
        if (String($opt.data('walk-in')) === '1') return false;
        if (walkInId && String($opt.val()) === String(walkInId)) return false;
        return true;
    }
    function updateCreditUi() {
        var creditOk = canSellOnCredit();
        $('#sx-pay-credit-note').prop('hidden', !creditOk);
        $('#sx-pay-credit').prop('hidden', !creditOk);
    }

    function roundMoney(n) {
        return Math.round((n || 0) * 100) / 100;
    }
    function tendered($except) {
        var total = 0;
        $('.pos-tender').each(function () {
            if ($except && this === $except[0]) return;
            total += parseFloat($(this).val()) || 0;
        });
        return roundMoney(total);
    }
    function remainingDue($except) {
        return roundMoney(Math.max(0, totals().grand - tendered($except)));
    }
    function refreshPayPanel() {
        var t = totals();
        var received = tendered();
        $('#sx-pay-items').text(t.qty);
        $('#sx-pay-exclusive').text(money(t.exclusive));
        $('#sx-pay-discount').text(money(t.discount));
        $('#sx-pay-tax').text(money(t.tax));
        $('#sx-pay-payable').text(money(t.grand));
        $('#sx-pay-grand-due').text(money(Math.max(0, t.grand - received)));
        $('#sx-pay-received').text(money(received));
        $('#sx-pay-balance').text(money(Math.max(0, t.grand - received)));
        $('#sx-pay-change').text(money(Math.max(0, received - t.grand)));
        updateCreditUi();
    }
    $('#sx-pos-customer').on('change', updateCreditUi);
    $('#sx-pos-order').on('click', function () {
        if (!requireCart()) return;
        $('.pos-tender').val('0.00');
        $('#sx-pay-comp').val('');
        $('#sx-pay-note').val('');
        $('#sx-pay-service').val('');
        $('#sx-pay-mpesa-code, #sx-pay-bank-name, #sx-pay-bank-ref').val('');
        $('#sx-mpesa-extra, #sx-bank-extra').prop('hidden', true);
        refreshPayPanel();
        $('#sx-pos-pay-modal').modal('show');
    });
    function fillTender($input) {
        if ((parseFloat($input.val()) || 0) <= 0) {
            // Fill only the unpaid remainder — never re-apply the full total onto a second method.
            $input.val(money(remainingDue($input)));
            refreshPayPanel();
        }
        if ($input.is('#sx-pay-mpesa')) {
            $('#sx-mpesa-extra').prop('hidden', false);
        }
        if ($input.is('#sx-pay-bank')) {
            $('#sx-bank-extra').prop('hidden', false);
        }
    }
    $(document).on('focus click', '#sx-pay-cash, #sx-pay-mpesa, #sx-pay-bank', function () {
        fillTender($(this));
    });
    $(document).on('input', '.pos-tender', refreshPayPanel);

    function buildPaymentsFromTenders() {
        var t = totals();
        var remaining = t.grand;
        var payments = [];
        var adjusted = false;
        $('.pos-tender').each(function () {
            var amount = roundMoney(parseFloat($(this).val()) || 0);
            if (amount <= 0) return;
            var method = String($(this).data('method') || 'cash');
            var isCash = method === 'cash';
            if (!isCash) {
                if (amount - remaining > 0.009) {
                    amount = remaining;
                    adjusted = true;
                }
                remaining = roundMoney(Math.max(0, remaining - amount));
            } else {
                remaining = roundMoney(Math.max(0, remaining - Math.min(amount, remaining)));
            }
            if (amount <= 0) return;
            var row = { method: method, amount: amount };
            if ($(this).is('#sx-pay-mpesa')) {
                row.reference = $.trim($('#sx-pay-mpesa-code').val());
            }
            if ($(this).is('#sx-pay-bank')) {
                row.bank_name = $.trim($('#sx-pay-bank-name').val());
                row.reference = $.trim($('#sx-pay-bank-ref').val());
            }
            payments.push(row);
        });
        return { payments: payments, adjusted: adjusted, grand: t.grand };
    }

    function submitSale(payments, opts) {
        opts = opts || {};
        var t = totals();
        var paySum = payments.reduce(function (sum, row) { return sum + row.amount; }, 0);
        var balanceDue = roundMoney(Math.max(0, t.grand - paySum));
        var creditOk = canSellOnCredit();

        if (balanceDue > 0.009 && !creditOk) {
            Swal.fire({
                icon: 'warning',
                title: 'Full payment required',
                text: 'Walk-in customers cannot buy on credit. Select a customer account or receive full payment.'
            });
            return;
        }

        if (balanceDue > 0.009 && creditOk && !opts.confirmedCredit) {
            var $opt = selectedCustomerOption();
            var limit = parseFloat($opt.data('credit-limit')) || 0;
            var used = parseFloat($opt.data('credit-used')) || 0;
            var nextUsed = roundMoney(used + balanceDue);
            var limitNote = limit > 0
                ? (' Credit used after this sale: ' + money(nextUsed) + ' / limit ' + money(limit) + '.')
                : '';
            Swal.fire({
                icon: 'question',
                title: 'Charge ' + money(balanceDue) + ' to account?',
                text: 'Customer will owe the unpaid balance.' + limitNote,
                showCancelButton: true,
                confirmButtonText: 'Yes, charge account',
                cancelButtonText: 'Cancel'
            }).then(function (result) {
                if (result.isConfirmed) {
                    submitSale(payments, { confirmedCredit: true });
                }
            });
            return;
        }

        var payload = cartPayload();
        payload.notes = $('#sx-pay-note').val();
        payload.service_type = $('#sx-pay-service').val();
        payload.payments = payments;
        payload.payment_amount = Math.min(t.grand, paySum);
        payload.payment_method = payments[0] ? payments[0].method : 'cash';
        payload.on_credit = balanceDue > 0.009 ? 1 : 0;
        if (balanceDue > 0.009) {
            payload.document_type = 'invoice';
        }
        $.ajax({
            url: orderUrl,
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
            data: payload
        }).done(function (data) {
            $('#sx-pos-pay-modal').modal('hide');
            // Refresh credit used for selected customer after a credit sale.
            if (balanceDue > 0.009) {
                var $opt = selectedCustomerOption();
                var used = parseFloat($opt.data('credit-used')) || 0;
                $opt.attr('data-credit-used', roundMoney(used + balanceDue));
            }
            resetCart();
            loadCatalog();
            if (data.receipt_url) {
                window.open(data.receipt_url, 'sx-pos-receipt', 'width=380,height=720');
            }
            if ($('#sx-pay-logout').val() === 'logout') {
                $('.pos-logout-form').first().trigger('submit');
                return;
            }
            var msg = data.receipt_number || data.invoice_number || data.number;
            if (balanceDue > 0.009) {
                msg = (msg || 'Sale') + ' — balance due ' + money(balanceDue);
            }
            Swal.fire({ icon: 'success', title: 'Sale saved', text: msg, timer: 1800, showConfirmButton: false });
        }).fail(function (xhr) {
            Swal.fire({ icon: 'error', title: 'Order failed', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Could not complete order.' });
        });
    }

    $('#sx-pay-credit').on('click', function () {
        if (!canSellOnCredit()) {
            Swal.fire({ icon: 'warning', title: 'Select a customer account', text: 'Walk-in cannot be charged on credit.' });
            return;
        }
        $('.pos-tender').val('0.00');
        refreshPayPanel();
        submitSale([], { confirmedCredit: false });
    });

    $('#sx-pos-pay-form').on('submit', function (e) {
        e.preventDefault();
        var built = buildPaymentsFromTenders();
        var paySum = built.payments.reduce(function (sum, row) { return sum + row.amount; }, 0);
        if (paySum <= 0 && !canSellOnCredit()) {
            Swal.fire({ icon: 'warning', title: 'Enter a payment amount' });
            return;
        }
        if (built.adjusted) {
            Swal.fire({
                icon: 'info',
                title: 'Split payment adjusted',
                text: 'Bank/M-Pesa was limited to the unpaid balance. Extra change must be cash only.'
            });
        }
        submitSale(built.payments);
    });

    function openHolds() {
        $('#sx-pos-holds-rows').html('<tr><td colspan="6">Loading...</td></tr>');
        $('#sx-pos-holds-modal').modal('show');
        $.getJSON(holdsUrl).done(function (rows) {
            if (!rows.length) {
                $('#sx-pos-holds-rows').html('<tr><td colspan="6">No held sales.</td></tr>');
                return;
            }
            var html = '';
            rows.forEach(function (row, i) {
                html += '<tr><td>' + (i + 1) + '</td><td>' + escapeHtml(row.number) + '</td><td>' + escapeHtml(row.customer) + '</td><td>' + row.total + '</td><td>' + row.held_at + '</td>';
                html += '<td><button type="button" class="btn btn-primary btn-xs sx-resume-hold" data-url="' + row.url + '">Resume</button></td></tr>';
            });
            $('#sx-pos-holds-rows').html(html);
        });
    }
    $('#sx-pos-holds-top, #sx-pos-holds-link').on('click', function (e) {
        e.preventDefault();
        openHolds();
    });
    function loadHold(url) {
        $.getJSON(url).done(function (data) {
            holdId = data.id;
            if ((parseFloat(data.discount_percent) || 0) > 0) {
                discountType = 'percent';
                discountValue = parseFloat(data.discount_percent) || 0;
            } else {
                discountType = 'fixed';
                discountValue = parseFloat(data.discount_amount) || 0;
            }
            if (data.customer_id) $('#sx-pos-customer').val(data.customer_id);
            if (data.due_date) $('#sx-pos-due').val(data.due_date);
            cart = (data.items || []).map(function (item) {
                return {
                    id: item.id,
                    line_key: String(item.id) + ':' + String(item.sell_as || item.unit_id || 0),
                    product_unit_id: item.unit_id || null,
                    sell_as: item.sell_as || 'base',
                    unit_name: item.unit_name || '',
                    name: item.name,
                    price: item.price,
                    wholesale_price: item.wholesale_price || 0,
                    tax_inclusive: !!item.tax_inclusive,
                    tax_rate: item.tax_rate || 0,
                    tax_amount: item.tax_amount || 0,
                    apply_tax: item.apply_tax !== false && item.apply_tax !== 0 && item.apply_tax !== '0',
                    type: 'R',
                    serial: '',
                    quantity: item.qty_sold || 1
                };
            });
            renderCart();
            $('#sx-pos-holds-modal').modal('hide');
        });
    }

    $(document).on('click', '.sx-resume-hold', function () {
        loadHold($(this).data('url'));
    });

    var holdParam = new URLSearchParams(window.location.search).get('hold');
    if (holdParam) {
        loadHold(@json(url('/pos/holds')) + '/' + encodeURIComponent(holdParam));
    }

    $(document).on('keydown', function (e) {
        if ($('#sx-pos-pay-modal').is(':visible')) {
            if (e.key === 'F1') { e.preventDefault(); $('#sx-pay-cash').focus().select(); }
            if (e.key === 'F2') { e.preventDefault(); $('#sx-pay-mpesa').focus().select(); }
            if (e.key === 'F3') { e.preventDefault(); $('#sx-pay-bank').focus().select(); }
            return;
        }
        if (e.key === 'F10') {
            e.preventDefault();
            $('#sx-pos-search').focus();
        }
        if (e.key === 'F4') {
            e.preventDefault();
            $('#sx-pos-hold').click();
        }
        if (e.key === 'F7') {
            e.preventDefault();
            openCustomer();
        }
    });

    renderCart();
    loadCatalog();
})(jQuery);
</script>
@endpush
