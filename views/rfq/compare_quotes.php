<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">⚖️ Side-by-Side Quotation Comparison</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">
                    Comparing <strong><?= count($quotations) ?></strong> proposals submitted for: <em><?= e($rfq['title']) ?></em>
                </p>
            </div>
            <a href="<?= url('/rfq/' . e($rfq['slug'])) ?>" class="btn btn-sm btn-outline-dark">&larr; Back to RFQ</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <?php if (empty($quotations)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <p style="color: var(--text-muted);">No quotations to compare.</p>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0; overflow-x: auto;">
            <table class="table" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th style="width: 220px; background: var(--bg-surface-muted);">Proposal Metric</th>
                        <?php foreach ($quotations as $q): ?>
                            <th style="min-width: 260px; <?= $q['status'] === 'accepted' ? 'background: #ecfdf5;' : '' ?>">
                                <div style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.25rem;">
                                    <?= e($q['supplier_company_name']) ?>
                                </div>
                                <?php if ($q['verification_status'] === 'verified'): ?>
                                    <span class="badge badge-verified">✓ Verified Supplier</span>
                                <?php endif; ?>
                                <?php if ($q['version'] > 1): ?>
                                    <span class="badge badge-buyer">Revision v<?= (int)$q['version'] ?></span>
                                <?php endif; ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Quoted Unit Price</td>
                        <?php foreach ($quotations as $q): ?>
                            <td style="<?= $q['status'] === 'accepted' ? 'background: #ecfdf5;' : '' ?>">
                                <strong style="color: var(--brand-primary); font-size: 1.35rem;">
                                    <?= e($q['currency']) ?> $<?= number_format((float)$q['unit_price'], 2) ?>
                                </strong>
                                <span style="font-size: 0.8rem; color: var(--text-muted);">/ <?= e($rfq['quantity_unit']) ?></span>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Total Contract Value</td>
                        <?php foreach ($quotations as $q): ?>
                            <td style="<?= $q['status'] === 'accepted' ? 'background: #ecfdf5;' : '' ?>">
                                <strong style="font-size: 1.1rem;"><?= e($q['currency']) ?> $<?= number_format((float)$q['total_price'], 2) ?></strong>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Lead Time</td>
                        <?php foreach ($quotations as $q): ?>
                            <td style="<?= $q['status'] === 'accepted' ? 'background: #ecfdf5;' : '' ?>">
                                <strong><?= (int)$q['lead_time_days'] ?> Days</strong>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Offered Incoterm</td>
                        <?php foreach ($quotations as $q): ?>
                            <td style="<?= $q['status'] === 'accepted' ? 'background: #ecfdf5;' : '' ?>">
                                <span class="badge badge-buyer"><?= e($q['incoterm']) ?></span>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Payment Terms</td>
                        <?php foreach ($quotations as $q): ?>
                            <td style="font-size: 0.85rem; <?= $q['status'] === 'accepted' ? 'background: #ecfdf5;' : '' ?>">
                                <?= e($q['payment_terms']) ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Validity Deadline</td>
                        <?php foreach ($quotations as $q): ?>
                            <td style="font-size: 0.85rem; <?= $q['status'] === 'accepted' ? 'background: #ecfdf5;' : '' ?>">
                                <?= date('M d, Y', strtotime($q['validity_date'])) ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Supplier Notes</td>
                        <?php foreach ($quotations as $q): ?>
                            <td style="font-size: 0.85rem; line-height: 1.5; <?= $q['status'] === 'accepted' ? 'background: #ecfdf5;' : '' ?>">
                                <?= nl2br(e($q['notes'] ?? 'No notes provided')) ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Procurement Decision</td>
                        <?php foreach ($quotations as $q): ?>
                            <td style="<?= $q['status'] === 'accepted' ? 'background: #ecfdf5;' : '' ?>">
                                <?php if ($rfq['status'] === 'published' && $q['status'] !== 'accepted' && $q['status'] !== 'rejected'): ?>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <form action="<?= url('/quotations/accept/' . (int)$q['id']) ?>" method="POST" onsubmit="return confirm('Accept this quotation and award the RFQ contract?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-primary">Accept & Award</button>
                                        </form>
                                        <form action="<?= url('/quotations/reject/' . (int)$q['id']) ?>" method="POST" onsubmit="return confirm('Decline this proposal?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-dark" style="color: var(--danger);">Decline</button>
                                        </form>
                                    </div>
                                <?php elseif ($q['status'] === 'accepted'): ?>
                                    <span class="badge badge-verified" style="font-size: 0.85rem; padding: 4px 8px;">✓ Accepted & Awarded</span>
                                <?php else: ?>
                                    <span class="badge badge-supplier"><?= strtoupper(e($q['status'])) ?></span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
