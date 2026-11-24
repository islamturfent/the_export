<div class="hero" style="padding: 2.5rem 0; background: linear-gradient(180deg, var(--brand-dark) 0%, #1e293b 100%);">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div class="hero-pill" style="margin-bottom: 0.75rem;">
                    <span>📜 Commercial Representation & Agency Hub</span>
                </div>
                <h1 style="font-size: 2.25rem; font-weight: 800; color: #fff; margin-bottom: 0.5rem;">Representation Agreements & Contracts</h1>
                <p style="color: #cbd5e1; max-width: 700px; font-size: 1rem;">
                    Active commercial agency, distributor territories, and exclusive representation accords for <strong><?= e($activeCompany['name']) ?></strong>.
                </p>
            </div>
            <div style="display: flex; gap: 0.75rem;">
                <a href="<?= url('/network/agreements/create') ?>" class="btn btn-primary">
                    + Draft New Agreement
                </a>
                <a href="<?= url('/network/commissions') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.25);">
                    💰 Commission Ledger
                </a>
                <a href="<?= url('/network/partners') ?>" class="btn btn-outline" style="background: rgba(255,255,255,0.1); color: #fff; border-color: rgba(255,255,255,0.25);">
                    🔍 Find Partners
                </a>
            </div>
        </div>

        <!-- Representation Metrics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-top: 2rem;">
            <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 1rem 1.25rem;">
                <div style="font-size: 0.85rem; color: #94a3b8;">Active Agreements</div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #38bdf8; margin-top: 0.25rem;">
                    <?= count($agreements) ?> Agreements
                </div>
            </div>
            <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 1rem 1.25rem;">
                <div style="font-size: 0.85rem; color: #94a3b8;">Total Commission Generated</div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #4ade80; margin-top: 0.25rem;">
                    $<?= number_format($metrics['total_earned'] ?? 0, 2) ?>
                </div>
            </div>
            <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 8px; padding: 1rem 1.25rem;">
                <div style="font-size: 0.85rem; color: #94a3b8;">Represented Deal Volume</div>
                <div style="font-size: 1.75rem; font-weight: 800; color: #facc15; margin-top: 0.25rem;">
                    $<?= number_format($metrics['total_deal_volume'] ?? 0, 2) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; background: var(--bg-surface); border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700;">Representation Portfolio (<?= count($agreements) ?>)</h3>
        </div>

        <?php if (empty($agreements)): ?>
            <div style="padding: 3.5rem 1.5rem; text-align: center; color: var(--text-muted);">
                <h4>No representation agreements active yet</h4>
                <p>Appoint exclusive distributors or connect with international commercial agents to grow your export sales.</p>
                <div style="margin-top: 1.5rem; display: flex; gap: 1rem; justify-content: center;">
                    <a href="<?= url('/network/partners') ?>" class="btn btn-outline">Search Commercial Agents</a>
                    <a href="<?= url('/network/agreements/create') ?>" class="btn btn-primary">+ Draft Agreement</a>
                </div>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                    <thead>
                        <tr style="background: var(--bg-surface); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.8rem; text-transform: uppercase;">
                            <th style="padding: 0.85rem 1.25rem;">Agreement # & Type</th>
                            <th style="padding: 0.85rem 1rem;">Producer / Manufacturer</th>
                            <th style="padding: 0.85rem 1rem;">Representative / Agent</th>
                            <th style="padding: 0.85rem 1rem;">Authorized Territory</th>
                            <th style="padding: 0.85rem 1rem;">Commission Rate</th>
                            <th style="padding: 0.85rem 1rem;">Term & Validity</th>
                            <th style="padding: 0.85rem 1rem;">Status</th>
                            <th style="padding: 0.85rem 1.25rem; text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($agreements as $ag): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 1rem 1.25rem;">
                                    <strong>#AGR-<?= str_pad((string)$ag['id'], 4, '0', STR_PAD_LEFT) ?></strong>
                                    <div style="margin-top: 4px;">
                                        <span class="badge" style="<?= $ag['agreement_type'] === 'exclusive' ? 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;' : 'background: #f1f5f9; color: #475569;' ?> font-size: 0.75rem; text-transform: uppercase;">
                                            <?= str_replace('_', ' ', $ag['agreement_type']) ?>
                                        </span>
                                    </div>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <a href="<?= url('/showroom/' . $ag['producer_slug']) ?>" target="_blank" style="font-weight: 700; color: var(--text-heading); text-decoration: none;">
                                        🏭 <?= e($ag['producer_name']) ?>
                                    </a>
                                    <div style="font-size: 0.78rem; color: var(--text-muted);">
                                        <?= e($ag['producer_country']) ?> &bull; <?= e($ag['authorized_sectors'] ?? 'All Sectors') ?>
                                    </div>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <a href="<?= url('/showroom/' . $ag['representative_slug']) ?>" target="_blank" style="font-weight: 700; color: #0284c7; text-decoration: none;">
                                        🤝 <?= e($ag['representative_name']) ?>
                                    </a>
                                    <div style="font-size: 0.78rem; color: var(--text-muted);">
                                        <?= e($ag['representative_country']) ?> &bull; Agent
                                    </div>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                        <?php foreach ($ag['authorized_countries_array'] as $cCode): ?>
                                            <span class="badge" style="background: #e2e8f0; color: #334155; font-size: 0.75rem; font-weight: 700;">
                                                <?= e($cCode) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <strong style="color: #10b981; font-size: 1rem;">
                                        <?= (float)$ag['commission_rate'] ?>%
                                    </strong>
                                    <div style="font-size: 0.78rem; color: var(--text-muted);">
                                        <?= ucfirst(e($ag['commission_type'])) ?> rate
                                    </div>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <div style="font-size: 0.85rem;">
                                        <?= date('d.m.Y', strtotime($ag['start_date'])) ?> &rarr; <?= date('d.m.Y', strtotime($ag['end_date'])) ?>
                                    </div>
                                    <?php if (!empty($ag['contract_document_url'])): ?>
                                        <a href="<?= e($ag['contract_document_url']) ?>" target="_blank" style="font-size: 0.75rem; color: #0284c7; text-decoration: underline;">
                                            📄 Contract PDF
                                        </a>
                                    <?php endif; ?>
                                </td>

                                <td style="padding: 1rem 1rem;">
                                    <?php 
                                        $statusColors = [
                                            'active' => 'background: #dcfce7; color: #166534;',
                                            'pending' => 'background: #fef3c7; color: #92400e;',
                                            'terminated' => 'background: #fee2e2; color: #991b1b;',
                                            'expired' => 'background: #f1f5f9; color: #64748b;'
                                        ];
                                    ?>
                                    <span class="badge" style="<?= $statusColors[$ag['status']] ?? '' ?> font-size: 0.8rem; text-transform: uppercase;">
                                        <?= e($ag['status']) ?>
                                    </span>
                                </td>

                                <td style="padding: 1rem 1.25rem; text-align: right;">
                                    <div style="display: flex; gap: 6px; justify-content: flex-end;">
                                        <?php if ($ag['status'] === 'active'): ?>
                                            <form action="<?= url('/network/agreements/' . $ag['id'] . '/respond') ?>" method="POST" style="margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="terminated">
                                                <button type="submit" class="btn btn-sm btn-outline" style="color: #ef4444; border-color: #fca5a5;" onclick="return confirm('Terminate this representation agreement?')">
                                                    Terminate
                                                </button>
                                            </form>
                                        <?php elseif ($ag['status'] === 'pending'): ?>
                                            <form action="<?= url('/network/agreements/' . $ag['id'] . '/respond') ?>" method="POST" style="margin: 0;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="active">
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    Activate
                                                </button>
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
