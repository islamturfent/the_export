<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">📈 Export Trade Finance & Factoring</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Pre-shipment working capital loans, invoice factoring, and Letter of Credit (L/C) discounting</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('applyModal').style.display='block'">
                    + Apply for Financing
                </button>
                <a href="<?= url('/finance') ?>" class="btn btn-sm btn-outline-dark">
                    ← Finance Hub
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
    <?php if ($msg = \Core\Session::flash('success')): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #dcfce7; border: 1px solid #4ade80; color: #166534;">
            ✅ <?= e($msg) ?>
        </div>
    <?php endif; ?>

    <!-- Information Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
        <div class="card" style="padding: 1.5rem; border-top: 3px solid #f68b1f;">
            <div style="font-size: 2rem; margin-bottom: 0.5rem;">🧾</div>
            <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">Invoice Factoring</h3>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.5;">
                Get up to 90% of your verified export invoice value advanced immediately upon shipping cargo. Eliminate 60-90 day open account wait times.
            </p>
        </div>
        <div class="card" style="padding: 1.5rem; border-top: 3px solid #0066cc;">
            <div style="font-size: 2rem; margin-bottom: 0.5rem;">🏭</div>
            <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">Pre-Shipment Working Capital</h3>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.5;">
                Secure financing to procure raw materials, fibers, and packaging needed to fulfill confirmed wholesale purchase orders.
            </p>
        </div>
        <div class="card" style="padding: 1.5rem; border-top: 3px solid #10b981;">
            <div style="font-size: 2rem; margin-bottom: 0.5rem;">📜</div>
            <h3 style="font-size: 1.1rem; font-weight: 700; color: #0c2340; margin-bottom: 0.25rem;">Letter of Credit (L/C) Discounting</h3>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.5;">
                Discount irrevocable export L/Cs issued by European or international banks into instant liquid cash with competitive interest rates.
            </p>
        </div>
    </div>

    <!-- Applications Table -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0;">📋 Financing Applications History (<?= count($applications) ?>)</h3>
            <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('applyModal').style.display='block'">+ New Application</button>
        </div>

        <?php if (empty($applications)): ?>
            <div style="padding: 3rem; text-align: center;">
                <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">No trade finance applications filed yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Application #</th>
                            <th>Facility Type</th>
                            <th>Related Order</th>
                            <th>Requested Amount</th>
                            <th>Approved Amount</th>
                            <th>Repayment Term</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td>
                                    <strong>#TFA-<?= (int)$app['id'] ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= date('M d, Y', strtotime($app['created_at'])) ?></div>
                                </td>
                                <td>
                                    <strong><?= str_replace('_', ' ', strtoupper(e($app['application_type']))) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-secondary);"><?= e($app['funding_partner'] ?: 'European Credit Fund') ?></div>
                                </td>
                                <td>
                                    <?php if ($app['order_number']): ?>
                                        <a href="<?= url('/orders/' . (int)$app['order_id']) ?>" style="color: inherit; text-decoration: underline; font-weight: 600;">
                                            <?= e($app['order_number']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">Independent Facility</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= e($app['currency']) ?> $<?= number_format((float)$app['requested_amount'], 2) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">Invoice: $<?= number_format((float)$app['invoice_amount'], 2) ?></div>
                                </td>
                                <td>
                                    <?php if ($app['approved_amount'] !== null): ?>
                                        <strong style="color: #10b981; font-size: 0.95rem;">
                                            <?= e($app['currency']) ?> $<?= number_format((float)$app['approved_amount'], 2) ?>
                                        </strong>
                                        <?php if ($app['interest_rate_pct']): ?>
                                            <span style="font-size: 0.75rem; color: var(--text-muted); display: block;">@ <?= (float)$app['interest_rate_pct'] ?>% p.a.</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= (int)$app['repayment_term_days'] ?> Days</td>
                                <td>
                                    <?php
                                        $badges = [
                                            'submitted' => 'background: #fef3c7; color: #92400e;',
                                            'under_review' => 'background: #dbeafe; color: #1e40af;',
                                            'approved' => 'background: #ccfbf1; color: #115e59;',
                                            'funded' => 'background: #dcfce7; color: #166534;',
                                            'rejected' => 'background: #fee2e2; color: #991b1b;',
                                            'repaid' => 'background: #f1f5f9; color: #475569;',
                                        ];
                                        $style = $badges[$app['status']] ?? 'background: var(--bg-surface);';
                                    ?>
                                    <span class="badge" style="<?= $style ?> font-weight: 700;">
                                        <?= str_replace('_', ' ', strtoupper(e($app['status']))) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Apply for Financing -->
<div id="applyModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); overflow-y: auto;">
    <div style="background: var(--bg-main); max-width: 550px; margin: 3rem auto; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
        <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 1rem;">Apply for Export Financing / Factoring</h3>
        <form action="<?= url('/finance/trade-finance/apply') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Financing Product Type</label>
                <select name="application_type" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;">
                    <option value="invoice_factoring">Invoice Factoring (Post-Shipment Receivable Advance)</option>
                    <option value="pre_shipment_finance">Pre-Shipment Working Capital Loan</option>
                    <option value="letter_of_credit_discounting">Letter of Credit (L/C) Discounting</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Link to Confirmed Order (Optional)</label>
                <select name="order_id" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;">
                    <option value="">-- Standalone Invoice (No platform order) --</option>
                    <?php foreach ($orders as $ord): ?>
                        <option value="<?= (int)$ord['id'] ?>">
                            <?= e($ord['order_number']) ?> (<?= e($ord['currency']) ?> $<?= number_format((float)$ord['total_amount'], 2) ?> - <?= e($ord['buyer_name']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Total Invoice Amount *</label>
                    <input type="number" step="0.01" min="1000" name="invoice_amount" value="50000" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;">
                </div>
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Requested Advance *</label>
                    <input type="number" step="0.01" min="1000" name="requested_amount" value="40000" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Currency</label>
                    <select name="currency" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;">
                        <option value="USD">USD ($)</option>
                        <option value="EUR">EUR (€)</option>
                        <option value="GBP">GBP (£)</option>
                    </select>
                </div>
                <div>
                    <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Repayment Term (Days)</label>
                    <select name="repayment_term_days" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;">
                        <option value="30">30 Days</option>
                        <option value="60">60 Days</option>
                        <option value="90" selected>90 Days</option>
                        <option value="120">120 Days</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Commercial Notes / Collateral</label>
                <textarea name="notes" rows="2" class="form-control" placeholder="Buyer credit rating, Bill of Lading copy reference, or customs registration..." style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="btn btn-outline-dark" onclick="document.getElementById('applyModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 700;">Submit Application</button>
            </div>
        </form>
    </div>
</div>
