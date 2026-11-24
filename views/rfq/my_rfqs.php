<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">📋 My Posted RFQs</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Monitor purchase inquiries, received supplier quotations, and awarded procurement contracts</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/rfq') ?>" class="btn btn-sm btn-outline-dark">Open RFQ Board</a>
                <a href="<?= url('/rfq/create') ?>" class="btn btn-sm btn-primary">+ Post New RFQ</a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <?php if (empty($rfqs)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📋</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No RFQs posted yet</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">Post your first RFQ to receive competitive bids from verified manufacturers.</p>
            <a href="<?= url('/rfq/create') ?>" class="btn btn-sm btn-primary">+ Post a Request for Quotation</a>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0;">
            <div class="table-responsive">
                <table class="table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Inquiry Title</th>
                            <th>Category</th>
                            <th>Volume</th>
                            <th>Target Price</th>
                            <th>Incoterm</th>
                            <th>Quotes</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rfqs as $r): ?>
                            <tr>
                                <td>
                                    <strong><a href="<?= url('/rfq/' . e($r['slug'])) ?>"><?= e($r['title']) ?></a></strong>
                                    <?php if ($r['is_confidential']): ?>
                                        <span class="badge" style="font-size: 0.65rem; background: #f1f5f9; color: #475569;">🔒 Confidential</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-buyer"><?= e($r['category_name']) ?></span></td>
                                <td><?= number_format((float)$r['quantity']) ?> <?= e($r['quantity_unit']) ?></td>
                                <td>
                                    <?= !empty($r['target_unit_price']) ? e($r['currency']) . ' $' . number_format((float)$r['target_unit_price'], 2) : '<span style="color:var(--text-muted);">Open</span>' ?>
                                </td>
                                <td><span class="badge badge-verified"><?= e($r['incoterm']) ?></span></td>
                                <td>
                                    <strong><?= (int)$r['quote_count'] ?> Quotes</strong>
                                </td>
                                <td>
                                    <span class="badge <?= $r['status'] === 'awarded' ? 'badge-verified' : ($r['status'] === 'published' ? 'badge-buyer' : 'badge-supplier') ?>">
                                        <?= strtoupper(e($r['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.35rem;">
                                        <a href="<?= url('/rfq/' . e($r['slug'])) ?>" class="btn btn-sm btn-primary" style="padding: 2px 6px; font-size: 0.75rem;">Manage</a>
                                        <?php if ((int)$r['quote_count'] >= 2): ?>
                                            <a href="<?= url('/rfq/compare/' . (int)$r['id']) ?>" class="btn btn-sm btn-outline-dark" style="padding: 2px 6px; font-size: 0.75rem;">⚖️ Compare</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
