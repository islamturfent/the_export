<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">💳 Multi-Currency Wallet & Escrow Vault</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Manage international B2B funds, secure escrow milestone releases, and currency balances</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/finance/trade-finance') ?>" class="btn btn-sm btn-outline-dark">
                    📈 Export Factoring & Loans
                </a>
                <a href="<?= url('/finance/disputes') ?>" class="btn btn-sm btn-outline-dark">
                    ⚖️ Dispute Resolution
                </a>
                <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('depositModal').style.display='block'">
                    + Deposit Funds
                </button>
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

    <!-- Multi-Currency Wallet Balances Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
        
        <!-- USD Balance -->
        <div class="card" style="padding: 1.5rem; border-top: 4px solid #2563eb;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">USD Balance</span>
                <span style="font-size: 1.25rem;">💵</span>
            </div>
            <div style="font-size: 1.85rem; font-weight: 800; color: #0c2340;">
                $<?= number_format((float)$wallet['balance_usd'], 2) ?>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem;">
                United States Dollar
            </div>
        </div>

        <!-- EUR Balance -->
        <div class="card" style="padding: 1.5rem; border-top: 4px solid #0066cc;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">EUR Balance</span>
                <span style="font-size: 1.25rem;">💶</span>
            </div>
            <div style="font-size: 1.85rem; font-weight: 800; color: #0c2340;">
                €<?= number_format((float)$wallet['balance_eur'], 2) ?>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem;">
                European Union Euro
            </div>
        </div>

        <!-- GBP Balance -->
        <div class="card" style="padding: 1.5rem; border-top: 4px solid #8b5cf6;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">GBP Balance</span>
                <span style="font-size: 1.25rem;">💷</span>
            </div>
            <div style="font-size: 1.85rem; font-weight: 800; color: #0c2340;">
                £<?= number_format((float)$wallet['balance_gbp'], 2) ?>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem;">
                British Pound Sterling
            </div>
        </div>

        <!-- TRY Balance -->
        <div class="card" style="padding: 1.5rem; border-top: 4px solid #f68b1f;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <span style="font-size: 0.8rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">TRY Balance</span>
                <span style="font-size: 1.25rem;">₺</span>
            </div>
            <div style="font-size: 1.85rem; font-weight: 800; color: #0c2340;">
                ₺<?= number_format((float)$wallet['balance_try'], 2) ?>
            </div>
            <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem;">
                Turkish Lira
            </div>
        </div>

    </div>

    <!-- Active Escrow Vaults Section -->
    <div class="card" style="padding: 0; margin-bottom: 2.5rem; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0;">🛡️ Active Escrow Vaults (<?= count($escrows) ?>)</h3>
            <span style="font-size: 0.8rem; color: var(--text-muted);">Protected milestone funds held until inspection & B/L verified</span>
        </div>

        <?php if (empty($escrows)): ?>
            <div style="padding: 3rem; text-align: center;">
                <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">No active escrow accounts for your commercial orders yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Buyer / Supplier</th>
                            <th>Total Contract</th>
                            <th>Currently Held</th>
                            <th>Released to Supplier</th>
                            <th>Vault Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($escrows as $esc): ?>
                            <tr>
                                <td>
                                    <strong><?= e($esc['order_number']) ?></strong>
                                    <span class="badge" style="background: var(--bg-surface); font-size: 0.7rem;"><?= e($esc['incoterm']) ?></span>
                                </td>
                                <td>
                                    <div>Buyer: <strong><?= e($esc['buyer_name']) ?></strong></div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted);">Supplier: <?= e($esc['supplier_name']) ?></div>
                                </td>
                                <td>
                                    <strong><?= e($esc['currency']) ?> $<?= number_format((float)$esc['total_amount'], 2) ?></strong>
                                </td>
                                <td>
                                    <strong style="color: #2563eb; font-size: 0.95rem;">
                                        <?= e($esc['currency']) ?> $<?= number_format((float)$esc['held_amount'], 2) ?>
                                    </strong>
                                </td>
                                <td>
                                    <span style="color: var(--brand-primary); font-weight: 700;">
                                        <?= e($esc['currency']) ?> $<?= number_format((float)$esc['released_amount'], 2) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                        $statusBadges = [
                                            'pending_deposit' => 'background: #fef3c7; color: #92400e;',
                                            'funded' => 'background: #dbeafe; color: #1e40af;',
                                            'partially_released' => 'background: #e0e7ff; color: #3730a3;',
                                            'fully_released' => 'background: #dcfce7; color: #166534;',
                                            'disputed' => 'background: #fee2e2; color: #991b1b;',
                                            'refunded' => 'background: #f1f5f9; color: #475569;',
                                        ];
                                        $style = $statusBadges[$esc['status']] ?? 'background: var(--bg-surface);';
                                    ?>
                                    <span class="badge" style="<?= $style ?> font-weight: 700;">
                                        <?= str_replace('_', ' ', strtoupper(e($esc['status']))) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?= url('/finance/escrow/' . (int)$esc['order_id']) ?>" class="btn btn-sm btn-outline-dark" style="font-size: 0.75rem; padding: 4px 8px;">
                                        Manage Vault &rarr;
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Wallet Transactions Ledger -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0;">📜 Enterprise Transaction Ledger</h3>
            <span style="font-size: 0.8rem; color: var(--text-muted);">Audited financial records</span>
        </div>

        <?php if (empty($transactions)): ?>
            <div style="padding: 3rem; text-align: center;">
                <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">No wallet transactions recorded yet.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Reference</th>
                            <th>Amount</th>
                            <th>Balance After</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $tx): ?>
                            <tr>
                                <td style="color: var(--text-muted);"><?= date('Y-m-d H:i', strtotime($tx['created_at'])) ?></td>
                                <td>
                                    <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-weight: 700; text-transform: uppercase;">
                                        <?= str_replace('_', ' ', e($tx['type'])) ?>
                                    </span>
                                </td>
                                <td><code><?= e($tx['reference']) ?></code></td>
                                <td>
                                    <?php $isCredit = (float)$tx['amount'] >= 0; ?>
                                    <strong style="color: <?= $isCredit ? '#10b981' : '#ef4444' ?>;">
                                        <?= $isCredit ? '+' : '' ?><?= e($tx['currency']) ?> <?= number_format((float)$tx['amount'], 2) ?>
                                    </strong>
                                </td>
                                <td>
                                    <?= e($tx['currency']) ?> <?= number_format((float)$tx['balance_after'], 2) ?>
                                </td>
                                <td style="color: var(--text-secondary);"><?= e($tx['notes'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Deposit Simulation -->
<div id="depositModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); overflow-y: auto;">
    <div style="background: var(--bg-main); max-width: 480px; margin: 4rem auto; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.2);">
        <h3 style="font-size: 1.2rem; font-weight: 700; margin-bottom: 1rem;">Deposit Funds into Enterprise Wallet</h3>
        <form action="<?= url('/finance/wallet/deposit') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="form-group" style="margin-bottom: 1rem;">
                <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Currency</label>
                <select name="currency" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;">
                    <option value="USD">USD ($) - United States Dollar</option>
                    <option value="EUR">EUR (€) - European Euro</option>
                    <option value="GBP">GBP (£) - British Pound</option>
                    <option value="TRY">TRY (₺) - Turkish Lira</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Deposit Amount</label>
                <input type="number" step="0.01" min="10" name="amount" value="5000" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;">
                <small style="color: var(--text-muted); font-size: 0.75rem;">Simulates institutional wire deposit (MT103 / SEPA).</small>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="btn btn-outline-dark" onclick="document.getElementById('depositModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 700;">Confirm Wire Deposit</button>
            </div>
        </form>
    </div>
</div>
