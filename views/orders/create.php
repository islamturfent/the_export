<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">📑 Draft Commercial Export Order</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Issue purchase order contract, define Incoterms, and establish milestone payment schedules</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/orders') ?>" class="btn btn-sm btn-outline-dark">
                    ← Back to Orders
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Flash Messages -->
    <?php if ($msg = \Core\Session::flash('error')): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #fee2e2; border: 1px solid #f87171; color: #991b1b;">
            ⚠️ <?= e($msg) ?>
        </div>
    <?php endif; ?>

    <form action="<?= url('/orders/store') ?>" method="POST" id="orderForm">
        <?= csrf_field() ?>
        <?php if ($quotation): ?>
            <input type="hidden" name="quotation_id" value="<?= (int)$quotation['id'] ?>">
            <input type="hidden" name="rfq_id" value="<?= (int)$quotation['rfq_id'] ?>">
        <?php endif; ?>

        <!-- Contract Parties & Terms -->
        <div class="card" style="padding: 2rem; margin-bottom: 2rem;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem;">1. Commercial Terms & Counterpart</h3>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem;">
                <div class="form-group">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">Supplier / Manufacturer *</label>
                    <?php if ($quotation): ?>
                        <input type="hidden" name="supplier_company_id" value="<?= (int)$quotation['company_id'] ?>">
                        <input type="text" readonly class="form-control" value="<?= e($quotation['supplier_name']) ?> (<?= e($quotation['supplier_country']) ?>)" style="background: var(--bg-surface); font-weight: 600;">
                    <?php else: ?>
                        <select name="supplier_company_id" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                            <option value="">-- Select Verified Supplier --</option>
                            <?php foreach ($suppliers as $sup): ?>
                                <option value="<?= (int)$sup['id'] ?>"><?= e($sup['name']) ?> (<?= e($sup['country_code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">Incoterms 2020 *</label>
                    <select name="incoterm" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                        <option value="FOB" selected>FOB - Free on Board (Named Port of Loading)</option>
                        <option value="CIF">CIF - Cost, Insurance and Freight (Named Destination Port)</option>
                        <option value="CFR">CFR - Cost and Freight</option>
                        <option value="EXW">EXW - Ex Works (Factory Floor)</option>
                        <option value="DDP">DDP - Delivered Duty Paid</option>
                        <option value="DAP">DAP - Delivered at Place</option>
                        <option value="FCA">FCA - Free Carrier</option>
                    </select>
                </div>

                <div class="form-group">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">Payment Terms *</label>
                    <select name="payment_terms" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                        <option value="30_advance_70_bl" selected>30% Advance T/T, 70% Balance against Copy of B/L</option>
                        <option value="20_advance_80_ready">20% Advance, 80% upon Pre-Shipment Inspection Passed</option>
                        <option value="lc_at_sight">100% Irrevocable Letter of Credit (L/C at Sight)</option>
                        <option value="100_advance">100% Advance Payment</option>
                        <option value="net_30">Net 30 Days Open Account (Trade Credit)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">Contract Currency</label>
                    <select name="currency" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                        <option value="USD" selected>USD ($)</option>
                        <option value="EUR">EUR (€)</option>
                        <option value="GBP">GBP (£)</option>
                        <option value="TRY">TRY (₺)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">Destination Country (ISO) *</label>
                    <input type="text" name="destination_country" maxlength="3" value="<?= e($quotation['target_country'] ?? 'DE') ?>" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem; text-transform: uppercase;">
                </div>

                <div class="form-group">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">Destination Port (POD)</label>
                    <input type="text" name="destination_port" placeholder="e.g. Port of Hamburg or Frankfurt Airport" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                </div>
            </div>
        </div>

        <!-- Order Items Section -->
        <div class="card" style="padding: 2rem; margin-bottom: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                <div>
                    <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0;">2. Contract Line Items & Commercial Value</h3>
                    <p style="font-size: 0.8rem; color: var(--text-secondary); margin: 0.25rem 0 0;">Specify wholesale quantities, HS codes, and unit prices</p>
                </div>
                <button type="button" class="btn btn-sm btn-outline-dark" onclick="addOrderItemRow()">+ Add Another Line Item</button>
            </div>

            <div class="table-responsive">
                <table class="table" id="itemsTable" style="font-size: 0.85rem;">
                    <thead>
                        <tr>
                            <th style="width: 35%;">Product Title / Specification</th>
                            <th style="width: 15%;">SKU</th>
                            <th style="width: 15%;">HS Code</th>
                            <th style="width: 15%;">Quantity</th>
                            <th style="width: 20%;">Unit Price ($)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($quotation): ?>
                            <tr>
                                <td>
                                    <input type="text" name="item_title[]" value="<?= e($quotation['rfq_title']) ?>" required class="form-control" style="font-size: 0.85rem; padding: 0.45rem;">
                                </td>
                                <td><input type="text" name="item_sku[]" placeholder="SKU" class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
                                <td><input type="text" name="item_hs_code[]" placeholder="HS Code" class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
                                <td><input type="number" name="item_quantity[]" value="<?= (int)$quotation['quantity'] ?>" min="1" required class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
                                <td><input type="number" step="0.01" name="item_unit_price[]" value="<?= (float)$quotation['unit_price'] ?>" min="0" required class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td>
                                    <input type="text" name="item_title[]" placeholder="e.g. 100% Organic Cotton T-Shirts, 180 GSM" required class="form-control" style="font-size: 0.85rem; padding: 0.45rem;">
                                </td>
                                <td><input type="text" name="item_sku[]" placeholder="e.g. SKU-1001" class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
                                <td><input type="text" name="item_hs_code[]" placeholder="6109.10" class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
                                <td><input type="number" name="item_quantity[]" value="1000" min="1" required class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
                                <td><input type="number" step="0.01" name="item_unit_price[]" value="4.50" min="0" required class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Additional Notes -->
        <div class="card" style="padding: 2rem; margin-bottom: 2rem;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem;">3. Special Contract Conditions & Instructions</h3>
            <textarea name="notes" rows="3" class="form-control" placeholder="Packaging requirements, export palletizing (Euro-pallets), barcode labeling, and container loading instructions..." style="width: 100%; border-radius: 6px; padding: 0.75rem; font-size: 0.85rem;"></textarea>
        </div>

        <!-- Actions -->
        <div style="display: flex; justify-content: flex-end; gap: 1rem;">
            <a href="<?= url('/orders') ?>" class="btn btn-outline-dark">Cancel</a>
            <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2.5rem; font-weight: 700;">
                📝 Issue Commercial Purchase Order
            </button>
        </div>
    </form>
</div>

<script>
function addOrderItemRow() {
    var tbody = document.querySelector('#itemsTable tbody');
    var tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="text" name="item_title[]" placeholder="Item description" required class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
        <td><input type="text" name="item_sku[]" placeholder="SKU" class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
        <td><input type="text" name="item_hs_code[]" placeholder="HS Code" class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
        <td><input type="number" name="item_quantity[]" value="500" min="1" required class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
        <td><input type="number" step="0.01" name="item_unit_price[]" value="10.00" min="0" required class="form-control" style="font-size: 0.85rem; padding: 0.45rem;"></td>
    `;
    tbody.appendChild(tr);
}
</script>
