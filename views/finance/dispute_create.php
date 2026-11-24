<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">⚖️ File Commercial Dispute</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Submit formal arbitration claim for Order #<?= e($order['order_number']) ?></p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/orders/' . (int)$order['id']) ?>" class="btn btn-sm btn-outline-dark">
                    ← Back to Order
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 800px; margin: 0 auto;">
    <!-- Flash Messages -->
    <?php if ($msg = \Core\Session::flash('error')): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #fee2e2; border: 1px solid #f87171; color: #991b1b;">
            ⚠️ <?= e($msg) ?>
        </div>
    <?php endif; ?>

    <div class="card" style="padding: 2rem; border-top: 4px solid #ef4444;">
        <form action="<?= url('/finance/disputes/store/' . (int)$order['id']) ?>" method="POST">
            <?= csrf_field() ?>

            <div style="background: var(--bg-surface); padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; border: 1px solid var(--border-color);">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                    <div>
                        <span style="font-size: 0.8rem; color: var(--text-muted);">Contract Reference:</span>
                        <strong style="display: block; font-size: 1.1rem;"><?= e($order['order_number']) ?></strong>
                    </div>
                    <div>
                        <span style="font-size: 0.8rem; color: var(--text-muted);">Total Contract:</span>
                        <strong style="display: block; font-size: 1.1rem; color: var(--brand-primary);">
                            <?= e($order['currency']) ?> $<?= number_format((float)$order['total_amount'], 2) ?>
                        </strong>
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Primary Reason for Claim *</label>
                <select name="dispute_reason" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem; font-size: 0.85rem;">
                    <option value="quality_defect">Severe Quality Defect (Failed AQL 2.5 standards / material mismatch)</option>
                    <option value="non_delivery">Non-Delivery (Cargo not dispatched within contract terms)</option>
                    <option value="shipment_delay">Unacceptable Shipment Delay (Violating confirmed delivery schedule)</option>
                    <option value="incorrect_quantity">Short-Shipped / Incorrect Quantity</option>
                    <option value="documentation_failure">Missing Export Documentation (B/L, Certificate of Origin, Phytosanitary)</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Claimed Compensation Amount (<?= e($order['currency']) ?>) *</label>
                <input type="number" step="0.01" min="1" max="<?= (float)$order['total_amount'] ?>" name="claimed_amount" value="<?= (float)$order['total_amount'] ?>" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem; font-size: 0.85rem; font-weight: 700;">
                <small style="color: var(--text-muted); font-size: 0.75rem;">Cannot exceed total contract value.</small>
            </div>

            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Detailed Statement of Claim & Evidentiary Summary *</label>
                <textarea name="description" rows="5" required class="form-control" placeholder="Provide factual chronology: date samples were inspected, specific defects encountered, discrepancy with signed Proforma specifications, and attempts to resolve amicably..." style="width: 100%; border-radius: 6px; padding: 0.75rem; font-size: 0.85rem; line-height: 1.5;"></textarea>
            </div>

            <div style="background: #fef2f2; border: 1px solid #fecaca; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: 0.8rem; color: #991b1b; line-height: 1.5;">
                ⚠️ <strong>Important Notice:</strong> Filing a dispute freezes all held escrow milestone payouts immediately. A neutral arbitration officer will review the contract, SGS inspection reports, and Bill of Lading records to render a final settlement.
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 1rem;">
                <a href="<?= url('/orders/' . (int)$order['id']) ?>" class="btn btn-outline-dark">Cancel</a>
                <button type="submit" class="btn btn-primary" style="background: #ef4444; color: #fff; font-weight: 700; border-color: #ef4444; padding: 0.75rem 2rem;">
                    ⚖️ Submit Formal Dispute
                </button>
            </div>
        </form>
    </div>
</div>
