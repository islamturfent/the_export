<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-weight: 700;">
                        Escrow Vault #<?= (int)$escrow['id'] ?>
                    </span>
                    <span class="badge badge-verified">
                        Status: <?= str_replace('_', ' ', strtoupper(e($escrow['status']))) ?>
                    </span>
                </div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">Order: <?= e($order['order_number']) ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">
                    Buyer: <strong><?= e($order['buyer_name']) ?></strong> ⇄ Supplier: <strong><?= e($order['supplier_name']) ?></strong>
                </p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/orders/' . (int)$order['id']) ?>" class="btn btn-sm btn-outline-dark">
                    ← Order Hub
                </a>
                <a href="<?= url('/finance') ?>" class="btn btn-sm btn-outline-dark">
                    Finance Hub
                </a>
                <a href="<?= url('/finance/disputes/create/' . (int)$order['id']) ?>" class="btn btn-sm btn-outline-dark" style="color: #ef4444;">
                    ⚖️ Open Dispute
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

    <!-- Vault Financial Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card" style="padding: 1.25rem;">
            <div style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">Total Contract Value</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #0c2340; margin-top: 0.25rem;">
                <?= e($escrow['currency']) ?> $<?= number_format((float)$escrow['total_amount'], 2) ?>
            </div>
        </div>

        <div class="card" style="padding: 1.25rem; border-left: 4px solid #2563eb;">
            <div style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">Held in Escrow (Locked)</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #2563eb; margin-top: 0.25rem;">
                <?= e($escrow['currency']) ?> $<?= number_format((float)$escrow['held_amount'], 2) ?>
            </div>
        </div>

        <div class="card" style="padding: 1.25rem; border-left: 4px solid #10b981;">
            <div style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">Released to Supplier</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #10b981; margin-top: 0.25rem;">
                <?= e($escrow['currency']) ?> $<?= number_format((float)$escrow['released_amount'], 2) ?>
            </div>
        </div>

        <div class="card" style="padding: 1.25rem; border-left: 4px solid #f59e0b;">
            <div style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase;">Refunded / Disputed</div>
            <div style="font-size: 1.75rem; font-weight: 800; color: #f59e0b; margin-top: 0.25rem;">
                <?= e($escrow['currency']) ?> $<?= number_format((float)$escrow['refunded_amount'], 2) ?>
            </div>
        </div>
    </div>

    <!-- Buyer Funding Action (If pending deposit) -->
    <?php if ($isBuyer && (float)$escrow['held_amount'] < (float)$escrow['total_amount']): ?>
        <div class="card" style="padding: 1.5rem; margin-bottom: 2rem; background: rgba(37, 99, 235, 0.05); border: 1px solid rgba(37, 99, 235, 0.2);">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; color: #1e40af; margin-bottom: 0.25rem;">🔒 Fund Escrow Account</h3>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin: 0;">
                        Deposit the contract funds into the secure escrow vault to greenlight factory production.
                    </p>
                </div>
                <form action="<?= url('/finance/escrow/' . (int)$order['id'] . '/fund') ?>" method="POST" style="margin: 0; display: flex; gap: 0.5rem;">
                    <?= csrf_field() ?>
                    <input type="number" step="0.01" name="amount" value="<?= (float)$escrow['total_amount'] - (float)$escrow['held_amount'] ?>" class="form-control" style="width: 140px; font-weight: 700; font-size: 0.9rem;">
                    <button type="submit" class="btn btn-primary" style="font-weight: 700;">Deposit Funds</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Milestone Release Table -->
    <div class="card" style="padding: 0; margin-bottom: 2rem; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.1rem; font-weight: 700; margin: 0;">📋 Milestone Release Conditions & Triggers</h3>
            <span style="font-size: 0.8rem; color: var(--text-muted);">Controlled release upon milestone fulfillment</span>
        </div>

        <div class="table-responsive">
            <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                <thead>
                    <tr>
                        <th>Milestone Condition</th>
                        <th>Share (%)</th>
                        <th>Amount</th>
                        <th>Payment Status</th>
                        <th>Escrow Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($milestones as $m): ?>
                        <tr>
                            <td>
                                <strong><?= e($m['title']) ?></strong>
                            </td>
                            <td><?= (float)$m['percentage'] ?>%</td>
                            <td><strong><?= e($m['currency']) ?> $<?= number_format((float)$m['amount'], 2) ?></strong></td>
                            <td>
                                <span class="badge <?= $m['status'] === 'verified' ? 'badge-verified' : 'badge-supplier' ?>">
                                    <?= ucfirst(e($m['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isBuyer && (float)$escrow['held_amount'] >= (float)$m['amount'] && $m['status'] !== 'verified'): ?>
                                    <form action="<?= url('/finance/escrow/' . (int)$order['id'] . '/release/' . (int)$m['id']) ?>" method="POST" onsubmit="return confirm('Release <?= e($m['currency']) ?> $<?= number_format((float)$m['amount'], 2) ?> to supplier?');" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-primary" style="font-size: 0.75rem; padding: 4px 10px; font-weight: 700;">
                                            🔓 Authorize & Release Funds
                                        </button>
                                    </form>
                                <?php elseif ($m['status'] === 'verified'): ?>
                                    <span style="color: #10b981; font-weight: 700; font-size: 0.8rem;">✓ Released to Supplier</span>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: 0.75rem;">Awaiting escrow funding</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Escrow Transactions Ledger -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color);">
            <h3 style="font-size: 1.1rem; font-weight: 700; margin: 0;">📜 Vault Audit Ledger</h3>
        </div>

        <?php if (empty($transactions)): ?>
            <div style="padding: 2.5rem; text-align: center;">
                <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">No vault movements recorded yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Operation</th>
                            <th>Reference</th>
                            <th>Amount</th>
                            <th>Authorized By</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $tx): ?>
                            <tr>
                                <td style="color: var(--text-muted);"><?= date('Y-m-d H:i', strtotime($tx['created_at'])) ?></td>
                                <td>
                                    <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-weight: 700; text-transform: uppercase;">
                                        <?= str_replace('_', ' ', e($tx['transaction_type'])) ?>
                                    </span>
                                </td>
                                <td><code><?= e($tx['reference_code']) ?></code></td>
                                <td>
                                    <strong><?= e($tx['currency']) ?> $<?= number_format((float)$tx['amount'], 2) ?></strong>
                                </td>
                                <td><?= e($tx['first_name'] . ' ' . $tx['last_name']) ?></td>
                                <td style="color: var(--text-secondary);"><?= e($tx['notes'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
