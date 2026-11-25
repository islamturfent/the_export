<div class="dashboard-header" style="background: var(--bg-surface); padding: 1.25rem 0;">
    <div class="container">
        <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 0.5rem;">
            <a href="<?= url('/marketplace') ?>">Marketplace</a> &bull;
            <span><?= e($product['category_name']) ?></span> &bull;
            <span style="color: var(--text-primary);"><?= e($product['title']) ?></span>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2.5rem;">
        
        <!-- Left: Product Details & Dynamic Technical Specifications -->
        <div>
            <div class="card" style="margin-bottom: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                    <span class="badge badge-buyer"><?= e($product['category_name']) ?></span>
                    <span style="font-size: 0.85rem; color: var(--text-muted);">
                        SKU: <strong><?= e($product['sku'] ?? 'N/A') ?></strong>
                        <?php if (!empty($product['hs_code'])): ?>
                            &bull; HS Code: <strong><?= e($product['hs_code']) ?></strong>
                        <?php endif; ?>
                    </span>
                </div>

                <!-- Product Multi-Image Gallery -->
                <?php
                $galleryImages = !empty($product['images']) ? $product['images'] : [];
                if (empty($galleryImages) && !empty($product['image_url'])) {
                    $galleryImages = [['id' => 0, 'image_url' => $product['image_url'], 'is_primary' => 1]];
                }
                ?>
                <?php if (!empty($galleryImages)): ?>
                    <div class="product-gallery" style="margin-bottom: 1.5rem;">
                        <!-- Main Display Image -->
                        <div style="position: relative; border-radius: var(--radius-md); overflow: hidden; background: #0c1829; aspect-ratio: 16/9; max-height: 420px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--border-color);">
                            <img id="mainGalleryImage" src="<?= e($galleryImages[0]['image_url']) ?>" alt="<?= e($product['title']) ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            <span id="galleryCounter" style="position: absolute; bottom: 12px; right: 12px; background: rgba(0,0,0,0.7); color: #fff; font-size: 0.75rem; font-weight: 600; padding: 3px 8px; border-radius: 4px;">
                                1 / <?= count($galleryImages) ?>
                            </span>
                        </div>

                        <!-- Thumbnails Row (if > 1 image) -->
                        <?php if (count($galleryImages) > 1): ?>
                            <div style="display: flex; gap: 0.6rem; margin-top: 0.75rem; overflow-x: auto; padding-bottom: 4px;">
                                <?php foreach ($galleryImages as $idx => $gImg): ?>
                                    <button type="button" onclick="selectGalleryImage('<?= e($gImg['image_url']) ?>', <?= $idx + 1 ?>, <?= count($galleryImages) ?>, this)" class="gallery-thumb-btn <?= $idx === 0 ? 'active' : '' ?>" style="flex-shrink: 0; width: 68px; height: 68px; border-radius: 6px; overflow: hidden; border: 2px solid <?= $idx === 0 ? 'var(--brand-primary)' : 'var(--border-color)' ?>; background: var(--bg-surface-muted); padding: 0; cursor: pointer; transition: border-color 0.2s;">
                                        <img src="<?= e($gImg['image_url']) ?>" alt="Thumbnail <?= $idx + 1 ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <script>
                    function selectGalleryImage(src, current, total, btn) {
                        const mainImg = document.getElementById('mainGalleryImage');
                        if (mainImg) mainImg.src = src;
                        const counter = document.getElementById('galleryCounter');
                        if (counter) counter.innerText = `${current} / ${total}`;
                        document.querySelectorAll('.gallery-thumb-btn').forEach(b => {
                            b.style.borderColor = 'var(--border-color)';
                        });
                        if (btn) btn.style.borderColor = 'var(--brand-primary)';
                    }
                    </script>
                <?php endif; ?>

                <h1 style="font-size: 1.85rem; font-weight: 800; line-height: 1.3; margin-bottom: 1rem;">
                    <?= e($product['title']) ?>
                </h1>

                <p style="font-size: 1rem; color: var(--text-secondary); line-height: 1.7; margin-bottom: 2rem;">
                    <?= nl2br(e($product['description'] ?? '')) ?>
                </p>

                <!-- Wholesale Tiered Pricing Matrix -->
                <?php if (!empty($product['price_tiers'])): ?>
                    <div style="margin-bottom: 2rem;">
                        <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.85rem;">📦 Volume Tiered Wholesale Pricing</h3>
                        <div class="table-responsive">
                            <table class="table" style="background: var(--bg-surface-muted); border-radius: var(--radius-md);">
                                <thead>
                                    <tr>
                                        <th>Order Quantity</th>
                                        <th>Unit Price</th>
                                        <th>Savings</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $firstPrice = (float)$product['price_tiers'][0]['unit_price'];
                                    foreach ($product['price_tiers'] as $t):
                                        $price = (float)$t['unit_price'];
                                        $discount = $firstPrice > 0 ? round((($firstPrice - $price) / $firstPrice) * 100) : 0;
                                    ?>
                                        <tr>
                                            <td>
                                                <strong><?= number_format($t['min_quantity']) ?> <?= !empty($t['max_quantity']) ? '- ' . number_format($t['max_quantity']) : '+' ?> <?= e($product['moq_unit']) ?></strong>
                                            </td>
                                            <td>
                                                <strong style="color: var(--brand-primary); font-size: 1.05rem;">
                                                    <?= e($product['currency']) ?> $<?= number_format($price, 2) ?>
                                                </strong>
                                            </td>
                                            <td>
                                                <?php if ($discount > 0): ?>
                                                    <span class="badge badge-verified">-<?= $discount ?>% Volume Discount</span>
                                                <?php else: ?>
                                                    <span style="color: var(--text-muted); font-size: 0.8rem;">Base Tier</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Dynamic Industry Technical Specifications (Roadmap Page 4 requirement) -->
                <div>
                    <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.85rem;">
                        ⚙️ Dynamic Technical Specifications (<?= ucfirst(str_replace('_', ' ', $product['sector'] ?? 'General')) ?>)
                    </h3>
                    
                    <?php if (empty($product['dynamic_attributes'])): ?>
                        <p style="color: var(--text-muted); font-size: 0.85rem;">Standard specifications apply.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <tbody>
                                    <?php foreach ($product['dynamic_attributes'] as $specKey => $specVal): ?>
                                        <tr>
                                            <td style="width: 35%; font-weight: 600; color: var(--text-secondary); text-transform: capitalize;">
                                                <?= str_replace('_', ' ', e($specKey)) ?>
                                            </td>
                                            <td>
                                                <strong><?= is_array($specVal) ? implode(', ', $specVal) : e((string)$specVal) ?></strong>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr>
                                        <td style="font-weight: 600; color: var(--text-secondary);">Production Lead Time</td>
                                        <td><strong><?= (int)$product['lead_time_days'] ?> Days from Order Confirmation</strong></td>
                                    </tr>
                                    <tr>
                                        <td style="font-weight: 600; color: var(--text-secondary);">Minimum Order Quantity (MOQ)</td>
                                        <td><strong><?= number_format($product['moq']) ?> <?= e($product['moq_unit']) ?></strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right: Supplier Identity & Commercial Action Card -->
        <div>
            <!-- Supplier Profile Card (FourSource Style) -->
            <div class="card" style="margin-bottom: 1.5rem; position: sticky; top: 90px;">
                <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; margin-bottom: 1.25rem;">
                    <div style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700; margin-bottom: 0.35rem;">Direct Manufacturer</div>
                    <h2 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 0.35rem;">
                        <a href="<?= url('/showroom/' . e($product['company_slug'])) ?>">
                            <?= e($product['company_name']) ?>
                        </a>
                    </h2>
                    <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.75rem;">
                        📍 <?= e($product['city'] ? $product['city'] . ', ' : '') ?><?= e($product['country_code']) ?> &bull; <?= ucfirst(e($product['company_type'])) ?>
                    </p>

                    <?php if ($product['verification_status'] === 'verified'): ?>
                        <span class="badge badge-verified">
                            ✓ <?= e($product['verification_badge'] ?? 'Verified Manufacturer') ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Price & MOQ Summary -->
                <div style="margin-bottom: 1.5rem;">
                    <div style="font-size: 0.8rem; color: var(--text-muted);">Starting Wholesale Price:</div>
                    <div style="font-size: 2rem; font-weight: 800; color: var(--brand-primary); line-height: 1.2;">
                        <?= e($product['currency']) ?> $<?= number_format((float)$product['base_price'], 2) ?>
                        <span style="font-size: 0.9rem; font-weight: 500; color: var(--text-secondary);">/ <?= e($product['moq_unit']) ?></span>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--text-secondary); margin-top: 0.25rem;">
                        MOQ: <strong><?= number_format($product['moq']) ?> <?= e($product['moq_unit']) ?></strong>
                    </div>
                </div>

                <!-- Commercial Call To Actions -->
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <form action="<?= url('/messages/start') ?>" method="POST" style="margin: 0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="target_company_id" value="<?= (int)$product['company_id'] ?>">
                        <input type="hidden" name="context_type" value="product">
                        <input type="hidden" name="context_id" value="<?= (int)$product['id'] ?>">
                        <input type="hidden" name="subject" value="Commercial Inquiry: <?= e($product['title']) ?>">
                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            💬 Send Direct Product Inquiry
                        </button>
                    </form>

                    <a href="<?= url('/samples/request/' . (int)$product['id']) ?>" class="btn btn-outline-dark" style="width: 100%; font-weight: 600;">
                        🧪 Request Commercial Sample
                    </a>

                    <a href="<?= url('/showroom/' . e($product['company_slug'])) ?>" class="btn btn-outline" style="width: 100%;">
                        🏢 Visit Verified Showroom &rarr;
                    </a>

                    <form action="<?= url('/marketplace/favorite') ?>" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                        <button type="submit" class="btn btn-outline-dark" style="width: 100%;">
                            <?= $isFavorite ? '❤️ In Your Favorites' : '🤍 Add to Favorites' ?>
                        </button>
                    </form>

                    <a href="<?= url('/compare?ids=' . (int)$product['id']) ?>" class="btn btn-outline-dark" style="width: 100%;">
                        ⚖️ Add to Product Comparison
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
