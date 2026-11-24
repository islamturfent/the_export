<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: gap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">Edit Product: <?= e($product['title']) ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Update technical specs, MOQ, or wholesale pricing tiers</p>
            </div>
            <a href="<?= url('/catalog') ?>" class="btn btn-sm btn-outline-dark">&larr; Back to Catalog</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 900px;">
    <div class="card">
        <form action="<?= url('/catalog/update/' . (int)$product['id']) ?>" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="edit-title">Product Title *</label>
                <input type="text" id="edit-title" name="title" class="form-control" value="<?= e($product['title']) ?>" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="edit-cat">Category *</label>
                    <select id="edit-cat" name="category_id" class="form-select" required>
                        <?php foreach ($categories as $cat): ?>
                            <optgroup label="<?= e($cat['icon'] ?? '') ?> <?= e($cat['name']) ?>">
                                <option value="<?= (int)$cat['id'] ?>" <?= ((int)$product['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?> (General)
                                </option>
                                <?php foreach ($cat['subcategories'] as $sub): ?>
                                    <option value="<?= (int)$sub['id'] ?>" <?= ((int)$product['category_id'] === (int)$sub['id']) ? 'selected' : '' ?>>
                                        &bull; <?= e($sub['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit-sku">SKU Code</label>
                    <input type="text" id="edit-sku" name="sku" class="form-control" value="<?= e($product['sku'] ?? '') ?>">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="edit-hs">HS Code</label>
                    <input type="text" id="edit-hs" name="hs_code" class="form-control" value="<?= e($product['hs_code'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit-lead">Lead Time (Days)</label>
                    <input type="number" id="edit-lead" name="lead_time_days" class="form-control" value="<?= (int)$product['lead_time_days'] ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="edit-desc">Description</label>
                <textarea id="edit-desc" name="description" class="form-control" rows="3"><?= e($product['description'] ?? '') ?></textarea>
            </div>

            <!-- Dynamic Attributes -->
            <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem; background: var(--bg-surface-muted);">
                <h3 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 0.5rem; color: var(--brand-primary);">
                    ⚙️ Technical Specifications
                </h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <?php if (!empty($attributes)): ?>
                        <?php foreach ($attributes as $k => $v): ?>
                            <div class="form-group">
                                <label class="form-label" style="text-transform: capitalize;"><?= str_replace('_', ' ', e($k)) ?></label>
                                <input type="text" name="dynamic_attributes[<?= e($k) ?>]" class="form-control" value="<?= is_array($v) ? implode(', ', $v) : e((string)$v) ?>">
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="form-group">
                            <label class="form-label">Material / Composition</label>
                            <input type="text" name="dynamic_attributes[composition]" class="form-control" placeholder="e.g. Standard Spec">
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pricing & MOQ -->
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                <div class="form-group">
                    <label class="form-label" for="edit-price">Base Price *</label>
                    <input type="number" step="0.01" id="edit-price" name="base_price" class="form-control" value="<?= (float)$product['base_price'] ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit-curr">Currency</label>
                    <select id="edit-curr" name="currency" class="form-select">
                        <option value="USD" <?= $product['currency'] === 'USD' ? 'selected' : '' ?>>USD ($)</option>
                        <option value="EUR" <?= $product['currency'] === 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
                        <option value="TRY" <?= $product['currency'] === 'TRY' ? 'selected' : '' ?>>TRY (₺)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit-moq">Minimum Order (MOQ) *</label>
                    <div style="display: flex; gap: 0.5rem;">
                        <input type="number" id="edit-moq" name="moq" class="form-control" value="<?= (int)$product['moq'] ?>" required>
                        <input type="text" name="moq_unit" class="form-control" value="<?= e($product['moq_unit']) ?>" style="width: 100px;">
                    </div>
                </div>
            </div>

            <!-- Volume Price Tiers -->
            <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 1rem;">Volume Price Tiers</h3>
                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <?php for ($i = 0; $i < 3; $i++): $t = $tiers[$i] ?? null; ?>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.5rem;">
                            <input type="number" name="tier_min[]" class="form-control" placeholder="Min Qty" value="<?= e($t['min_quantity'] ?? '') ?>">
                            <input type="number" name="tier_max[]" class="form-control" placeholder="Max Qty" value="<?= e($t['max_quantity'] ?? '') ?>">
                            <input type="number" step="0.01" name="tier_price[]" class="form-control" placeholder="Unit Price ($)" value="<?= e($t['unit_price'] ?? '') ?>">
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label class="form-label" for="edit-status">Status</label>
                <select id="edit-status" name="status" class="form-select">
                    <option value="published" <?= $product['status'] === 'published' ? 'selected' : '' ?>>Published (Live)</option>
                    <option value="draft" <?= $product['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                Save Changes &rarr;
            </button>
        </form>
    </div>
</div>
