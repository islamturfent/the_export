<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                    <span class="badge badge-buyer"><?= e($rfq['category_name']) ?></span>
                    <span class="badge <?= $rfq['status'] === 'awarded' ? 'badge-verified' : ($rfq['status'] === 'published' ? 'badge-buyer' : 'badge-supplier') ?>">
                        <?= strtoupper(e($rfq['status'])) ?>
                    </span>
                    <?php if ($rfq['is_masked']): ?>
                        <span class="badge" style="background:#f1f5f9; color:#475569;">🔒 Confidential Buyer</span>
                    <?php endif; ?>
                </div>
                <h1 style="font-size: 1.65rem; font-weight: 800; line-height: 1.3; margin-bottom: 0.25rem;">
                    <?= e($rfq['title']) ?>
                </h1>
                <p style="color: var(--text-secondary); font-size: 0.85rem;">
                    Buyer: <strong><?= e($rfq['display_company_name']) ?></strong> &bull;
                    Destination: <strong><?= e($rfq['destination_city'] ? $rfq['destination_city'] . ', ' : '') ?><?= e($rfq['destination_country']) ?></strong> &bull;
                    Closes: <strong><?= date('M d, Y', strtotime($rfq['expires_at'])) ?></strong>
                </p>
            </div>
            
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/rfq') ?>" class="btn btn-sm btn-outline-dark">&larr; RFQ Board</a>
                <?php if ($isBuyer && !empty($rfq['quotations'])): ?>
                    <a href="<?= url('/rfq/compare/' . (int)$rfq['id']) ?>" class="btn btn-sm btn-primary">
                        ⚖️ Compare <?= count($rfq['quotations']) ?> Proposals
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
        
        <!-- Left: Technical Specification Sheet & Buyer Quotations Table -->
        <div>
            <!-- Procurement Parameters Summary Card -->
            <div class="card" style="margin-bottom: 1.75rem;">
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; background: var(--bg-surface-muted); padding: 1.25rem; border-radius: var(--radius-md); margin-bottom: 1.5rem;">
                    <div>
                        <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; display: block;">Required Volume</span>
                        <strong style="font-size: 1.25rem; color: var(--text-primary);"><?= number_format((float)$rfq['quantity']) ?> <?= e($rfq['quantity_unit']) ?></strong>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; display: block;">Delivery Incoterm</span>
                        <strong style="font-size: 1.25rem; color: var(--brand-primary);"><?= e($rfq['incoterm']) ?></strong>
                    </div>
                    <div>
                        <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; display: block;">Target Unit Price</span>
                        <strong style="font-size: 1.25rem; color: var(--success);">
                            <?= !empty($rfq['target_unit_price']) ? e($rfq['currency']) . ' $' . number_format((float)$rfq['target_unit_price'], 2) : 'Open to Bids' ?>
                        </strong>
                    </div>
                </div>

                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.75rem;">📋 Technical Specifications & Requirements</h3>
                <div style="font-size: 0.95rem; color: var(--text-secondary); line-height: 1.7; white-space: pre-wrap; background: var(--bg-surface); border: 1px solid var(--border-color); padding: 1.25rem; border-radius: var(--radius-md);">
                    <?= e($rfq['technical_specifications']) ?>
                </div>
            </div>

            <!-- Buyer View: Received Quotations Table -->
            <?php if ($isBuyer): ?>
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                        <h3 style="font-size: 1.2rem; font-weight: 700;">
                            📥 Received Supplier Quotations (<?= count($rfq['quotations']) ?>)
                        </h3>
                        <?php if (count($rfq['quotations']) >= 2): ?>
                            <a href="<?= url('/rfq/compare/' . (int)$rfq['id']) ?>" class="btn btn-sm btn-primary">
                                ⚖️ Side-by-Side Comparison
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($rfq['quotations'])): ?>
                        <p style="color: var(--text-muted); font-size: 0.85rem;">No quotations received from suppliers yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Supplier</th>
                                        <th>Unit Price</th>
                                        <th>Total Price</th>
                                        <th>Lead Time</th>
                                        <th>Terms</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rfq['quotations'] as $q): ?>
                                        <tr style="<?= $q['status'] === 'accepted' ? 'background: rgba(16, 185, 129, 0.08);' : '' ?>">
                                            <td>
                                                <strong>
                                                    <a href="<?= url('/showroom/' . e($q['supplier_slug'])) ?>" target="_blank">
                                                        <?= e($q['supplier_company_name']) ?>
                                                    </a>
                                                </strong>
                                                <?php if ($q['verification_status'] === 'verified'): ?>
                                                    <span class="badge badge-verified" style="font-size: 0.65rem;">✓ Verified</span>
                                                <?php endif; ?>
                                                <?php if ($q['version'] > 1): ?>
                                                    <span class="badge badge-buyer" style="font-size: 0.65rem;">v<?= (int)$q['version'] ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong style="color: var(--brand-primary); font-size: 1.05rem;">
                                                    <?= e($q['currency']) ?> $<?= number_format((float)$q['unit_price'], 2) ?>
                                                </strong>
                                            </td>
                                            <td>
                                                <strong><?= e($q['currency']) ?> $<?= number_format((float)$q['total_price'], 2) ?></strong>
                                            </td>
                                            <td><?= (int)$q['lead_time_days'] ?> Days</td>
                                            <td style="font-size: 0.8rem; color: var(--text-secondary);"><?= e($q['payment_terms']) ?></td>
                                            <td>
                                                <span class="badge <?= $q['status'] === 'accepted' ? 'badge-verified' : ($q['status'] === 'rejected' ? 'badge-supplier' : 'badge-buyer') ?>">
                                                    <?= strtoupper(e($q['status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($rfq['status'] === 'published' && $q['status'] !== 'accepted' && $q['status'] !== 'rejected'): ?>
                                                    <div style="display: flex; gap: 0.35rem;">
                                                        <form action="<?= url('/quotations/accept/' . (int)$q['id']) ?>" method="POST" onsubmit="return confirm('Accept this quotation and award the RFQ contract?');" style="display:inline;">
                                                            <?= csrf_field() ?>
                                                            <button type="submit" class="btn btn-sm btn-primary" style="padding: 2px 8px; font-size: 0.75rem;">Accept</button>
                                                        </form>
                                                        <form action="<?= url('/quotations/reject/' . (int)$q['id']) ?>" method="POST" onsubmit="return confirm('Decline this proposal?');" style="display:inline;">
                                                            <?= csrf_field() ?>
                                                            <button type="submit" class="btn btn-sm btn-outline-dark" style="color: var(--danger); padding: 2px 8px; font-size: 0.75rem;">Reject</button>
                                                        </form>
                                                    </div>
                                                <?php elseif ($q['status'] === 'accepted'): ?>
                                                    <strong style="color: var(--success); font-size: 0.8rem;">✓ Contract Awarded</strong>
                                                <?php else: ?>
                                                    <span style="color: var(--text-muted); font-size: 0.8rem;">Closed</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right: Supplier Proposal Submission Form / Action Card -->
        <div>
            <?php if (!$isBuyer): ?>
                <div class="card" style="position: sticky; top: 90px;">
                    <?php if ($myQuote): ?>
                        <!-- Already Quoted View -->
                        <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 1rem;">
                            <span class="badge badge-verified" style="margin-bottom: 0.5rem;">✓ Proposal Submitted</span>
                            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.25rem;">Your Submitted Quotation</h3>
                            <div style="font-size: 1.5rem; font-weight: 800; color: var(--brand-primary); margin: 0.5rem 0;">
                                <?= e($myQuote['currency']) ?> $<?= number_format((float)$myQuote['unit_price'], 2) ?>
                                <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 500;">/ <?= e($rfq['quantity_unit']) ?></span>
                            </div>
                            <p style="font-size: 0.85rem; color: var(--text-secondary);">
                                Total: <strong><?= e($myQuote['currency']) ?> $<?= number_format((float)$myQuote['total_price'], 2) ?></strong> &bull;
                                Lead Time: <strong><?= (int)$myQuote['lead_time_days'] ?> Days</strong> &bull;
                                Version: <strong>v<?= (int)$myQuote['version'] ?></strong>
                            </p>
                            <div style="font-size: 0.85rem; margin-top: 0.5rem;">
                                Status: <span class="badge <?= $myQuote['status'] === 'accepted' ? 'badge-verified' : ($myQuote['status'] === 'rejected' ? 'badge-supplier' : 'badge-buyer') ?>"><?= strtoupper(e($myQuote['status'])) ?></span>
                            </div>
                        </div>

                        <!-- Quotation Revision Form -->
                        <?php if ($rfq['status'] === 'published' && $myQuote['status'] !== 'accepted'): ?>
                            <h4 style="font-size: 1rem; font-weight: 700; margin-bottom: 0.75rem;">Submit Price Revision</h4>
                            <form action="<?= url('/quotations/revise/' . (int)$myQuote['id']) ?>" method="POST">
                                <?= csrf_field() ?>

                                <div class="form-group">
                                    <label class="form-label" for="rev-unit-price">Revised Unit Price ($)</label>
                                    <input type="number" step="0.01" id="rev-unit-price" name="unit_price" class="form-control" value="<?= (float)$myQuote['unit_price'] ?>" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="rev-lead">Revised Lead Time (Days)</label>
                                    <input type="number" id="rev-lead" name="lead_time_days" class="form-control" value="<?= (int)$myQuote['lead_time_days'] ?>" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="rev-notes">Revision Note to Buyer</label>
                                    <textarea id="rev-notes" name="notes" class="form-control" rows="2" placeholder="e.g. Adjusted price based on improved yarn sourcing..."></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary" style="width: 100%;">
                                    Submit Revised Proposal &rarr;
                                </button>
                            </form>
                        <?php endif; ?>

                    <?php else: ?>
                        <!-- Submit First Quote Form -->
                        <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 1.25rem;">
                            <h3 style="font-size: 1.25rem; font-weight: 800; margin-bottom: 0.25rem;">Submit Commercial Quotation</h3>
                            <p style="font-size: 0.85rem; color: var(--text-secondary);">Direct wholesale proposal submitted on behalf of your manufacturing workspace.</p>
                        </div>

                        <?php if ($isLoggedIn): ?>
                            <form action="<?= url('/quotations/store') ?>" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="rfq_id" value="<?= (int)$rfq['id'] ?>">

                                <div class="form-group">
                                    <label class="form-label" for="quote-unit-price">Unit Price (<?= e($rfq['currency']) ?>) *</label>
                                    <input type="number" step="0.01" id="quote-unit-price" name="unit_price" class="form-control" required placeholder="e.g. 6.20">
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="quote-lead">Production Lead Time (Days) *</label>
                                    <input type="number" id="quote-lead" name="lead_time_days" class="form-control" value="30" required>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="quote-inco">Offered Incoterm</label>
                                    <select id="quote-inco" name="incoterm" class="form-select">
                                        <option value="<?= e($rfq['incoterm']) ?>"><?= e($rfq['incoterm']) ?> (Requested by Buyer)</option>
                                        <option value="FOB">FOB</option>
                                        <option value="CIF">CIF</option>
                                        <option value="EXW">EXW</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="quote-payment">Commercial Payment Terms</label>
                                    <input type="text" id="quote-payment" name="payment_terms" class="form-control" value="30% Advance T/T, 70% against B/L copy">
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="quote-valid">Quotation Validity Deadline</label>
                                    <input type="date" id="quote-valid" name="validity_date" class="form-control" value="<?= date('Y-m-d', time() + (30 * 86400)) ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label" for="quote-notes">Proposal Notes & Certification Proof</label>
                                    <textarea id="quote-notes" name="notes" class="form-control" rows="3" placeholder="Confirm availability, mill testing standards, lab dip delivery..."></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary" style="width: 100%;">
                                    Submit Commercial Bid &rarr;
                                </button>
                            </form>
                        <?php else: ?>
                            <div style="text-align: center; padding: 1rem 0;">
                                <p style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 1rem;">
                                    Please log in to your supplier company account to submit commercial quotations for this RFQ.
                                </p>
                                <a href="<?= url('/login') ?>" class="btn btn-primary" style="width: 100%;">Log In as Supplier &rarr;</a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Buyer Summary Sidebar -->
                <div class="card" style="position: sticky; top: 90px;">
                    <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem;">📊 Procurement Summary</h3>
                    <div style="font-size: 0.85rem; color: var(--text-secondary); display: flex; flex-direction: column; gap: 0.75rem;">
                        <div>Status: <span class="badge badge-buyer"><?= strtoupper(e($rfq['status'])) ?></span></div>
                        <div>Total Received Quotes: <strong><?= count($rfq['quotations']) ?></strong></div>
                        <div>Target Unit Price: <strong><?= !empty($rfq['target_unit_price']) ? e($rfq['currency']) . ' $' . number_format((float)$rfq['target_unit_price'], 2) : 'Open' ?></strong></div>
                        <div>Destination: <strong><?= e($rfq['destination_city'] ?? '') ?>, <?= e($rfq['destination_country']) ?></strong></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
