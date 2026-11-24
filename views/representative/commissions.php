<div class="hero" style="padding: 2.5rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="hero-pill" style="margin-bottom: 0.75rem;">
                    <span>💰 Commercial Agency Commission Ledger</span>
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">Commission Earnings & Payout Ledger</h1>
                <p style="color: #cbd5e1; max-width: 700px; font-size: 1rem;">
                    Track international sales commissions, order milestones, and partner settlement payouts for <strong><?= e($activeCompany['name']) ?></strong>.
                </p>
            </div>
            <div style="display: flex; gap: 0.75rem;">
                <button type="button" class="btn btn-primary" onclick="document.getElementById('new-claim-card').scrollIntoView({behavior: 'smooth'})">
                    + Log Commission Claim
                </button>
                <a href="<?= url('/network/agreements') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.25);">
                    📜 Agreements
                </a>
            </div>
        </div>

        <!-- Metric Financial Indicators -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-top: 2rem;">
            <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 1rem 1.25rem;">
                <div style="font-size: 0.85rem; color: #94a3b8;">Total Earned / Accrued</div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #38bdf8; margin-top: 0.25rem;">
                    $<?= number_format($metrics['total_earned'] ?? 0, 2) ?>
                </div>
            </div>
            <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 1rem 1.25rem;">
                <div style="font-size: 0.85rem; color: #94a3b8;">Total Paid Out (Settled)</div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #4ade80; margin-top: 0.25rem;">
                    $<?= number_format($metrics['total_paid'] ?? 0, 2) ?>
                </div>
            </div>
            <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 1rem 1.25rem;">
                <div style="font-size: 0.85rem; color: #94a3b8;">Pending Settlement Balance</div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #facc15; margin-top: 0.25rem;">
                    $<?= number_format($metrics['total_pending'] ?? 0, 2) ?>
                </div>
            </div>
            <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 1rem 1.25rem;">
                <div style="font-size: 0.85rem; color: #94a3b8;">Facilitated Export Volume</div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #e2e8f0; margin-top: 0.25rem;">
                    $<?= number_format($metrics['total_deal_volume'] ?? 0, 2) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Commission Ledger Table -->
    <div class="card" style="padding: 0; overflow: hidden; margin-bottom: 2.5rem;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700;">Commission Transactions & Settlements (<?= count($payouts) ?>)</h3>
        </div>

        <?php if (empty($payouts)): ?>
            <div style="padding: 3rem 1.5rem; text-align: center; color: var(--text-muted);">
                <h4>No commission claims recorded yet</h4>
                <p>Record a commission claim below when an order or shipment milestone is reached.</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                    <thead>
                        <tr style="background: var(--bg-surface); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">
                            <th style="padding: 0.85rem 1.25rem;">Order Ref & Date</th>
                            <th style="padding: 0.85rem 1rem;">Producer / Manufacturer</th>
                            <th style="padding: 0.85rem 1rem;">Representative / Agent</th>
                            <th style="padding: 0.85rem 1rem;">Order Deal Value</th>
                            <th style="padding: 0.85rem 1rem;">Rate</th>
                            <th style="padding: 0.85rem 1rem;">Commission Due</th>
                            <th style="padding: 0.85rem 1rem;">Status</th>
                            <th style="padding: 0.85rem 1.25rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payouts as $p): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 1rem 1.25rem;">
                                    <strong><?= e($p['order_reference']) ?></strong>
                                    <div style="font-size: 0.78rem; color: var(--text-muted);">
                                        <?= date('d.m.Y', strtotime($p['created_at'])) ?>
                                        <?php if (!empty($p['deal_title'])): ?>
                                            &bull; <?= e($p['deal_title']) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <strong><?= e($p['producer_name']) ?></strong>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <strong><?= e($p['representative_name']) ?></strong>
                                </td>

                                <td style="padding: 1rem 1rem; font-weight: 700;">
                                    <?= e($p['currency']) ?> $<?= number_format((float)$p['deal_amount'], 2) ?>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <?= (float)$p['commission_rate'] ?>%
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <strong style="color: #10b981; font-size: 1.05rem;">
                                        <?= e($p['currency']) ?> $<?= number_format((float)$p['commission_amount'], 2) ?>
                                    </strong>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <?php 
                                        $statusColors = [
                                            'approved' => 'background: #dbeafe; color: #1e40af;',
                                            'paid' => 'background: #dcfce7; color: #166534;',
                                            'pending' => 'background: #fef3c7; color: #92400e;',
                                            'disputed' => 'background: #fee2e2; color: #991b1b;'
                                        ];
                                    ?>
                                    <span class="badge" style="<?= $statusColors[$p['status']] ?? '' ?> font-size: 0.8rem; text-transform: uppercase;">
                                        <?= e($p['status']) ?>
                                    </span>
                                    <?php if ($p['status'] === 'paid' && !empty($p['payment_date'])): ?>
                                        <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 2px;">
                                            Settled: <?= date('d.m.Y', strtotime($p['payment_date'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td style="padding: 1rem 1.25rem; text-align: right;">
                                    <div style="display: flex; gap: 6px; justify-content: flex-end;">
                                        <?php if ($p['status'] === 'pending'): ?>
                                            <form action="<?= url('/network/commissions/' . $p['id'] . '/status') ?>" method="POST" style="margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="approved">
                                                <button type="submit" class="btn btn-sm btn-outline">Approve</button>
                                            </form>
                                        <?php elseif ($p['status'] === 'approved'): ?>
                                            <form action="<?= url('/network/commissions/' . $p['id'] . '/status') ?>" method="POST" style="margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="paid">
                                                <button type="submit" class="btn btn-sm btn-primary">Mark as Paid</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Log Commission Claim Form -->
    <div id="new-claim-card" class="card" style="max-width: 800px;">
        <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1.25rem;">+ Log Commission Claim on Completed Order</h3>

        <form action="<?= url('/network/commissions/store') ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Associated Representation Agreement *</label>
                <select name="agreement_id" class="form-select" required>
                    <option value="">Select agreement...</option>
                    <?php foreach ($agreements as $ag): ?>
                        <option value="<?= (int)$ag['id'] ?>">
                            #AGR-<?= str_pad((string)$ag['id'], 4, '0', STR_PAD_LEFT) ?> &bull; 
                            <?= e($ag['producer_name']) ?> &harr; <?= e($ag['representative_name']) ?> 
                            (<?= (float)$ag['commission_rate'] ?>% rate &bull; <?= e(implode(', ', $ag['authorized_countries_array'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Order Reference / Invoice Number *</label>
                    <input type="text" name="order_reference" class="form-control" placeholder="e.g. ORD-2026-EXPORT-992" required>
                </div>

                <div class="form-group">
                    <label class="form-label">FOB / CIF Deal Amount (USD) *</label>
                    <input type="number" step="0.01" name="deal_amount" class="form-control" placeholder="100000.00" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Notes & Shipment Settlement References</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Letter of credit number, customs bill of lading reference, or milestone terms..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-lg">Submit Commission Claim</button>
        </form>
    </div>
</div>
