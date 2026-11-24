<div class="hero" style="padding: 2.5rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="hero-pill" style="margin-bottom: 0.75rem;">
                    <span>⚡ Producer ERP, Webhook & API Infrastructure</span>
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">API & Website Integrations</h1>
                <p style="color: #cbd5e1; max-width: 720px; font-size: 1rem;">
                    Sync product catalogs, automate SKU inventory updates, listen to real-time RFQ webhooks, and embed sourcing inquiry forms directly on <strong><?= e($activeCompany['name']) ?></strong>'s external website.
                </p>
            </div>
            <div style="display: flex; gap: 0.75rem;">
                <a href="<?= url('/integrations/inquiries') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.25);">
                    📥 Website Inquiries (<?= count($inquiries) ?>)
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Just-Generated API Key Secret Alert -->
    <?php if (Core\Session::has('new_api_key')): ?>
        <?php $newKey = Core\Session::get('new_api_key'); ?>
        <div class="card" style="border: 2px solid #22c55e; background: #f0fdf4; margin-bottom: 2rem;">
            <div style="display: flex; gap: 1rem; align-items: flex-start;">
                <div style="font-size: 1.5rem;">🔐</div>
                <div style="flex: 1;">
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: #166534;">New API Credentials Generated</h3>
                    <p style="margin: 0.5rem 0; color: #166534; font-size: 0.9rem;">
                        Copy your API Secret Key now. For security reasons, <strong>it will not be displayed again</strong>.
                    </p>
                    <div style="background: #ffffff; padding: 0.85rem; border-radius: 6px; border: 1px solid #bbf7d0; font-family: monospace; font-size: 0.9rem; margin-top: 0.5rem; display: flex; flex-direction: column; gap: 0.5rem;">
                        <div><strong>API Key (Client ID):</strong> <code><?= e($newKey['api_key']) ?></code></div>
                        <div><strong>API Secret Key:</strong> <code style="color: #dc2626; font-weight: 700;"><?= e($newKey['api_secret']) ?></code></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2-Column Integration Architecture Grid -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start; margin-bottom: 2.5rem;">
        
        <!-- Left Column: API Keys & Webhooks -->
        <div>
            <!-- API Keys Management -->
            <div class="card" style="padding: 0; overflow: hidden; margin-bottom: 2rem;">
                <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700;">🔑 Active API Keys</h3>
                    <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('new-key-modal').style.display='block'">
                        + Generate New API Key
                    </button>
                </div>

                <?php if (empty($apiKeys)): ?>
                    <div style="padding: 2.5rem 1.5rem; text-align: center; color: var(--text-muted);">
                        No API Keys generated yet. Create one to enable automated ERP or website catalog sync.
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                            <thead>
                                <tr style="background: var(--bg-surface); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.78rem; text-transform: uppercase;">
                                    <th style="padding: 0.75rem 1.25rem;">Key Name</th>
                                    <th style="padding: 0.75rem 1rem;">API Key (Token)</th>
                                    <th style="padding: 0.75rem 1rem;">Permissions</th>
                                    <th style="padding: 0.75rem 1rem;">Last Used</th>
                                    <th style="padding: 0.75rem 1.25rem; text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($apiKeys as $k): ?>
                                    <tr style="border-bottom: 1px solid var(--border-color);">
                                        <td style="padding: 0.85rem 1.25rem;">
                                            <strong><?= e($k['name']) ?></strong>
                                        </td>
                                        <td style="padding: 0.85rem 1rem;">
                                            <code style="background: var(--bg-surface); padding: 2px 6px; border-radius: 4px; font-size: 0.8rem;"><?= e($k['api_key']) ?></code>
                                        </td>
                                        <td style="padding: 0.85rem 1rem;">
                                            <?php foreach ($k['permissions_array'] as $perm): ?>
                                                <span class="badge" style="background: #e0f2fe; color: #0284c7; font-size: 0.72rem; margin-right: 2px;">
                                                    <?= e($perm) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </td>
                                        <td style="padding: 0.85rem 1rem; color: var(--text-muted); font-size: 0.8rem;">
                                            <?= !empty($k['last_used_at']) ? date('M d, H:i', strtotime($k['last_used_at'])) : 'Never' ?>
                                        </td>
                                        <td style="padding: 0.85rem 1.25rem; text-align: right;">
                                            <?php if ((int)$k['is_active'] === 1): ?>
                                                <form action="<?= url('/integrations/keys/' . $k['id'] . '/revoke') ?>" method="POST" style="margin: 0;">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-outline" style="color: #ef4444; border-color: #fca5a5; padding: 2px 8px; font-size: 0.75rem;" onclick="return confirm('Revoke this API Key permanently?')">
                                                        Revoke
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge" style="background: #fee2e2; color: #991b1b; font-size: 0.75rem;">Revoked</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Webhooks Management -->
            <div class="card" style="padding: 0; overflow: hidden;">
                <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700;">📡 Outgoing Webhooks</h3>
                    <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('new-webhook-modal').style.display='block'">
                        + Add Webhook Endpoint
                    </button>
                </div>

                <?php if (empty($webhooks)): ?>
                    <div style="padding: 2.5rem 1.5rem; text-align: center; color: var(--text-muted);">
                        No webhooks registered. Receive real-time push events whenever inquiries arrive or quotes are accepted.
                    </div>
                <?php else: ?>
                    <div>
                        <?php foreach ($webhooks as $wh): ?>
                            <div style="padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <div style="font-weight: 700; font-family: monospace; font-size: 0.95rem; color: #0284c7;">
                                        <?= e($wh['url']) ?>
                                    </div>
                                    <div style="margin-top: 4px; display: flex; gap: 0.5rem; align-items: center;">
                                        <span class="badge" style="background: #f1f5f9; color: #475569; font-size: 0.75rem;">
                                            Events: <?= e(implode(', ', $wh['events_array'])) ?>
                                        </span>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);">
                                            Deliveries: <?= (int)$wh['total_deliveries'] ?> total (<?= (int)$wh['failed_deliveries'] ?> failed)
                                        </span>
                                    </div>
                                </div>
                                <div style="display: flex; gap: 0.5rem;">
                                    <form action="<?= url('/integrations/webhooks/' . $wh['id'] . '/test') ?>" method="POST" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline">Test Ping</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Embeddable Website Widget Code -->
        <div>
            <div class="card" style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.75rem;">🌐 Embed Talep Form on Your Website</h3>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">
                    Copy and paste this HTML snippet into your external website or product pages to capture B2B inquiries directly into The Export:
                </p>

                <div style="background: #0f172a; color: #38bdf8; padding: 1rem; border-radius: 6px; font-family: monospace; font-size: 0.78rem; overflow-x: auto; line-height: 1.5;">
