<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span class="badge" style="background: var(--bg-surface); border: 1px solid var(--border-color); font-weight: 700;">
                        Sample #<?= e($sample['sample_number']) ?>
                    </span>
                    <span class="badge <?= $sample['status'] === 'delivered' ? 'badge-verified' : 'badge-supplier' ?>">
                        Status: <?= ucfirst(e($sample['status'])) ?>
                    </span>
                </div>
                <h1 style="font-size: 1.5rem; font-weight: 800;"><?= e($sample['product_title']) ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">
                    Between <strong><?= e($sample['buyer_name']) ?></strong> (Buyer) and <strong><?= e($sample['supplier_name']) ?></strong> (Supplier)
                </p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/product/' . e($sample['product_slug'])) ?>" class="btn btn-sm btn-outline-dark" target="_blank">
                    📦 View Product
                </a>
                <a href="<?= url('/samples') ?>" class="btn btn-sm btn-outline-dark">
                    ← Back to Samples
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
    <?php if ($msg = \Core\Session::flash('success')): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #dcfce7; border: 1px solid #4ade80; color: #166534;">
            ✅ <?= e($msg) ?>
        </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
        
        <!-- Left Column: Details -->
        <div>
            <!-- Overview Card -->
            <div class="card" style="padding: 1.75rem; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">Sample Specifications & Terms</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; font-size: 0.85rem;">
                    <div>
                        <span style="color: var(--text-muted); display: block;">Requested Quantity:</span>
                        <strong><?= (int)$sample['quantity'] ?> <?= e($sample['unit']) ?></strong>
                    </div>
                    <div>
                        <span style="color: var(--text-muted); display: block;">Cost Agreement:</span>
                        <strong style="text-transform: capitalize;"><?= str_replace('_', ' ', e($sample['cost_type'])) ?></strong>
                    </div>
                    <div>
                        <span style="color: var(--text-muted); display: block;">Sample Fee:</span>
                        <strong><?= e($sample['currency']) ?> $<?= number_format((float)$sample['sample_fee'], 2) ?></strong>
                    </div>
                    <div>
                        <span style="color: var(--text-muted); display: block;">Requested Date:</span>
                        <strong><?= date('M d, Y H:i', strtotime($sample['created_at'])) ?></strong>
                    </div>
                </div>

                <?php if (!empty($sample['custom_specifications'])): ?>
                    <div style="margin-top: 1.25rem; background: var(--bg-surface); padding: 1rem; border-radius: 6px; border-left: 3px solid var(--brand-primary);">
                        <strong style="font-size: 0.85rem; display: block; margin-bottom: 0.25rem;">Custom Specifications:</strong>
                        <p style="font-size: 0.85rem; color: var(--text-secondary); margin: 0; line-height: 1.4;">
                            <?= nl2br(e($sample['custom_specifications'])) ?>
                        </p>
                    </div>
                <?php endif; ?>

                <div style="margin-top: 1.25rem; border-top: 1px solid var(--border-color); padding-top: 1rem;">
                    <strong style="font-size: 0.85rem; display: block; margin-bottom: 0.25rem;">Delivery Address:</strong>
                    <div style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.4;">
                        <?= nl2br(e($sample['shipping_address'])) ?><br>
                        <strong>Country:</strong> <?= e($sample['country_code']) ?>
                    </div>
                </div>
            </div>

            <!-- Courier & Logistics Card -->
            <div class="card" style="padding: 1.75rem; margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">📦 Courier & Tracking Information</h3>
                <?php if (!empty($sample['tracking_number'])): ?>
                    <div style="display: flex; align-items: center; justify-content: space-between; background: rgba(37, 99, 235, 0.05); padding: 1rem; border-radius: 8px; border: 1px solid rgba(37, 99, 235, 0.2);">
                        <div>
                            <div style="font-size: 0.8rem; color: var(--text-muted);">Carrier Service</div>
                            <strong style="font-size: 1.1rem; color: #1e40af;"><?= e($sample['courier_name'] ?: 'International Express') ?></strong>
                            <div style="font-size: 0.85rem; margin-top: 0.25rem;">
                                Tracking Code: <code style="font-weight: 700; font-size: 0.95rem; color: #2563eb;"><?= e($sample['tracking_number']) ?></code>
                            </div>
                        </div>
                        <?php if ($sample['shipped_at']): ?>
                            <div style="text-align: right; font-size: 0.8rem; color: var(--text-muted);">
                                Dispatched on:<br>
                                <strong><?= date('M d, Y', strtotime($sample['shipped_at'])) ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">
                        Tracking code will appear here once the supplier dispatches the sample via DHL, FedEx, or Aramex.
                    </p>
                <?php endif; ?>
            </div>

            <!-- Evaluation Card -->
            <?php if ($sample['evaluation_result']): ?>
                <div class="card" style="padding: 1.75rem; border-left: 4px solid var(--brand-primary);">
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">🧪 Buyer Evaluation Verdict</h3>
                    <div style="margin-bottom: 0.75rem;">
                        <span class="badge <?= $sample['evaluation_result'] === 'accepted_for_bulk' ? 'badge-verified' : 'badge-supplier' ?>" style="font-size: 0.8rem; font-weight: 700;">
                            <?= str_replace('_', ' ', strtoupper(e($sample['evaluation_result']))) ?>
                        </span>
                        <span style="font-size: 0.8rem; color: var(--text-muted); margin-left: 0.5rem;">
                            Evaluated on <?= date('M d, Y', strtotime($sample['evaluated_at'])) ?>
                        </span>
                    </div>
                    <?php if (!empty($sample['evaluation_feedback'])): ?>
                        <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5; margin: 0;">
                            <?= nl2br(e($sample['evaluation_feedback'])) ?>
                        </p>
                    <?php endif; ?>

                    <?php if ($sample['evaluation_result'] === 'accepted_for_bulk' && $isBuyer): ?>
                        <div style="margin-top: 1.25rem; border-top: 1px solid var(--border-color); padding-top: 1rem;">
                            <a href="<?= url('/orders/create') ?>" class="btn btn-primary btn-sm">
                                🚀 Convert to Bulk Purchase Order
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Column: Interactive Actions -->
        <div>
            <!-- Supplier Action Panel -->
            <?php if ($isSupplier && in_array($sample['status'], ['requested', 'approved', 'preparing'], true)): ?>
                <div class="card" style="padding: 1.5rem; margin-bottom: 1.5rem;">
                    <h4 style="font-size: 1rem; font-weight: 700; margin-bottom: 1rem;">⚙️ Supplier Actions</h4>
                    
                    <form action="<?= url('/samples/' . (int)$sample['id'] . '/status') ?>" method="POST" style="margin-bottom: 1.25rem;">
                        <?= csrf_field() ?>
                        <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Update Status</label>
                        <select name="status" class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem; margin-bottom: 0.75rem;">
                            <option value="approved" <?= $sample['status'] === 'approved' ? 'selected' : '' ?>>Approve Sample Request</option>
                            <option value="preparing" <?= $sample['status'] === 'preparing' ? 'selected' : '' ?>>In Production / Preparing</option>
                            <option value="rejected">Decline Sample Request</option>
                        </select>
                        <button type="submit" class="btn btn-outline-dark btn-sm" style="width: 100%;">Save Status</button>
                    </form>

                    <hr style="border: none; border-top: 1px solid var(--border-color); margin: 1.25rem 0;">

                    <!-- Dispatch Form -->
                    <form action="<?= url('/samples/' . (int)$sample['id'] . '/status') ?>" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="shipped">
                        <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">🚀 Dispatch Courier & Tracking</label>
                        <input type="text" name="courier_name" placeholder="Courier (DHL, FedEx, UPS)" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem; margin-bottom: 0.5rem;">
                        <input type="text" name="tracking_number" placeholder="Tracking Number / AWB" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem; margin-bottom: 0.75rem;">
                        <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; font-weight: 700;">Mark as Shipped & Add Tracking</button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Buyer Evaluation Panel -->
            <?php if ($isBuyer && in_array($sample['status'], ['shipped', 'delivered'], true) && empty($sample['evaluation_result'])): ?>
                <div class="card" style="padding: 1.5rem; margin-bottom: 1.5rem; border-top: 3px solid var(--brand-primary);">
                    <h4 style="font-size: 1rem; font-weight: 700; margin-bottom: 1rem;">📝 Submit Sample Evaluation</h4>
                    <form action="<?= url('/samples/' . (int)$sample['id'] . '/evaluate') ?>" method="POST">
                        <?= csrf_field() ?>
                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Sample Verdict *</label>
                            <select name="evaluation_result" required class="form-control" style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;">
                                <option value="accepted_for_bulk">✅ Accepted for Bulk Order (100% Quality Match)</option>
                                <option value="revision_required">⚠️ Revision Required (Color / Size adjustment needed)</option>
                                <option value="rejected">❌ Rejected (Quality failed to meet standards)</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.35rem;">Technical Feedback *</label>
                            <textarea name="evaluation_feedback" rows="4" required class="form-control" placeholder="Describe fabric hand-feel, measurement tolerance, color accuracy..." style="width: 100%; border-radius: 6px; padding: 0.5rem; font-size: 0.85rem;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; font-weight: 700;">Submit Evaluation Verdict</button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Direct Contact Card -->
            <div class="card" style="padding: 1.5rem; background: var(--bg-surface);">
                <h4 style="font-size: 0.95rem; font-weight: 700; margin-bottom: 0.5rem;">💬 Quick Communication</h4>
                <p style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 1rem;">
                    Discuss sample adjustments directly through B2B encrypted messaging.
                </p>
                <a href="<?= url('/messages') ?>" class="btn btn-outline-dark btn-sm" style="width: 100%; text-align: center;">
                    Open Messages Hub
                </a>
            </div>
        </div>

    </div>
</div>
