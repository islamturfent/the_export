<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">⚖️ Side-by-Side Product Comparison</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Compare technical parameters, MOQs, supplier credentials, and pricing structures</p>
            </div>
            <a href="<?= url('/marketplace') ?>" class="btn btn-sm btn-outline-dark">&larr; Back to Marketplace</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <?php if (empty($products)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">⚖️</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No products selected for comparison</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">Browse the marketplace and click "Compare" on products you want to evaluate side-by-side.</p>
            <a href="<?= url('/marketplace') ?>" class="btn btn-primary btn-sm">Explore Marketplace &rarr;</a>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0; overflow-x: auto;">
            <table class="table" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th style="width: 220px; background: var(--bg-surface-muted);">Metric / Spec</th>
                        <?php foreach ($products as $p): ?>
                            <th style="min-width: 260px;">
                                <div style="font-size: 1.05rem; font-weight: 700; margin-bottom: 0.35rem;">
                                    <a href="<?= url('/product/' . e($p['slug'])) ?>"><?= e($p['title']) ?></a>
                                </div>
                                <span class="badge badge-buyer"><?= e($p['category_name']) ?></span>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Supplier & Location</td>
                        <?php foreach ($products as $p): ?>
                            <td>
                                <strong><?= e($p['company_name']) ?></strong><br>
                                <span style="font-size: 0.8rem; color: var(--text-secondary);">📍 <?= e($p['city'] ? $p['city'] . ', ' : '') ?><?= e($p['country_code']) ?></span><br>
                                <?php if ($p['verification_status'] === 'verified'): ?>
                                    <span class="badge badge-verified" style="margin-top: 4px;">✓ Verified</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Base Unit Price</td>
                        <?php foreach ($products as $p): ?>
                            <td>
                                <strong style="color: var(--brand-primary); font-size: 1.25rem;">
                                    <?= e($p['currency']) ?> $<?= number_format((float)$p['base_price'], 2) ?>
                                </strong>
                                <span style="font-size: 0.8rem; color: var(--text-muted);">/ <?= e($p['moq_unit']) ?></span>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Minimum Order Quantity (MOQ)</td>
                        <?php foreach ($products as $p): ?>
                            <td>
                                <strong><?= number_format($p['moq']) ?> <?= e($p['moq_unit']) ?></strong>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Production Lead Time</td>
                        <?php foreach ($products as $p): ?>
                            <td>
                                <strong><?= (int)$p['lead_time_days'] ?> Days</strong>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Customs HS Code</td>
                        <?php foreach ($products as $p): ?>
                            <td>
                                <code><?= e($p['hs_code'] ?? 'Not Specified') ?></code>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Dynamic Specifications</td>
                        <?php foreach ($products as $p): ?>
                            <td>
                                <?php if (!empty($p['dynamic_attributes'])): ?>
                                    <div style="font-size: 0.85rem; display: flex; flex-direction: column; gap: 0.35rem;">
                                        <?php foreach ($p['dynamic_attributes'] as $k => $v): ?>
                                            <div>
                                                <span style="color: var(--text-muted); text-transform: capitalize;"><?= str_replace('_', ' ', e($k)) ?>:</span>
                                                <strong><?= is_array($v) ? implode(', ', $v) : e((string)$v) ?></strong>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: 0.85rem;">None</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>

                    <tr>
                        <td style="font-weight: 600; background: var(--bg-surface-muted);">Action</td>
                        <?php foreach ($products as $p): ?>
                            <td>
                                <a href="<?= url('/product/' . e($p['slug'])) ?>" class="btn btn-sm btn-primary" style="width: 100%;">
                                    View Full Specs &rarr;
                                </a>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
