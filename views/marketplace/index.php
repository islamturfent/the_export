<div class="hero" style="padding: 3rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <h1 style="font-size: 2.25rem; font-weight: 800; margin-bottom: 0.5rem; color:#fff;">Global B2B Sourcing Marketplace</h1>
        <p style="color: #cbd5e1; max-width: 680px; font-size: 1rem;">Discover verified direct manufacturers, certified suppliers, and wholesale product collections with transparent tiered pricing.</p>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <div style="display: grid; grid-template-columns: 280px 1fr; gap: 2rem;">
        
        <!-- Left Column: Multi-Criteria Filter Sidebar -->
        <aside>
            <div class="card" style="padding: 1.5rem; position: sticky; top: 90px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                    <h3 style="font-size: 1.1rem; font-weight: 700;">Filters</h3>
                    <a href="<?= url('/marketplace') ?>" style="font-size: 0.8rem; color: var(--text-muted);">Reset All</a>
                </div>

                <form action="<?= url('/marketplace') ?>" method="GET" id="search-filter-form">
                    <!-- Keyword Search -->
                    <div class="form-group">
                        <label class="form-label" for="filter-q">Keyword</label>
                        <input type="text" id="filter-q" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Search product, SKU, HS Code...">
                    </div>

                    <!-- Sector Filter -->
                    <div class="form-group">
                        <label class="form-label" for="filter-sector">Sector</label>
                        <select id="filter-sector" name="sector" class="form-select" onchange="this.form.submit()">
                            <option value="">All Industrial Sectors</option>
                            <option value="textile_apparel" <?= ($filters['sector'] ?? '') === 'textile_apparel' ? 'selected' : '' ?>>🧵 Apparel & Textiles</option>
                            <option value="machinery_industrial" <?= ($filters['sector'] ?? '') === 'machinery_industrial' ? 'selected' : '' ?>>⚙️ Machinery & Industrial</option>
                            <option value="food_agriculture" <?= ($filters['sector'] ?? '') === 'food_agriculture' ? 'selected' : '' ?>>🌿 Food & Agriculture</option>
                        </select>
                    </div>

                    <!-- Category Hierarchy Filter -->
                    <div class="form-group">
                        <label class="form-label" for="filter-category">Product Category</label>
                        <select id="filter-category" name="category_id" class="form-select" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $mainCat): ?>
                                <optgroup label="<?= e($mainCat['icon'] ?? '') ?> <?= e($mainCat['name']) ?>">
                                    <option value="<?= (int)$mainCat['id'] ?>" <?= ((int)($filters['category_id'] ?? 0) === (int)$mainCat['id']) ? 'selected' : '' ?>>
                                        All <?= e($mainCat['name']) ?>
                                    </option>
                                    <?php foreach ($mainCat['subcategories'] as $sub): ?>
                                        <option value="<?= (int)$sub['id'] ?>" <?= ((int)($filters['category_id'] ?? 0) === (int)$sub['id']) ? 'selected' : '' ?>>
                                            &nbsp;&bull; <?= e($sub['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Country Filter -->
                    <div class="form-group">
                        <label class="form-label" for="filter-country">Supplier Country</label>
                        <select id="filter-country" name="country_code" class="form-select" onchange="this.form.submit()">
                            <option value="">Worldwide (All)</option>
                            <option value="TR" <?= ($filters['country_code'] ?? '') === 'TR' ? 'selected' : '' ?>>Turkiye (TR)</option>
                            <option value="DE" <?= ($filters['country_code'] ?? '') === 'DE' ? 'selected' : '' ?>>Germany (DE)</option>
                            <option value="IT" <?= ($filters['country_code'] ?? '') === 'IT' ? 'selected' : '' ?>>Italy (IT)</option>
                            <option value="GB" <?= ($filters['country_code'] ?? '') === 'GB' ? 'selected' : '' ?>>United Kingdom (GB)</option>
                            <option value="US" <?= ($filters['country_code'] ?? '') === 'US' ? 'selected' : '' ?>>United States (US)</option>
                        </select>
                    </div>

                    <!-- Verification Checkbox -->
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-size: 0.85rem;">
                            <input type="checkbox" name="verified_only" value="1" <?= !empty($filters['verified_only']) ? 'checked' : '' ?> onchange="this.form.submit()">
                            <span style="font-weight: 600;">✓ Verified Suppliers Only</span>
                        </label>
                    </div>

                    <!-- Max MOQ Filter -->
                    <div class="form-group">
                        <label class="form-label" for="filter-moq">Maximum MOQ</label>
                        <input type="number" id="filter-moq" name="max_moq" class="form-control" value="<?= e($filters['max_moq'] ?? '') ?>" placeholder="e.g. 500">
                    </div>

                    <!-- Price Range -->
                    <div class="form-group">
                        <label class="form-label">Price Range ($)</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                            <input type="number" step="0.01" name="min_price" class="form-control" placeholder="Min" value="<?= e($filters['min_price'] ?? '') ?>">
                            <input type="number" step="0.01" name="max_price" class="form-control" placeholder="Max" value="<?= e($filters['max_price'] ?? '') ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">Apply Filters</button>
                </form>
            </div>
        </aside>

        <!-- Right Column: Product Results -->
        <div>
            <!-- Results Header & Sort Bar -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
                <span style="color: var(--text-secondary); font-size: 0.95rem;">
                    Showing <strong><?= $totalCount ?></strong> commercial products found
                </span>

                <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <label for="filter-sort" style="font-size: 0.85rem; color: var(--text-muted);">Sort By:</label>
                    <select id="filter-sort" name="sort" class="form-select" style="width: auto; padding: 0.35rem 0.65rem; font-size: 0.85rem;" onchange="updateSort(this.value)">
                        <option value="newest" <?= ($filters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                        <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="moq_asc" <?= ($filters['sort'] ?? '') === 'moq_asc' ? 'selected' : '' ?>>Lowest MOQ</option>
                    </select>
                </div>
            </div>

            <!-- Product Cards Grid -->
            <?php if (empty($products)): ?>
                <div class="card" style="padding: 3rem; text-align: center;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🔍</div>
                    <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 0.5rem;">No products match your criteria</h3>
                    <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">Try relaxing your search terms or clearing sector filters.</p>
                    <a href="<?= url('/marketplace') ?>" class="btn btn-primary btn-sm">Clear All Filters</a>
                </div>
            <?php else: ?>
                <div class="card-grid" style="grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));">
                    <?php foreach ($products as $p): ?>
                        <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; overflow: hidden; padding-top: <?= !empty($p['image_url']) ? '0' : '1.25rem' ?>;">
                            <div>
                                <!-- Product Card Image (if available) -->
                                <?php if (!empty($p['image_url'])): ?>
                                    <div style="aspect-ratio: 16/10; width: calc(100% + 3rem); margin: 0 -1.5rem 1rem -1.5rem; overflow: hidden; background: #0c1829;">
                                        <a href="<?= url('/product/' . e($p['slug'])) ?>">
                                            <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['title']) ?>" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.25s ease;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <!-- Top Metadata Bar -->
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                                    <span class="badge badge-buyer" style="font-size: 0.7rem;">
                                        <?= e($p['category_name']) ?>
                                    </span>
                                    <?php if ($p['verification_status'] === 'verified'): ?>
                                        <span class="badge badge-verified" style="font-size: 0.7rem;">
                                            ✓ Verified Supplier
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <!-- Product Title -->
                                <h3 style="font-size: 1.1rem; font-weight: 700; line-height: 1.35; margin-bottom: 0.5rem;">
                                    <a href="<?= url('/product/' . e($p['slug'])) ?>" style="color: var(--text-primary);">
                                        <?= e($p['title']) ?>
                                    </a>
                                </h3>

                                <!-- Company Storefront Link -->
                                <div style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1rem;">
                                    🏢 <a href="<?= url('/showroom/' . e($p['company_slug'])) ?>" style="font-weight: 600;">
                                        <?= e($p['company_name']) ?>
                                    </a>
                                    &bull; 📍 <?= e($p['city'] ? $p['city'] . ', ' : '') ?><?= e($p['country_code']) ?>
                                </div>

                                <!-- Dynamic Specs Snippet (Roadmap Dynamic Specs feature) -->
                                <?php if (!empty($p['dynamic_attributes'])): ?>
                                    <div style="background: var(--bg-surface-muted); padding: 0.6rem 0.75rem; border-radius: var(--radius-sm); margin-bottom: 1rem; font-size: 0.8rem; display: flex; flex-direction: column; gap: 0.25rem;">
                                        <?php $count = 0; foreach ($p['dynamic_attributes'] as $attrKey => $attrVal): if ($count++ >= 2) break; ?>
                                            <div>
                                                <span style="color: var(--text-muted); text-transform: capitalize;"><?= str_replace('_', ' ', e($attrKey)) ?>:</span>
                                                <strong><?= is_array($attrVal) ? implode(', ', $attrVal) : e((string)$attrVal) ?></strong>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Bottom Pricing & Actions -->
                            <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: 0.5rem;">
                                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 0.75rem;">
                                    <div>
                                        <span style="font-size: 0.75rem; color: var(--text-muted); display: block;">From Wholesale</span>
                                        <span style="font-size: 1.35rem; font-weight: 800; color: var(--brand-primary);">
                                            <?= e($p['currency']) ?> $<?= number_format((float)$p['base_price'], 2) ?>
                                        </span>
                                    </div>
                                    <div style="text-align: right;">
                                        <span style="font-size: 0.75rem; color: var(--text-muted); display: block;">MOQ</span>
                                        <strong style="font-size: 0.9rem;"><?= number_format($p['moq']) ?> <?= e($p['moq_unit']) ?></strong>
                                    </div>
                                </div>

                                <div style="display: flex; gap: 0.5rem;">
                                    <a href="<?= url('/product/' . e($p['slug'])) ?>" class="btn btn-primary btn-sm" style="flex: 1;">
                                        View Details &rarr;
                                    </a>
                                    <a href="<?= url('/compare?ids=' . (int)$p['id']) ?>" class="btn btn-outline-dark btn-sm" title="Add to Compare">
                                        ⚖️ Compare
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function updateSort(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', val);
    window.location.href = url.toString();
}
</script>
