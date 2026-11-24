<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">⚖️ Trade Dispute Resolution & Arbitration</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Fair, evidence-based commercial mediation conforming to ICC International Arbitration standards</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/orders') ?>" class="btn btn-sm btn-primary">
                    Orders Board
                </a>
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

    <!-- Overview Banner -->
    <div class="card" style="padding: 1.5rem; background: var(--bg-surface); border-left: 4px solid #ef4444; margin-bottom: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h3 style="font-size: 1.05rem; font-weight: 700; color: #991b1b; margin-bottom: 0.25rem;">
                    🛡️ Protected Escrow Guarantee
                </h3>
                <p style="font-size: 0.85rem; color: var(--text-secondary); margin: 0; line-height: 1.4;">
                    When an official dispute is opened, held escrow funds for the order are immediately frozen to protect both parties. An independent neutral mediator evaluates laboratory test reports, photos, and Bill of Lading records to issue a binding award.
                </p>
            </div>
        </div>
    </div>

    <!-- Disputes Table -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0;">📋 Dispute Cases History (<?= count($disputes) ?>)</h3>
        </div>

        <?php if (empty($disputes)): ?>
            <div style="padding: 3rem; text-align: center;">
                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🕊️</div>
                <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.25rem;">Zero Active Disputes</h4>
                <p style="color: var(--text-secondary); font-size: 0.85rem; margin: 0;">All transactions are running cleanly without pending arbitration claims.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Case #</th>
                            <th>Order</th>
                            <th>Parties (Claimant vs Respondent)</th>
                            <th>Dispute Reason</th>
                            <th>Claimed Amount</th>
                            <th>Settlement Award</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($disputes as $d): ?>
                            <tr>
                                <td>
                                    <strong>#DSP-<?= (int)$d['id'] ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);"><?= date('M d, Y', strtotime($d['created_at'])) ?></div>
                                </td>
                                <td>
                                    <a href="<?= url('/orders/' . (int)$d['order_id']) ?>" style="font-weight: 700; color: inherit; text-decoration: underline;">
                                        <?= e($d['order_number']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div>Claimant: <strong><?= e($d['complainant_name']) ?></strong></div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">Respondent: <?= e($d['respondent_name']) ?></div>
                                </td>
                                <td>
                                    <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-weight: 600; text-transform: uppercase;">
                                        <?= str_replace('_', ' ', e($d['dispute_reason'])) ?>
                                    </span>
                                    <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 2px;">
                                        <?= e(mb_strimwidth($d['description'], 0, 70, '...')) ?>
                                    </div>
                                </td>
                                <td>
                                    <strong style="color: #ef4444;">
                                        <?= e($d['currency']) ?> $<?= number_format((float)$d['claimed_amount'], 2) ?>
                                    </strong>
                                </td>
                                <td>
                                    <?php if ((float)$d['settlement_amount'] > 0): ?>
                                        <strong style="color: #10b981;">
                                            <?= e($d['currency']) ?> $<?= number_format((float)$d['settlement_amount'], 2) ?>
                                        </strong>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                        $badges = [
                                            'opened' => 'background: #fee2e2; color: #991b1b;',
                                            'in_mediation' => 'background: #fef3c7; color: #92400e;',
                                            'settled_full_refund' => 'background: #dcfce7; color: #166534;',
                                            'settled_partial_refund' => 'background: #dbeafe; color: #1e40af;',
                                            'dismissed' => 'background: #f1f5f9; color: #475569;',
                                        ];
                                        $style = $badges[$d['status']] ?? 'background: var(--bg-surface);';
                                    ?>
                                    <span class="badge" style="<?= $style ?> font-weight: 700;">
                                        <?= str_replace('_', ' ', strtoupper(e($d['status']))) ?>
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
