<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">📁 Create New Product Collection</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Target international markets or prepare curated private catalogs for your VIP clients</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/catalog/collections') ?>" class="btn btn-sm btn-outline-dark">
                    ← Back to Collections
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <form action="<?= url('/catalog/collections/store') ?>" method="POST">
        <?= csrf_field() ?>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; align-items: start; margin-bottom: 2rem;">
            <!-- Basic Collection Info -->
            <div class="card" style="padding: 1.75rem;">
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1.25rem;">Collection Details</h3>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.4rem;">
                        Collection Name *
                    </label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Germany Autumn 2026 Collection" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.4rem;">
                        Description / Campaign Message
                    </label>
                    <textarea name="description" rows="3" class="form-control" placeholder="Targeted offering meeting European OEKO-TEX specifications..." style="width: 100%; border-radius: 6px; padding: 0.6rem;"></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.4rem;">
                            Target Country (ISO)
                        </label>
                        <input type="text" name="target_country" maxlength="3" class="form-control" placeholder="DE, US, FR, GB" style="width: 100%; border-radius: 6px; padding: 0.6rem; text-transform: uppercase;">
                        <small style="color: var(--text-muted); font-size: 0.7rem;">Leave empty for global</small>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.4rem;">
                            Access Type
                        </label>
                        <select name="access_type" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                            <option value="public">🌐 Public (Visible on showroom)</option>
                            <option value="private_link" selected>🔒 Private Link (Secret URL)</option>
                            <option value="customer_only">👤 Customer Dedicated</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 1.25rem;">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.4rem;">
                        Target CRM Customer (Optional)
                    </label>
                    <select name="target_customer_id" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                        <option value="">-- No specific customer (General collection) --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= (int)$c['id'] ?>">
                                <?= e($c['customer_name'] ?? $c['name'] ?? 'Customer') ?> (<?= e($c['contact_person'] ?? 'Independent') ?>, <?= e($c['country_code'] ?? 'INTL') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Help / Guidance -->
            <div class="card" style="padding: 1.75rem; background: var(--bg-surface); border: 1px solid var(--border-color);">
                <h4 style="font-size: 1rem; font-weight: 700; margin-bottom: 0.75rem;">🎯 Why Create Curated Collections?</h4>
                <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5; margin-bottom: 1rem;">
                    International buyers from different countries look for specific certifications, packaging, and landed price calculations.
                </p>
                <ul style="font-size: 0.85rem; color: var(--text-secondary); padding-left: 1.2rem; line-height: 1.6;">
                    <li><strong>Country Collections:</strong> Show only products compliant with EU or US standards, with EUR or USD pricing.</li>
                    <li><strong>Custom Pricing Overrides:</strong> Set special wholesale discounts or markups specifically for this collection without altering your standard catalog base price.</li>
                    <li><strong>Instant Share Links:</strong> Share a private link directly via email or messaging with potential buyers.</li>
                    <li><strong>Export Printable PDF:</strong> Generate a targeted PDF catalog brochure in one click.</li>
                </ul>
            </div>
        </div>

        <!-- Product Selector with Custom Prices -->
        <div class="card" style="padding: 1.75rem; margin-bottom: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin: 0;">2. Select Products & Customize Pricing</h3>
                    <p style="font-size: 0.8rem; color: var(--text-secondary); margin: 0.25rem 0 0;">Check products to include. Enter a custom price to override the default catalog price for this collection.</p>
                </div>
                <div>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="toggleAllProducts(true)">Select All</button>
                    <button type="button" class="btn btn-sm btn-outline-dark" onclick="toggleAllProducts(false)">Deselect All</button>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <p style="color: var(--text-muted); font-size: 0.9rem; padding: 2rem 0; text-align: center;">No products in your catalog. Please add products first.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th style="width: 40px;">Include</th>
                                <th>Product Title</th>
                                <th>SKU</th>
                                <th>Category</th>
                                <th>Catalog Base Price</th>
                                <th style="width: 200px;">Collection Custom Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="selected_products[]" value="<?= (int)$p['id'] ?>" class="prod-check" style="cursor: pointer; transform: scale(1.15);">
                                    </td>
                                    <td>
                                        <strong><?= e($p['title']) ?></strong>
                                    </td>
                                    <td><code><?= e($p['sku'] ?: 'N/A') ?></code></td>
                                    <td><?= e($p['category_name']) ?></td>
                                    <td>
                                        <span style="color: var(--text-muted);">
                                            <?= e($p['currency']) ?> $<?= number_format((float)$p['base_price'], 2) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <span style="font-size: 0.8rem; color: var(--text-muted);"><?= e($p['currency']) ?></span>
                                            <input type="number" step="0.01" min="0" name="custom_prices[<?= (int)$p['id'] ?>]" placeholder="Default: <?= number_format((float)$p['base_price'], 2) ?>" class="form-control" style="font-size: 0.85rem; padding: 0.35rem 0.6rem; border-radius: 4px; width: 130px;">
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Submit Button -->
        <div style="display: flex; justify-content: flex-end; gap: 1rem;">
            <a href="<?= url('/catalog/collections') ?>" class="btn btn-outline-dark">Cancel</a>
            <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem; font-weight: 700;">
                💾 Save Collection
            </button>
        </div>
    </form>
</div>

<script>
function toggleAllProducts(checked) {
    document.querySelectorAll('.prod-check').forEach(function(el) {
        el.checked = checked;
    });
}
</script>
