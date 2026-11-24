<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">📦 Product Catalog Manager</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Manage wholesale offerings, tiered pricing structures, and dynamic technical specifications</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/catalog/facilities') ?>" class="btn btn-sm btn-outline-dark">🏭 Production Facilities</a>
                <a href="<?= url('/catalog/certificates') ?>" class="btn btn-sm btn-outline-dark">📜 Certifications</a>
                <a href="<?= url('/catalog/create') ?>" class="btn btn-sm btn-primary">+ Add New Product</a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <?php if (empty($products)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📦</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No products in your catalog yet</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">Start publishing your products to make them visible to international buyers across the marketplace.</p>
            <a href="<?= url('/catalog/create') ?>" class="btn btn-primary btn-sm">+ Add Your First Product</a>
        </div>
    <?php else: ?>
        <div class="card" style="padding: 0;">
            <div class="table-responsive">
                <table class="table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Product Title</th>
                            <th>Category</th>
                            <th>SKU / HS Code</th>
                            <th>Starting Price</th>
                            <th>MOQ</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td>
                                    <strong><?= e($p['title']) ?></strong>
                                    <?php if ($p['is_featured']): ?>
                                        <span class="badge badge-verified" style="font-size: 0.65rem;">★ Featured</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-buyer"><?= e($p['category_name']) ?></span></td>
                                <td>
                                    <code><?= e($p['sku'] ?? 'N/A') ?></code>
                                    <?php if (!empty($p['hs_code'])): ?>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">HS: <?= e($p['hs_code']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="color: var(--brand-primary);">
                                        <?= e($p['currency']) ?> $<?= number_format((float)$p['base_price'], 2) ?>
                                    </strong>
                                </td>
                                <td><?= number_format($p['moq']) ?> <?= e($p['moq_unit']) ?></td>
                                <td>
                                    <span class="badge <?= $p['status'] === 'published' ? 'badge-verified' : 'badge-supplier' ?>">
                                        <?= ucfirst(e($p['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.35rem;">
                                        <a href="<?= url('/product/' . e($p['slug'])) ?>" class="btn btn-sm btn-outline-dark" target="_blank" style="padding: 2px 6px; font-size: 0.75rem;">View</a>
                                        <a href="<?= url('/catalog/edit/' . (int)$p['id']) ?>" class="btn btn-sm btn-outline-dark" style="padding: 2px 6px; font-size: 0.75rem;">Edit</a>
                                        <form action="<?= url('/catalog/delete/' . (int)$p['id']) ?>" method="POST" onsubmit="return confirm('Delete this product permanently?');" style="display:inline;">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-dark" style="color: var(--danger); padding: 2px 6px; font-size: 0.75rem;">✕</button>
                                        </form>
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
