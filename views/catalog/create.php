<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">+ Add New Product</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Publish a commercial product offering with industry technical specifications and volume tiers</p>
            </div>
            <a href="<?= url('/catalog') ?>" class="btn btn-sm btn-outline-dark">&larr; Back to Catalog</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 900px;">
    <div class="card">
        <form action="<?= url('/catalog/store') ?>" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <!-- Basic Info -->
            <div class="form-group">
                <label class="form-label" for="prod-title">Product Commercial Title *</label>
                <input type="text" id="prod-title" name="title" class="form-control" required placeholder="e.g. 100% Organic Combed Cotton Single Jersey Fabric">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="prod-category">Category *</label>
                    <select id="prod-category" name="category_id" class="form-select" required onchange="toggleIndustryFields(this)">
                        <option value="">Select Category Taxonomy</option>
                        <?php foreach ($categories as $cat): ?>
                            <optgroup label="<?= e($cat['icon'] ?? '') ?> <?= e($cat['name']) ?>">
                                <option value="<?= (int)$cat['id'] ?>" data-sector="<?= e($cat['sector']) ?>"><?= e($cat['name']) ?> (General)</option>
                                <?php foreach ($cat['subcategories'] as $sub): ?>
                                    <option value="<?= (int)$sub['id'] ?>" data-sector="<?= e($sub['sector']) ?>">&bull; <?= e($sub['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="prod-sku">SKU Code</label>
                    <input type="text" id="prod-sku" name="sku" class="form-control" placeholder="e.g. AGT-TEX-001">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="prod-hs">Harmonized Customs (HS) Code</label>
                    <input type="text" id="prod-hs" name="hs_code" class="form-control" placeholder="e.g. 5208.21.00">
                </div>

                <div class="form-group">
                    <label class="form-label" for="prod-lead">Production Lead Time (Days)</label>
                    <input type="number" id="prod-lead" name="lead_time_days" class="form-control" value="21" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="prod-desc">Commercial Product Description</label>
                <textarea id="prod-desc" name="description" class="form-control" rows="3" placeholder="Provide full export specification, manufacturing materials, packaging details, and quality benchmarks..."></textarea>
            </div>

            <!-- Dynamic Industry Technical Specifications (Roadmap Page 4) -->
            <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem; background: var(--bg-surface-muted);">
                <h3 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 0.5rem; color: var(--brand-primary);">
                    ⚙️ Dynamic Industry Technical Specifications
                </h3>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;">
                    Fields adapt dynamically to the product's industrial sector (Roadmap Phase 2 specification).
                </p>

                <!-- Textile Fields -->
                <div id="industry-textile" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Fabric Weight (GSM / oz)</label>
                        <input type="text" name="dynamic_attributes[fabric_weight_gsm]" class="form-control" placeholder="e.g. 190 GSM or 14.5 oz">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Material Composition</label>
                        <input type="text" name="dynamic_attributes[composition]" class="form-control" placeholder="e.g. 100% Organic Cotton">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Yarn Count / Weave</label>
                        <input type="text" name="dynamic_attributes[yarn_count]" class="form-control" placeholder="e.g. 30/1 Ne Ring Spun">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Cuttable Width</label>
                        <input type="text" name="dynamic_attributes[width_cm]" class="form-control" placeholder="e.g. 180 cm Open Width">
                    </div>
                </div>

                <!-- Machinery Fields -->
                <div id="industry-machinery" style="display: none; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Power Rating (kW / HP)</label>
                        <input type="text" name="dynamic_attributes[power_kw]" class="form-control" placeholder="e.g. 22 kW">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Operating Voltage / Frequency</label>
                        <input type="text" name="dynamic_attributes[voltage]" class="form-control" placeholder="e.g. 380V / 50Hz 3-Phase">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Machine Weight (kg)</label>
                        <input type="text" name="dynamic_attributes[weight_kg]" class="form-control" placeholder="e.g. 4500 kg">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Spindle / Cycle Speed</label>
                        <input type="text" name="dynamic_attributes[speed]" class="form-control" placeholder="e.g. 18,000 RPM">
                    </div>
                </div>

                <!-- Food & Agriculture Fields -->
                <div id="industry-food" style="display: none; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label class="form-label">Acidity / Purity Level</label>
                        <input type="text" name="dynamic_attributes[acidity_max]" class="form-control" placeholder="e.g. Max 0.4% Free Fatty Acids">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Shelf Life & Storage</label>
                        <input type="text" name="dynamic_attributes[shelf_life]" class="form-control" placeholder="e.g. 24 Months, Cool Dark Place">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Extraction / Processing Method</label>
                        <input type="text" name="dynamic_attributes[extraction]" class="form-control" placeholder="e.g. Cold Extracted < 24°C">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Harvest Season</label>
                        <input type="text" name="dynamic_attributes[harvest_year]" class="form-control" placeholder="e.g. 2026/2027 Crop">
                    </div>
                </div>
            </div>

            <!-- Commercial Pricing & MOQ -->
            <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 1rem;">
                    💰 Wholesale Commercial Pricing & MOQ
                </h3>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group">
                        <label class="form-label" for="prod-price">Base Unit Price *</label>
                        <input type="number" step="0.01" id="prod-price" name="base_price" class="form-control" required placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prod-curr">Currency</label>
                        <select id="prod-curr" name="currency" class="form-select">
                            <option value="USD">USD ($)</option>
                            <option value="EUR">EUR (€)</option>
                            <option value="TRY">TRY (₺)</option>
                            <option value="GBP">GBP (£)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prod-moq">Minimum Order (MOQ) *</label>
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="number" id="prod-moq" name="moq" class="form-control" value="100" required>
                            <input type="text" name="moq_unit" class="form-control" value="pieces" style="width: 100px;">
                        </div>
                    </div>
                </div>

                <!-- Volume Price Tiers -->
                <div>
                    <label class="form-label" style="margin-bottom: 0.5rem;">Wholesale Volume Discount Tiers</label>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.5rem;">
                            <input type="number" name="tier_min[]" class="form-control" placeholder="Tier 1 Min (e.g. 100)">
                            <input type="number" name="tier_max[]" class="form-control" placeholder="Tier 1 Max (e.g. 499)">
                            <input type="number" step="0.01" name="tier_price[]" class="form-control" placeholder="Price ($)">
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.5rem;">
                            <input type="number" name="tier_min[]" class="form-control" placeholder="Tier 2 Min (e.g. 500)">
                            <input type="number" name="tier_max[]" class="form-control" placeholder="Tier 2 Max (e.g. 1999)">
                            <input type="number" step="0.01" name="tier_price[]" class="form-control" placeholder="Price ($)">
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.5rem;">
                            <input type="number" name="tier_min[]" class="form-control" placeholder="Tier 3 Min (e.g. 2000)">
                            <input type="number" name="tier_max[]" class="form-control" placeholder="Upper Open Tier (Leave blank)">
                            <input type="number" step="0.01" name="tier_price[]" class="form-control" placeholder="Price ($)">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Product Photos (Multi-Image Support) -->
            <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem; background: var(--bg-surface);">
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 0.75rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 700;">
                        <?= __('product_photos', 'Product Photos') ?>
                    </h3>
                    <span style="font-size: 0.8rem; color: var(--text-muted);">
                        <?= __('multiple_photos_tip', 'Upload multiple high-resolution photos (JPG, PNG, WEBP, SVG max 10MB)') ?>
                    </span>
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label class="form-label" for="product_images"><?= __('upload_photos', 'Select Product Images (Multiple allowed)') ?></label>
                    <input type="file" id="product_images" name="product_images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml" class="form-control" onchange="previewSelectedImages(this)">
                </div>

                <!-- Live Preview Grid -->
                <div id="image-preview-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 0.75rem; margin-top: 0.75rem;"></div>

                <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px dashed var(--border-color);">
                    <label class="form-label" style="font-size: 0.82rem; color: var(--text-secondary);"><?= __('or_add_image_url', 'Or specify external Image URL:') ?></label>
                    <input type="url" name="image_url" class="form-control" placeholder="https://cdn.example.com/products/sample.jpg" style="font-size: 0.85rem;">
                </div>
            </div>

            <!-- Publication Status -->
            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label class="form-label" for="prod-status">Publication Status</label>
                <select id="prod-status" name="status" class="form-select">
                    <option value="published">Published (Live in B2B Marketplace & Storefront)</option>
                    <option value="draft">Draft (Private to your company workspace)</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                Publish Product to B2B Catalog &rarr;
            </button>
        </form>
    </div>
</div>

<script>
function toggleIndustryFields(selectEl) {
    const selectedOption = selectEl.options[selectEl.selectedIndex];
    const sector = selectedOption.getAttribute('data-sector') || 'textile_apparel';

    document.getElementById('industry-textile').style.display = (sector === 'textile_apparel') ? 'grid' : 'none';
    document.getElementById('industry-machinery').style.display = (sector === 'machinery_industrial') ? 'grid' : 'none';
    document.getElementById('industry-food').style.display = (sector === 'food_agriculture') ? 'grid' : 'none';
}

function previewSelectedImages(input) {
    const previewGrid = document.getElementById('image-preview-grid');
    previewGrid.innerHTML = '';
    if (!input.files || input.files.length === 0) return;

    Array.from(input.files).forEach((file, index) => {
        if (!file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            const card = document.createElement('div');
            card.style.cssText = 'position: relative; border-radius: 8px; overflow: hidden; border: 1px solid var(--border-color); background: var(--bg-surface-muted); aspect-ratio: 1;';
            card.innerHTML = `
                <img src="${e.target.result}" style="width: 100%; height: 100%; object-fit: cover;" alt="Preview">
                <span style="position: absolute; bottom: 0; left: 0; right: 0; background: rgba(0,0,0,0.7); color: #fff; font-size: 0.65rem; padding: 2px 4px; text-align: center; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    ${index === 0 ? '★ Primary' : '#' + (index + 1)} (${(file.size / 1024).toFixed(0)} KB)
                </span>
            `;
            previewGrid.appendChild(card);
        };
        reader.readAsDataURL(file);
    });
}
</script>
