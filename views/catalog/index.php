<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">📦 Product Catalog Manager</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Manage wholesale offerings, tiered pricing structures, and dynamic technical specifications</p>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <a href="<?= url('/catalog/batch-import') ?>" class="btn btn-sm btn-outline-dark">
                    Batch CSV Import
                </a>
                <a href="<?= url('/catalog/collections') ?>" class="btn btn-sm btn-outline-dark">
                    Country Collections
                </a>
                <a href="<?= url('/catalog/pdf-export') ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                    Export PDF Brochure
                </a>
                <a href="<?= url('/catalog/facilities') ?>" class="btn btn-sm btn-outline-dark">Facilities</a>
                <a href="<?= url('/catalog/certificates') ?>" class="btn btn-sm btn-outline-dark">Certifications</a>
                <a href="<?= url('/catalog/create') ?>" class="btn btn-sm btn-primary">Add New Product</a>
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

    <?php if (empty($products)): ?>
        <div class="card" style="padding: 3rem; text-align: center;">
            <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📦</div>
            <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No products in your catalog yet</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">Start publishing your products or upload a bulk CSV to make them visible to international buyers across the marketplace.</p>
            <div style="display: flex; gap: 1rem; justify-content: center;">
                <a href="<?= url('/catalog/create') ?>" class="btn btn-primary btn-sm">Add Your First Product</a>
                <a href="<?= url('/catalog/batch-import') ?>" class="btn btn-outline-dark btn-sm">Batch Import via CSV</a>
            </div>
        </div>
    <?php else: ?>
        <form action="<?= url('/catalog/bulk-action') ?>" method="POST" id="bulkActionForm">
            <?= csrf_field() ?>

            <!-- Bulk Actions Toolbar -->
            <div class="card" style="padding: 1rem 1.5rem; margin-bottom: 1.5rem; background: var(--bg-surface); border: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <span style="font-weight: 700; font-size: 0.85rem;">⚡ Bulk Operations:</span>
                    <select name="action_type" id="bulkActionSelect" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.75rem; border-radius: 6px;" onchange="handleBulkActionChange()">
                        <option value="">-- Choose Bulk Action --</option>
                        <option value="price_percentage">Adjust Price by % (+/-)</option>
                        <option value="price_fixed">Adjust Price by Fixed Amount (+/-)</option>
                        <option value="status">Change Product Status</option>
                    </select>

                    <!-- Dynamic Input for Price Adjustment -->
                    <div id="priceValWrap" style="display: none; align-items: center; gap: 0.35rem;">
                        <input type="number" step="0.01" name="price_value" id="priceValueInput" placeholder="e.g. 10 for +10%, -5 for -5%" class="form-control" style="font-size: 0.85rem; padding: 0.4rem; width: 140px; border-radius: 6px;">
                    </div>

                    <!-- Dynamic Input for Status Change -->
                    <div id="statusValWrap" style="display: none; align-items: center; gap: 0.35rem;">
                        <select name="target_status" class="form-control" style="font-size: 0.85rem; padding: 0.4rem 0.75rem; border-radius: 6px;">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-sm btn-primary" style="padding: 0.45rem 1rem;">
                        Apply to Selected
                    </button>
                </div>

                <div style="font-size: 0.85rem; color: var(--text-muted);">
                    <span id="selectedCountBadge">0</span> products selected
                </div>
            </div>

            <!-- Products Table -->
            <div class="card" style="padding: 0; overflow: hidden;">
                <div class="table-responsive">
                    <table class="table" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th style="width: 40px; text-align: center;">
                                    <input type="checkbox" id="selectAllCheckbox" onclick="toggleSelectAll(this)" style="cursor: pointer;">
                                </th>
                                <th style="width: 55px; text-align: center;">Photo</th>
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
                                    <td style="text-align: center;">
                                        <input type="checkbox" name="product_ids[]" value="<?= (int)$p['id'] ?>" class="item-checkbox" onclick="updateSelectedCount()" style="cursor: pointer;">
                                    </td>
                                    <td style="text-align: center;">
                                        <?php $thumb = !empty($p['primary_image']) ? $p['primary_image'] : (!empty($p['image_url']) ? $p['image_url'] : null); ?>
                                        <?php if ($thumb): ?>
                                            <a href="<?= url('/catalog/edit/' . (int)$p['id']) ?>" title="Click to manage photos">
                                                <img src="<?= e($thumb) ?>" alt="<?= e($p['title']) ?>" style="width: 42px; height: 42px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border-color); display: block; margin: 0 auto;">
                                            </a>
                                        <?php else: ?>
                                            <div style="width: 42px; height: 42px; background: var(--bg-surface-muted); border-radius: 6px; border: 1px dashed var(--border-color); display: flex; align-items: center; justify-content: center; font-size: 0.65rem; color: var(--text-muted); margin: 0 auto;">
                                                No Pic
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                            <a href="<?= url('/product/' . e($p['slug'])) ?>" target="_blank" style="font-weight: 700; color: var(--text-primary); text-decoration: none;">
                                                <?= e($p['title']) ?>
                                            </a>
                                            <?php if ($p['is_featured']): ?>
                                                <span class="badge badge-verified" style="font-size: 0.65rem;">★ Featured</span>
                                            <?php endif; ?>
                                            <?php if (!empty($p['images_count']) && (int)$p['images_count'] > 1): ?>
                                                <span class="badge" style="background: rgba(14, 165, 233, 0.15); color: #0284c7; font-size: 0.65rem; border: 1px solid rgba(14, 165, 233, 0.3);">
                                                    <?= (int)$p['images_count'] ?> photos
                                                </span>
                                            <?php endif; ?>
                                        </div>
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
        </form>
    <?php endif; ?>
</div>

<script>
function handleBulkActionChange() {
    var val = document.getElementById('bulkActionSelect').value;
    document.getElementById('priceValWrap').style.display = (val === 'price_percentage' || val === 'price_fixed') ? 'flex' : 'none';
    document.getElementById('statusValWrap').style.display = (val === 'status') ? 'flex' : 'none';
}

function toggleSelectAll(master) {
    var checkboxes = document.querySelectorAll('.item-checkbox');
    checkboxes.forEach(function(cb) {
        cb.checked = master.checked;
    });
    updateSelectedCount();
}

function updateSelectedCount() {
    var count = document.querySelectorAll('.item-checkbox:checked').length;
    document.getElementById('selectedCountBadge').innerText = count;
}
</script>
