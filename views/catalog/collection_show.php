<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-weight: 700;">
                        <?= !empty($collection['target_country']) ? '🌍 ' . e($collection['target_country']) : '🌐 Global' ?>
                    </span>
                    <span class="badge <?= $collection['access_type'] === 'public' ? 'badge-verified' : 'badge-supplier' ?>">
                        <?= ucfirst(str_replace('_', ' ', e($collection['access_type']))) ?>
                    </span>
                </div>
                <h1 style="font-size: 1.5rem; font-weight: 800;"><?= e($collection['name']) ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">
                    <?= !empty($collection['description']) ? e($collection['description']) : 'Curated collection showcase' ?>
                </p>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <a href="<?= url('/catalog/pdf-export?collection_id=' . (int)$collection['id']) ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                    📄 Export PDF Catalog
                </a>
                <a href="<?= url('/collections/' . e($collection['access_token'])) ?>" target="_blank" class="btn btn-sm btn-primary">
                    👁️ Public View
                </a>
                <a href="<?= url('/catalog/collections') ?>" class="btn btn-sm btn-outline-dark">
                    ← All Collections
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Shareable Link Card -->
    <div class="card" style="padding: 1.5rem; margin-bottom: 2rem; background: var(--bg-surface); border-left: 4px solid var(--brand-primary);">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <strong style="font-size: 0.9rem; display: block;">🔗 Shareable Collection Link</strong>
                <span style="font-size: 0.8rem; color: var(--text-secondary);">Direct access URL for potential buyers and overseas partners</span>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-grow: 1; max-width: 600px;">
                <?php $shareUrl = url('/collections/' . e($collection['access_token'])); ?>
                <input type="text" id="shareUrlInput" readonly value="<?= $shareUrl ?>" class="form-control" style="font-size: 0.85rem; font-family: monospace; background: var(--bg-main); border-radius: 6px; padding: 0.5rem;">
                <button type="button" class="btn btn-sm btn-outline-dark" onclick="copyShareUrl()" style="white-space: nowrap;">
                    📋 Copy Link
                </button>
            </div>
        </div>
    </div>

    <!-- Collection Products Table -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 1rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 1.05rem; font-weight: 700; margin: 0;">📦 Included Products (<?= count($products) ?> items)</h3>
        </div>

        <?php if (empty($products)): ?>
            <div style="padding: 3rem; text-align: center;">
                <p style="color: var(--text-muted); font-size: 0.9rem;">No products currently assigned to this collection.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>SKU / HS Code</th>
                            <th>Category</th>
                            <th>Catalog Base Price</th>
                            <th>Collection Price Override</th>
                            <th>MOQ</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td>
                                    <strong><?= e($p['title']) ?></strong>
                                </td>
                                <td>
                                    <code><?= e($p['sku'] ?: 'N/A') ?></code>
                                    <?php if (!empty($p['hs_code'])): ?>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">HS: <?= e($p['hs_code']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-buyer"><?= e($p['category_name']) ?></span></td>
                                <td>
                                    <span style="color: var(--text-muted);">
                                        <?= e($p['currency']) ?> $<?= number_format((float)$p['base_price'], 2) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($p['custom_price'] !== null): ?>
                                        <strong style="color: var(--brand-primary); font-size: 0.95rem;">
                                            <?= e($p['currency']) ?> $<?= number_format((float)$p['custom_price'], 2) ?>
                                        </strong>
                                        <span class="badge badge-verified" style="font-size: 0.65rem; margin-left: 0.25rem;">Custom</span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">Standard Base Price</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= number_format($p['moq']) ?> <?= e($p['moq_unit']) ?></td>
                                <td>
                                    <span class="badge <?= $p['status'] === 'published' ? 'badge-verified' : 'badge-supplier' ?>">
                                        <?= ucfirst(e($p['status'])) ?>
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

<script>
function copyShareUrl() {
    var copyText = document.getElementById("shareUrlInput");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(copyText.value);
    alert("Shareable collection link copied to clipboard!");
}
</script>
