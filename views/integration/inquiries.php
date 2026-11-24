<div class="hero" style="padding: 2.5rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="hero-pill" style="margin-bottom: 0.75rem;">
                    <span>📥 External Website Sourcing Inquiries</span>
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">Website Talep Form Submissions</h1>
                <p style="color: #cbd5e1; max-width: 700px; font-size: 1rem;">
                    Commercial inquiries submitted by international buyers through your embedded factory website forms.
                </p>
            </div>
            <div>
                <a href="<?= url('/integrations') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.25);">
                    &larr; API & Integrations Hub
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Inquiries Table Card -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700;">Inquiries Received (<?= count($inquiries) ?>)</h3>
        </div>

        <?php if (empty($inquiries)): ?>
            <div style="padding: 3.5rem 1.5rem; text-align: center; color: var(--text-muted);">
                <h4>No external website inquiries received yet</h4>
                <p>Embed the inquiry form widget on your factory's official website to capture wholesale buyer leads directly.</p>
                <a href="<?= url('/integrations') ?>" class="btn btn-primary" style="margin-top: 1rem;">View Embed Code</a>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                    <thead>
                        <tr style="background: var(--bg-surface); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">
                            <th style="padding: 0.85rem 1.25rem;">Date & Buyer</th>
                            <th style="padding: 0.85rem 1rem;">Location & Contact</th>
                            <th style="padding: 0.85rem 1rem;">Product / Requirement</th>
                            <th style="padding: 0.85rem 1rem;">Target Qty</th>
                            <th style="padding: 0.85rem 1rem;">Status</th>
                            <th style="padding: 0.85rem 1.25rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inquiries as $inq): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 1rem 1.25rem;">
                                    <strong><?= e($inq['buyer_name']) ?></strong>
                                    <div style="font-size: 0.78rem; color: var(--text-muted); margin-top: 2px;">
                                        <?= date('d.m.Y H:i', strtotime($inq['created_at'])) ?>
                                        <?php if (!empty($inq['source_domain'])): ?>
                                            &bull; via <code><?= e($inq['source_domain']) ?></code>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <div><?= e($inq['buyer_email']) ?></div>
                                    <div style="font-size: 0.78rem; color: var(--text-muted);">
                                        📍 <?= e($inq['buyer_country']) ?> <?= !empty($inq['buyer_phone']) ? '&bull; ' . e($inq['buyer_phone']) : '' ?>
                                    </div>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <?php if (!empty($inq['product_title'])): ?>
                                        <div style="font-weight: 600; color: #0284c7;"><?= e($inq['product_title']) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: 0.85rem; color: var(--text-color); max-width: 400px; line-height: 1.4;">
                                        <?= nl2br(e($inq['message'])) ?>
                                    </div>
                                </td>

                                <td style="padding: 1rem 1rem; font-weight: 700;">
                                    <?= number_format((float)$inq['quantity']) ?> units
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <?php 
                                        $statusColors = [
                                            'new' => 'background: #dbeafe; color: #1e40af;',
                                            'contacted' => 'background: #fef3c7; color: #92400e;',
                                            'converted_to_rfq' => 'background: #dcfce7; color: #166534;',
                                            'archived' => 'background: #f1f5f9; color: #64748b;'
                                        ];
                                    ?>
                                    <span class="badge" style="<?= $statusColors[$inq['status']] ?? '' ?> font-size: 0.8rem; text-transform: uppercase;">
                                        <?= str_replace('_', ' ', e($inq['status'])) ?>
                                    </span>
                                </td>

                                <td style="padding: 1rem 1.25rem; text-align: right;">
                                    <div style="display: flex; gap: 6px; justify-content: flex-end;">
                                        <?php if ($inq['status'] === 'new'): ?>
                                            <form action="<?= url('/integrations/inquiries/' . $inq['id'] . '/status') ?>" method="POST" style="margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="contacted">
                                                <button type="submit" class="btn btn-sm btn-outline">Mark Contacted</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
