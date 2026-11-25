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
    <!-- Flash Messages -->
    <?php if ($msg = \Core\Session::flash('error')): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #fee2e2; border: 1px solid #f87171; color: #991b1b;">
            <?= e($msg) ?>
        </div>
    <?php endif; ?>
    <?php if ($msg = \Core\Session::flash('success')): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #dcfce7; border: 1px solid #4ade80; color: #166534;">
            <?= e($msg) ?>
        </div>
    <?php endif; ?>

    <!-- Product Photos Management (Gallery & Primary Selection) -->
    <div class="card" style="margin-bottom: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;">
            <div>
                <h2 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.25rem;">
                    <?= __('product_photos', 'Product Photos & Gallery') ?>
                </h2>
                <p style="font-size: 0.82rem; color: var(--text-muted); margin: 0;">
                    <?= __('manage_photos_desc', 'Upload multiple photos, organize your catalog gallery, and pick the primary display image.') ?>
                </p>
            </div>
            <span class="badge badge-buyer" style="font-size: 0.8rem;">
                <?= count($images) ?> <?= count($images) === 1 ? 'Photo' : 'Photos' ?>
            </span>
        </div>

        <?php if (!empty($images)): ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                <?php foreach ($images as $img): ?>
                    <div style="position: relative; border-radius: var(--radius-md); overflow: hidden; border: 2px solid <?= !empty($img['is_primary']) ? 'var(--brand-primary)' : 'var(--border-color)' ?>; background: var(--bg-surface-muted); display: flex; flex-direction: column;">
                        <div style="aspect-ratio: 4/3; width: 100%; overflow: hidden; position: relative;">
                            <img src="<?= e($img['image_url']) ?>" alt="Product image" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php if (!empty($img['is_primary'])): ?>
                                <span style="position: absolute; top: 8px; left: 8px; background: var(--brand-primary); color: #fff; font-size: 0.7rem; font-weight: 700; padding: 2px 6px; border-radius: 4px;">
                                    ★ <?= __('primary_photo', 'Primary') ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div style="padding: 0.5rem; display: flex; gap: 0.35rem; justify-content: space-between; background: var(--bg-surface); border-top: 1px solid var(--border-color);">
                            <?php if (empty($img['is_primary'])): ?>
                                <form action="<?= url('/catalog/set-primary-image/' . (int)$img['id']) ?>" method="POST" style="margin: 0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-dark" style="font-size: 0.72rem; padding: 2px 6px;" title="Set as primary thumbnail">
                                        <?= __('set_primary', 'Set Primary') ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span style="font-size: 0.72rem; color: var(--brand-primary); font-weight: 700; align-self: center;">
                                    <?= __('main_photo', 'Main Photo') ?>
                                </span>
                            <?php endif; ?>

                            <form action="<?= url('/catalog/delete-image/' . (int)$img['id']) ?>" method="POST" onsubmit="return confirm('<?= __('confirm_delete_photo', 'Are you sure you want to remove this photo?') ?>');" style="margin: 0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-dark" style="color: var(--danger); font-size: 0.72rem; padding: 2px 6px;" title="Delete this image">
                                    <?= __('delete', 'Delete') ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="padding: 1.5rem; text-align: center; background: var(--bg-surface-muted); border-radius: var(--radius-md); margin-bottom: 1rem;">
                <p style="color: var(--text-muted); font-size: 0.88rem; margin: 0;">
                    <?= __('no_photos_yet', 'No photos uploaded for this product yet. Add photos below to enhance buyer inquiries.') ?>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <form action="<?= url('/catalog/update/' . (int)$product['id']) ?>" method="POST" enctype="multipart/form-data">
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

            <!-- Upload Additional Product Photos -->
            <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem; background: var(--bg-surface);">
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 0.75rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 700;">
                        <?= __('add_more_photos', 'Upload Additional Product Photos') ?>
                    </h3>
                    <span style="font-size: 0.8rem; color: var(--text-muted);">
                        <?= __('multiple_photos_tip', 'Select one or more images (JPG, PNG, WEBP, max 10MB each)') ?>
                    </span>
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label class="form-label" for="product_images_edit"><?= __('select_images', 'Choose Images to Upload') ?></label>
                    <input type="file" id="product_images_edit" name="product_images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml" class="form-control" onchange="previewEditImages(this)">
                </div>

                <!-- Live Preview Grid for Newly Selected Images -->
                <div id="edit-image-preview-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 0.75rem; margin-top: 0.75rem;"></div>

                <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px dashed var(--border-color);">
                    <label class="form-label" style="font-size: 0.82rem; color: var(--text-secondary);"><?= __('or_add_image_url', 'Or add external image URL:') ?></label>
                    <input type="url" name="image_url" class="form-control" placeholder="https://cdn.example.com/products/extra-sample.jpg" style="font-size: 0.85rem;">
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

<script>
function previewEditImages(input) {
    const previewGrid = document.getElementById('edit-image-preview-grid');
    previewGrid.innerHTML = '';
    if (!input.files || input.files.length === 0) return;

    Array.from(input.files).forEach((file, index) => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            const card = document.createElement('div');
            card.style.cssText = 'position: relative; border-radius: 8px; overflow: hidden; border: 1px solid var(--border-color); background: var(--bg-surface-muted); aspect-ratio: 1;';
            card.innerHTML = `
                <img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;" alt="New image preview">
                <span style="position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,0.7); color: #fff; font-size: 0.65rem; padding: 2px 4px; text-align: center; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    + New (${(file.size / 1024).toFixed(0)} KB)
                </span>
            `;
            previewGrid.appendChild(card);
        };
        reader.readAsDataURL(file);
    });
}
</script>
