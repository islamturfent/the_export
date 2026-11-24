<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">🏷️ My Submitted Quotations</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Track the status of commercial proposals submitted by your sales department</p>
            </div>
            <a href="<?= url('/rfq') ?>" class="btn btn-sm btn-primary">Browse Open RFQ Board &rarr;</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <?php if (empty($quotes)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🏷️</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No quotations submitted yet</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">Discover live purchase inquiries in the RFQ pool and submit your competitive pricing.</p>
            <a href="<?= url('/rfq') ?>" class="btn btn-sm btn-primary">Go to RFQ Board &rarr;</a>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0;">
            <div class="table-responsive">
                <table class="table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Inquiry Title</th>
                            <th>Buyer Organization</th>
                            <th>Quoted Unit Price</th>
                            <th>Total Contract Value</th>
                            <th>Lead Time</th>
                            <th>Version</th>
                            <th>Proposal Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($quotes as $q): ?>
                            <tr>
                                <td>
                                    <strong><a href="<?= url('/rfq/' . e($q['rfq_slug'])) ?>"><?= e($q['rfq_title']) ?></a></strong>
                                </td>
                                <td>
                                    <?php if ($q['is_confidential']): ?>
                                        <span style="color: var(--text-muted);">🔒 Confidential Buyer (<?= e($q['destination_country']) ?>)</span>
                                    <?php else: ?>
                                        <strong><?= e($q['buyer_company_name']) ?></strong>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="color: var(--brand-primary);">
                                        <?= e($q['currency']) ?> $<?= number_format((float)$q['unit_price'], 2) ?>
                                    </strong>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);">/ <?= e($q['quantity_unit']) ?></span>
                                </td>
                                <td>
                                    <strong><?= e($q['currency']) ?> $<?= number_format((float)$q['total_price'], 2) ?></strong>
                                </td>
                                <td><?= (int)$q['lead_time_days'] ?> Days</td>
                                <td><span class="badge badge-buyer">v<?= (int)$q['version'] ?></span></td>
                                <td>
                                    <span class="badge <?= $q['status'] === 'accepted' ? 'badge-verified' : ($q['status'] === 'rejected' ? 'badge-supplier' : 'badge-buyer') ?>">
                                        <?= strtoupper(e($q['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="<?= url('/rfq/' . e($q['rfq_slug'])) ?>" class="btn btn-sm btn-outline-dark" style="padding: 2px 8px; font-size: 0.75rem;">View RFQ</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