&lt;!-- The Export B2B Talep Inquiry Widget --&gt;
&lt;form action="http://localhost/export/api/v1/embed/inquiry" method="POST"&gt;
  &lt;input type="hidden" name="company_slug" value="<?= e($activeCompany['slug']) ?>"&gt;
  &lt;input type="text" name="buyer_name" placeholder="Your Name" required&gt;
  &lt;input type="email" name="buyer_email" placeholder="Corporate Email" required&gt;
  &lt;input type="number" name="quantity" placeholder="Order Quantity" min="1"&gt;
  &lt;textarea name="message" placeholder="Technical requirements..." required&gt;&lt;/textarea&gt;
  &lt;button type="submit"&gt;Send Inquiry to Factory&lt;/button&gt;
&lt;/form&gt;
                </div>
            </div>

            <!-- API Quick Reference -->
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.75rem;">📚 REST API Endpoints</h3>
                <div style="display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.85rem;">
                    <div>
                        <span class="badge" style="background: #22c55e; color: #fff;">POST</span>
                        <code style="margin-left: 4px;">/api/v1/producer/products/sync</code>
                        <div style="color: var(--text-muted); font-size: 0.75rem; margin-top: 2px;">Two-way catalog sync with SKU deduplication.</div>
                    </div>
                    <div>
                        <span class="badge" style="background: #3b82f6; color: #fff;">GET</span>
                        <code style="margin-left: 4px;">/api/v1/producer/products</code>
                        <div style="color: var(--text-muted); font-size: 0.75rem; margin-top: 2px;">Export active catalog in JSON.</div>
                    </div>
                    <div>
                        <span class="badge" style="background: #22c55e; color: #fff;">POST</span>
                        <code style="margin-left: 4px;">/api/v1/embed/inquiry</code>
                        <div style="color: var(--text-muted); font-size: 0.75rem; margin-top: 2px;">Public inquiry receiver for embed forms.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Integration Activity & Sync Logs -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700;">📜 Sync Activity & Error Logs (Last <?= count($logs) ?> requests)</h3>
        </div>

        <?php if (empty($logs)): ?>
            <div style="padding: 3rem 1.5rem; text-align: center; color: var(--text-muted);">
                No external API requests recorded yet.
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                    <thead>
                        <tr style="background: var(--bg-surface); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.78rem; text-transform: uppercase;">
                            <th style="padding: 0.75rem 1.25rem;">Timestamp</th>
                            <th style="padding: 0.75rem 1rem;">Method & Endpoint</th>
                            <th style="padding: 0.75rem 1rem;">Status Code</th>
                            <th style="padding: 0.75rem 1rem;">Latency</th>
                            <th style="padding: 0.75rem 1.25rem;">Details & Error Message</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $l): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 0.85rem 1.25rem; color: var(--text-muted); font-size: 0.8rem;">
                                    <?= date('d.m.Y H:i:s', strtotime($l['created_at'])) ?>
                                </td>
                                <td style="padding: 0.85rem 1rem;">
                                    <span class="badge" style="background: #e2e8f0; color: #1e293b; font-weight: 700;"><?= e($l['method']) ?></span>
                                    <code style="margin-left: 4px;"><?= e($l['endpoint']) ?></code>
                                </td>
                                <td style="padding: 0.85rem 1rem;">
                                    <?php $isOk = ($l['status_code'] >= 200 && $l['status_code'] < 300); ?>
                                    <span class="badge" style="<?= $isOk ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;' ?> font-weight: 700;">
                                        <?= (int)$l['status_code'] ?>
                                    </span>
                                </td>
                                <td style="padding: 0.85rem 1rem; color: var(--text-muted); font-size: 0.8rem;">
                                    <?= (int)$l['duration_ms'] ?> ms
                                </td>
                                <td style="padding: 0.85rem 1.25rem; font-size: 0.82rem;">
                                    <?= !empty($l['error_message']) ? '<span style="color:#ef4444; font-weight:600;">' . e($l['error_message']) . '</span>' : '<span style="color:#10b981;">✓ Synced Successfully</span>' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: New API Key -->
