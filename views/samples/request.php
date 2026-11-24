<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">🧪 Request Commercial Sample</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Order pre-production sample or fabric swatch directly from the manufacturer</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/product/' . e($product['slug'])) ?>" class="btn btn-sm btn-outline-dark">
                    ← Back to Product
                </a>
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

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
        
        <!-- Form -->
        <div class="card" style="padding: 2rem;">
            <form action="<?= url('/samples/request/' . (int)$product['id']) ?>" method="POST">
                <?= csrf_field() ?>

                <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                    <div style="font-size: 0.85rem; color: var(--text-muted);">Selected Product:</div>
                    <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--text-primary); margin: 0.25rem 0 0.5rem;">
                        <?= e($product['title']) ?>
                    </h3>
                    <div style="font-size: 0.85rem; color: var(--text-secondary);">
                        Manufacturer: <strong><?= e($product['supplier_name']) ?></strong> (<?= e($product['supplier_country']) ?>) • 
                        Catalog Base Price: <strong><?= e($product['currency']) ?> $<?= number_format((float)$product['base_price'], 2) ?></strong>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">
                            Sample Quantity *
                        </label>
                        <input type="number" name="quantity" min="1" max="100" value="1" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">
                            Unit of Measure
                        </label>
                        <select name="unit" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                            <option value="pieces">Pieces / Units</option>
                            <option value="swatch">Fabric Swatch Card</option>
                            <option value="meters">Meters (Sample Length)</option>
                            <option value="kg">Kilograms (Yarn/Fiber)</option>
                            <option value="pairs">Pairs</option>
                            <option value="sets">Sets</option>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">
                        Sample Cost Terms
                    </label>
                    <select name="cost_type" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem;">
                        <option value="buyer_pays_courier" selected>Buyer Pays Express Courier (Supplier provides sample free)</option>
                        <option value="free">Complimentary Sample (Supplier covers sample & delivery)</option>
                        <option value="sample_fee_applies">Sample Fee Applies (Paid by buyer, deductible from bulk order)</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">
                        Custom Specifications / Special Requirements
                    </label>
                    <textarea name="custom_specifications" rows="3" class="form-control" placeholder="Specify requested color codes (Pantone), size, GSM, finish, or private label tags..." style="width: 100%; border-radius: 6px; padding: 0.6rem; font-size: 0.85rem;"></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">
                            Delivery Shipping Address *
                        </label>
                        <textarea name="shipping_address" rows="3" required class="form-control" placeholder="Full street address, attention name, company, postal code, phone number..." style="width: 100%; border-radius: 6px; padding: 0.6rem; font-size: 0.85rem;"><?= e($company['address'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.35rem;">
                            Country (ISO)
                        </label>
                        <input type="text" name="country_code" maxlength="3" value="<?= e($company['country_code'] ?? 'DE') ?>" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.6rem; text-transform: uppercase;">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 1rem;">
                    <a href="<?= url('/product/' . e($product['slug'])) ?>" class="btn btn-outline-dark">Cancel</a>
                    <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem; font-weight: 700;">
                        🚀 Submit Sample Request
                    </button>
                </div>
            </form>
        </div>

        <!-- Sidebar / Guidance -->
        <div>
            <div class="card" style="padding: 1.5rem; background: var(--bg-surface); border: 1px solid var(--border-color); margin-bottom: 1.5rem;">
                <h4 style="font-size: 0.95rem; font-weight: 700; margin-bottom: 0.75rem;">💡 FourSource Sample Best Practices</h4>
                <ul style="font-size: 0.8rem; color: var(--text-secondary); padding-left: 1.2rem; line-height: 1.6;">
                    <li><strong>Inspection & Testing:</strong> When the physical sample arrives, test for shrinkage, rub fastness, and dimensional stability.</li>
                    <li><strong>Evaluation Loop:</strong> You will be able to mark the sample as <em>Accepted for Bulk</em>, <em>Revision Required</em>, or <em>Rejected</em> with detailed notes.</li>
                    <li><strong>Courier Tracking:</strong> The supplier will provide a DHL / FedEx tracking number once dispatched.</li>
                    <li><strong>Direct Conversion:</strong> Approved samples can be directly converted into a commercial purchase order.</li>
                </ul>
            </div>
        </div>

    </div>
</div>
