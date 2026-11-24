<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;">📦 Batch CSV Catalog Import</h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Upload, validate and bulk-synchronize wholesale product catalogs with automated SKU deduplication</p>
            </div>
            <div style="display: flex; gap: 0.5rem;">
                <a href="<?= url('/catalog/batch-import/template') ?>" class="btn btn-sm btn-outline-dark">
                    📥 Download CSV Template
                </a>
                <a href="<?= url('/catalog') ?>" class="btn btn-sm btn-outline-dark">
                    ← Back to Catalog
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
        
        <!-- Import Form -->
        <div>
            <div class="card" style="padding: 2rem; margin-bottom: 2rem;">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem;">1. Upload CSV File or Paste Data</h3>
                <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1.5rem;">
                    You can upload a <code>.csv</code> spreadsheet or paste raw CSV lines below. Use our sample template to guarantee correct header column alignment.
                </p>

                <form action="<?= url('/catalog/batch-import/preview') ?>" method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.5rem;">
                            📁 Choose CSV File
                        </label>
                        <input type="file" name="csv_file" accept=".csv,text/csv,text/plain" class="form-control" style="padding: 0.5rem; background: var(--bg-surface); border: 2px dashed var(--border-color); border-radius: 8px; width: 100%;">
                        <small style="color: var(--text-muted); font-size: 0.75rem; display: block; margin-top: 0.35rem;">
                            Supports UTF-8 encoded CSV files. Maximum file size: 10MB.
                        </small>
                    </div>

                    <div style="text-align: center; margin: 1rem 0; position: relative;">
                        <hr style="border: none; border-top: 1px solid var(--border-color);">
                        <span style="position: absolute; top: -10px; left: 50%; transform: translateX(-50%); background: var(--bg-surface); padding: 0 12px; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">OR PASTE CSV TEXT</span>
                    </div>

                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 0.5rem;">
                            📋 Raw CSV Data (Comma-separated)
                        </label>
                        <textarea name="csv_text" rows="7" class="form-control" style="font-family: monospace; font-size: 0.8rem; width: 100%; border-radius: 8px; padding: 0.75rem;" placeholder="sku,title,category_id,description,base_price,currency,moq,moq_unit,lead_time_days,hs_code,image_url,status
SKU-901,High Tenacity Nylon Yarn,1,Industrial grade filament yarn,6.20,USD,500,kg,15,5402.10,,published"></textarea>
                    </div>

                    <div style="display: flex; gap: 1rem; align-items: center;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.5rem; font-weight: 600;">
                            🔍 Validate & Preview Import
                        </button>
                        <a href="<?= url('/catalog/batch-import/template') ?>" class="btn btn-outline-dark btn-sm">
                            📥 Download Template (.CSV)
                        </a>
                    </div>
                </form>
            </div>

            <!-- Import History & Audit Trail -->
            <div class="card" style="padding: 1.5rem;">
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">📜 Batch Import History</h3>
                <?php if (empty($logs)): ?>
                    <p style="color: var(--text-muted); font-size: 0.85rem;">No batch import logs recorded yet for your organization.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table" style="font-size: 0.85rem; margin-bottom: 0;">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Filename</th>
                                    <th>Total Rows</th>
                                    <th>Imported / Updated</th>
                                    <th>Failed</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td style="color: var(--text-muted);"><?= date('Y-m-d H:i', strtotime($log['created_at'])) ?></td>
                                        <td><strong><?= e($log['filename']) ?></strong></td>
                                        <td><?= (int)$log['total_rows'] ?></td>
                                        <td>
                                            <span style="color: var(--brand-primary); font-weight: 600;">+<?= (int)$log['imported_count'] ?> new</span> / 
                                            <span style="color: #2563eb; font-weight: 600;">↻ <?= (int)$log['updated_count'] ?> updated</span>
                                        </td>
                                        <td>
                                            <?php if ((int)$log['failed_count'] > 0): ?>
                                                <span class="badge" style="background: #fee2e2; color: #b91c1c; font-weight: 700;">
                                                    <?= (int)$log['failed_count'] ?> errors
                                                </span>
                                            <?php else: ?>
                                                <span style="color: var(--text-muted);">0</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ((int)$log['failed_count'] === 0): ?>
                                                <span class="badge badge-verified" style="font-size: 0.7rem;">Completed</span>
                                            <?php else: ?>
                                                <span class="badge badge-supplier" style="font-size: 0.7rem;">Partial</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar / Guidelines -->
        <div>
            <div class="card" style="padding: 1.5rem; background: var(--bg-surface); border: 1px solid var(--border-color); margin-bottom: 1.5rem;">
                <h4 style="font-size: 0.95rem; font-weight: 700; margin-bottom: 0.75rem;">💡 FourSource Import Guidelines</h4>
                <ul style="font-size: 0.8rem; color: var(--text-secondary); padding-left: 1.2rem; line-height: 1.6;">
                    <li><strong>SKU Deduplication Engine:</strong> If an incoming row contains an existing SKU belonging to your company, the existing product will be <em>automatically updated</em> without creating duplicates.</li>
                    <li><strong>Required Columns:</strong> <code>title</code> is mandatory. <code>base_price</code> defaults to 0.00 if left empty.</li>
                    <li><strong>Categories:</strong> Provide category ID or use default category #1.</li>
                    <li><strong>Currencies:</strong> Use standard ISO 3-letter codes: <code>USD</code>, <code>EUR</code>, <code>GBP</code>, <code>TRY</code>.</li>
                    <li><strong>Status:</strong> Can be set to <code>published</code>, <code>draft</code>, or <code>archived</code>.</li>
                </ul>
            </div>

            <div class="card" style="padding: 1.5rem;">
                <h4 style="font-size: 0.95rem; font-weight: 700; margin-bottom: 0.75rem;">📁 Reference Categories</h4>
                <div style="max-height: 250px; overflow-y: auto; font-size: 0.75rem;">
                    <?php foreach ($categories as $cat): ?>
                        <div style="padding: 0.25rem 0; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between;">
                            <span><?= e($cat['name']) ?></span>
                            <code style="color: var(--brand-primary);">ID: <?= $cat['id'] ?></code>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    </div>
</div>
