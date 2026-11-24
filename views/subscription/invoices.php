<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container">

        <div style="margin-bottom: 1.5rem;">
            <a href="/subscription" style="color: #64748b; text-decoration: none; font-size: 0.85rem; font-weight: 600;">
                ← Back to Subscription Dashboard
            </a>
        </div>

        <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e1e8ed; padding: 2rem 2.5rem; box-shadow: 0 4px 15px rgba(0,0,0,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f0f4f8; padding-bottom: 1rem; margin-bottom: 1.5rem;">
                <div>
                    <h1 style="font-size: 1.6rem; font-weight: 800; color: #0c2340; margin: 0 0 0.25rem 0;">
                        📑 Commercial Billing Invoices & Receipts
                    </h1>
                    <p style="margin: 0; color: #64748b; font-size: 0.9rem;">
                        Download tax-compliant commercial proforma and paid invoices for accounting and financial records.
                    </p>
                </div>
            </div>

            <?php if (!empty($_SESSION['flash'])): ?>
                <?php foreach ($_SESSION['flash'] as $key => $msg): ?>
                    <div style="padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 600; font-size: 0.9rem; <?= $key === 'success' ? 'background: #eafaf1; color: #27ae60; border: 1px solid #c7f0db;' : 'background: #fdf2f2; color: #e74c3c; border: 1px solid #fadbd8;' ?>">
                        <?= htmlspecialchars($msg) ?>
                    </div>
                <?php endforeach; unset($_SESSION['flash']); ?>
            <?php endif; ?>

            <?php if (empty($invoices)): ?>
                <div style="text-align: center; padding: 3rem 1rem; color: #7f8c8d;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📑</div>
                    <p style="font-size: 1rem; font-weight: 600; margin: 0;">No invoices found on record.</p>
                </div>
            <?php else: ?>
                <table style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                    <thead>
                        <tr style="background: #f8fafc; color: #475569; text-align: left; font-weight: 700; border-bottom: 1px solid #e2e8f0;">
                            <th style="padding: 0.85rem 1rem;">Invoice #</th>
                            <th style="padding: 0.85rem 1rem;">Membership Tier</th>
                            <th style="padding: 0.85rem 1rem;">Cycle</th>
                            <th style="padding: 0.85rem 1rem;">Total Amount</th>
                            <th style="padding: 0.85rem 1rem;">Payment Method</th>
                            <th style="padding: 0.85rem 1rem;">Issued Date</th>
                            <th style="padding: 0.85rem 1rem;">Status</th>
                            <th style="padding: 0.85rem 1rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $inv): ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 0.85rem 1rem; font-weight: 800; color: #0c2340;">
                                    <?= htmlspecialchars($inv['invoice_number']) ?>
                                </td>
                                <td style="padding: 0.85rem 1rem; font-weight: 600; color: #1e293b;">
                                    <?= htmlspecialchars($inv['plan_name']) ?>
                                </td>
                                <td style="padding: 0.85rem 1rem; color: #64748b; text-transform: capitalize;">
                                    <?= htmlspecialchars($inv['billing_cycle']) ?>
                                </td>
                                <td style="padding: 0.85rem 1rem; font-weight: 800; color: #0c2340;">
                                    $<?= number_format((float)$inv['total_amount'], 2) ?>
                                </td>
                                <td style="padding: 0.85rem 1rem; color: #64748b; font-size: 0.82rem;">
                                    <?= strtoupper(str_replace('_', ' ', $inv['payment_method'])) ?>
                                </td>
                                <td style="padding: 0.85rem 1rem; color: #64748b;">
                                    <?= date('d M Y', strtotime($inv['issued_date'])) ?>
                                </td>
                                <td style="padding: 0.85rem 1rem;">
                                    <span style="font-size: 0.75rem; font-weight: 700; padding: 0.25rem 0.6rem; border-radius: 4px; <?= $inv['status'] === 'paid' ? 'background: #eafaf1; color: #27ae60;' : 'background: #fef5ec; color: #f68b1f;' ?>">
                                        <?= strtoupper($inv['status']) ?>
                                    </span>
                                </td>
                                <td style="padding: 0.85rem 1rem; text-align: right; display: flex; justify-content: flex-end; gap: 0.5rem;">
                                    <?php if ($inv['status'] === 'pending'): ?>
                                        <form action="/subscription/invoices/<?= htmlspecialchars($inv['invoice_number']) ?>/pay" method="POST" style="margin: 0;">
                                            <button type="submit" class="btn" style="background: #27ae60; color: #ffffff; font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 4px; border: none; cursor: pointer;">
                                                Settle Invoice
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="/subscription/invoices/<?= htmlspecialchars($inv['invoice_number']) ?>" target="_blank" class="btn" style="background: none; border: 1px solid #cbd5e1; font-size: 0.75rem; font-weight: 600; padding: 0.35rem 0.75rem; border-radius: 4px; color: #0c2340; text-decoration: none;">
                                        Print 🖨
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
</div>