<div id="new-key-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999; align-items:center; justify-content:center;">
    <div class="card" style="max-width:500px; margin: 10vh auto; position:relative;">
        <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1rem;">+ Generate New API Key</h3>
        <form action="<?= url('/integrations/keys/store') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">Key Name / Client System *</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. ERP Magento 2 Connector" required>
            </div>
            <div class="form-group">
                <label class="form-label">Permissions Scope</label>
                <div style="display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.85rem;">
                    <label><input type="checkbox" name="permissions[]" value="products:read" checked> Read Product Catalog</label>
                    <label><input type="checkbox" name="permissions[]" value="products:write" checked> Write & Sync Products (SKU Update)</label>
                    <label><input type="checkbox" name="permissions[]" value="rfq:read" checked> Read RFQ Inquiries</label>
                    <label><input type="checkbox" name="permissions[]" value="webhooks:manage"> Manage Webhooks</label>
                </div>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1.5rem;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('new-key-modal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-primary">Generate Credentials</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: New Webhook -->
<div id="new-webhook-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999; align-items:center; justify-content:center;">
    <div class="card" style="max-width:550px; margin: 10vh auto; position:relative;">
        <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 1rem;">+ Register Webhook Endpoint</h3>
        <form action="<?= url('/integrations/webhooks/store') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">Destination URL *</label>
                <input type="url" name="url" class="form-control" placeholder="https://api.myfactory.com/webhooks/theexport" required>
            </div>
            <div class="form-group">
                <label class="form-label">Signing Secret (Optional)</label>
                <input type="text" name="secret" class="form-control" placeholder="Leave blank to auto-generate secure secret">
            </div>
            <div class="form-group">
                <label class="form-label">Events to Listen</label>
                <div style="display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.85rem;">
                    <label><input type="checkbox" name="events[]" value="*" checked> All Events (*)</label>
                    <label><input type="checkbox" name="events[]" value="products.synced"> Product Catalog Synced</label>
                    <label><input type="checkbox" name="events[]" value="inquiry.received"> External Website Talep Inquiry Received</label>
                    <label><input type="checkbox" name="events[]" value="rfq.created"> New Matching RFQ Posted</label>
                </div>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1.5rem;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('new-webhook-modal').style.display='none'">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Webhook</button>
            </div>
        </form>
    </div>
</div>
