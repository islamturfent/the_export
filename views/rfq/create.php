<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">+ Post Request for Quotation (RFQ)</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Submit procurement requirements to verified international manufacturers</p>
            </div>
            <a href="<?= url('/rfq') ?>" class="btn btn-sm btn-outline-dark">&larr; Back to RFQ Board</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem; max-width: 850px;">
    <div class="card">
        <form action="<?= url('/rfq/store') ?>" method="POST">
            <?= csrf_field() ?>

            <!-- Title & Category -->
            <div class="form-group">
                <label class="form-label" for="rfq-title">Purchase Inquiry Title *</label>
                <input type="text" id="rfq-title" name="title" class="form-control" required placeholder="e.g. 50,000 Meters GOTS Certified Organic Cotton Poplin">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="rfq-category">Product Category *</label>
                    <select id="rfq-category" name="category_id" class="form-select" required>
                        <option value="">Select Category Taxonomy</option>
                        <?php foreach ($categories as $cat): ?>
                            <optgroup label="<?= e($cat['icon'] ?? '') ?> <?= e($cat['name']) ?>">
                                <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?> (General)</option>
                                <?php foreach ($cat['subcategories'] as $sub): ?>
                                    <option value="<?= (int)$sub['id'] ?>">&bull; <?= e($sub['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="rfq-qty">Required Order Volume *</label>
                    <div style="display: flex; gap: 0.5rem;">
                        <input type="number" step="0.01" id="rfq-qty" name="quantity" class="form-control" required placeholder="50000">
                        <input type="text" name="quantity_unit" class="form-control" value="meters" style="width: 120px;" placeholder="Unit (meters, pcs)">
                    </div>
                </div>
            </div>

            <!-- Commercial Delivery & Incoterms -->
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="rfq-incoterm">Incoterm *</label>
                    <select id="rfq-incoterm" name="incoterm" class="form-select">
                        <option value="FOB">FOB (Free on Board)</option>
                        <option value="CIF">CIF (Cost, Insurance & Freight)</option>
                        <option value="EXW">EXW (Ex Works / Factory Gate)</option>
                        <option value="DDP">DDP (Delivered Duty Paid)</option>
                        <option value="CFR">CFR (Cost & Freight)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="rfq-target-price">Target Unit Price (Optional)</label>
                    <div style="display: flex; gap: 0.5rem;">
                        <input type="number" step="0.01" id="rfq-target-price" name="target_unit_price" class="form-control" placeholder="e.g. 6.50">
                        <select name="currency" class="form-select" style="width: 90px;">
                            <option value="USD">USD</option>
                            <option value="EUR">EUR</option>
                            <option value="TRY">TRY</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="rfq-deadline">Delivery Deadline</label>
                    <input type="date" id="rfq-deadline" name="delivery_deadline" class="form-control">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label class="form-label" for="rfq-dest-country">Destination Country</label>
                    <select id="rfq-dest-country" name="destination_country" class="form-select">
                        <option value="DE">Germany (DE)</option>
                        <option value="TR">Turkiye (TR)</option>
                        <option value="GB">United Kingdom (GB)</option>
                        <option value="US">United States (US)</option>
                        <option value="FR">France (FR)</option>
                        <option value="IT">Italy (IT)</option>
                        <option value="NL">Netherlands (NL)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="rfq-dest-city">Port / City of Destination</label>
                    <input type="text" id="rfq-dest-city" name="destination_city" class="form-control" placeholder="e.g. Hamburg Port, Munich">
                </div>
            </div>

            <!-- Technical Specifications -->
            <div class="form-group">
                <label class="form-label" for="rfq-specs">Technical Specifications & Quality Requirements *</label>
                <textarea id="rfq-specs" name="technical_specifications" class="form-control" rows="5" required placeholder="Specify technical parameters, required certifications (e.g. ISO 9001, GOTS, OEKO-TEX), yarn count, dimensional tolerances, packaging rules, and testing standards..."></textarea>
            </div>

            <!-- Confidential RFQ Option (Roadmap feature) -->
            <div class="form-group" style="background: var(--bg-surface-muted); padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-color);">
                <label style="display: flex; align-items: flex-start; gap: 0.75rem; cursor: pointer;">
                    <input type="checkbox" name="is_confidential" value="1" style="margin-top: 3px;">
                    <div>
                        <strong style="color: var(--text-primary); font-size: 0.95rem;">🔒 Confidential Inquiry (Mask Buyer Identity)</strong>
                        <p style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 2px;">
                            Your company brand name will be masked as <em>"Confidential Verified Buyer"</em> on public boards. Your identity will only be revealed to a supplier whose quotation you accept.
                        </p>
                    </div>
                </label>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                Publish RFQ to Global Sourcing Pool &rarr;
            </button>
        </form>
    </div>
</div>
