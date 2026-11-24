<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container">
        
        <!-- Header Banner -->
        <div style="background: linear-gradient(135deg, #0c2340 0%, #173860 100%); border-radius: 12px; padding: 2rem 2.5rem; margin-bottom: 2rem; color: #ffffff; box-shadow: 0 4px 15px rgba(12, 35, 64, 0.15); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(246, 139, 31, 0.2); color: #f68b1f; border: 1px solid rgba(246, 139, 31, 0.4); padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; margin-bottom: 0.75rem;">
                    B2B Trade Automations & Workflows
                </div>
                <h1 style="font-size: 1.85rem; font-weight: 800; margin: 0 0 0.5rem 0; letter-spacing: -0.01em;">
                    Autonomous Lead Routing & Match Radar
                </h1>
                <p style="margin: 0; opacity: 0.85; font-size: 0.95rem; max-width: 650px;">
                    Automate buyer RFQ routing across your sales team, track pipeline follow-ups without manual overhead, and discover high-compatibility export inquiries based on factory specs.
                </p>
            </div>
            
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <form action="/automation/scan-matches" method="POST" style="margin: 0;">
                    <button type="submit" class="btn" style="background-color: rgba(255, 255, 255, 0.15); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.3); font-weight: 600; padding: 0.6rem 1.2rem; border-radius: 8px;">
                        🔄 Scan Match Radar
                    </button>
                </form>
                <form action="/automation/run-cycle" method="POST" style="margin: 0;">
                    <button type="submit" class="btn" style="background-color: #f68b1f; color: #ffffff; border: none; font-weight: 700; padding: 0.6rem 1.25rem; border-radius: 8px; box-shadow: 0 4px 10px rgba(246, 139, 31, 0.3);">
                        ⚡ Run Automation Cycle
                    </button>
                </form>
            </div>
        </div>

        <?php if (!empty($_SESSION['flash'])): ?>
            <?php foreach ($_SESSION['flash'] as $key => $msg): ?>
                <div style="padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: 600; font-size: 0.9rem; <?= $key === 'success' ? 'background: #eafaf1; color: #27ae60; border: 1px solid #c7f0db;' : 'background: #fdf2f2; color: #e74c3c; border: 1px solid #fadbd8;' ?>">
                    <?= htmlspecialchars($msg) ?>
                </div>
            <?php endforeach; unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <!-- SECTION 1: SMART MATCH RADAR -->
        <div style="background: #ffffff; border-radius: 12px; padding: 1.75rem; margin-bottom: 2rem; border: 1px solid #e1e8ed; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.85rem;">
                <div>
                    <h2 style="font-size: 1.25rem; font-weight: 800; color: #0c2340; margin: 0;">
                        🎯 Lead Compatibility Match Radar
                    </h2>
                    <p style="margin: 0.25rem 0 0; font-size: 0.85rem; color: #5a6e85;">
                        Active buyer RFQs matched against your factory production specs, volume tiers, and export destinations.
                    </p>
                </div>
                <span style="font-size: 0.85rem; font-weight: 700; color: #0c2340; background: #eef3f8; padding: 0.35rem 0.85rem; border-radius: 20px;">
                    <?= count($matches) ?> High-Affinity Leads
                </span>
            </div>

            <?php if (empty($matches)): ?>
                <div style="text-align: center; padding: 3rem 1rem; color: #7f8c8d;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📡</div>
                    <p style="font-size: 1rem; font-weight: 600; margin: 0;">No active matched leads currently detected.</p>
                    <p style="font-size: 0.85rem; margin: 0.25rem 0 1rem;">Click "Scan Match Radar" above to re-index all open requests.</p>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 1.25rem;">
                    <?php foreach ($matches as $match): ?>
                        <?php 
                            $score = (int)$match['match_score'];
                            $scoreColor = $score >= 80 ? '#27ae60' : ($score >= 60 ? '#f68b1f' : '#2980b9');
                            $scoreBg = $score >= 80 ? '#eafaf1' : ($score >= 60 ? '#fef5ec' : '#ebf5fb');
                            $reasons = !empty($match['match_reasons']) ? json_decode($match['match_reasons'], true) : [];
                        ?>
                        <div style="border: 1px solid #e1e8ed; border-radius: 10px; padding: 1.25rem; background: #ffffff; display: flex; flex-direction: column; justify-content: space-between; transition: transform 0.15s ease, box-shadow 0.15s ease;" onmouseover="this.style.boxShadow='0 6px 16px rgba(0,0,0,0.08)'; this.style.borderColor='#cbd6e2';" onmouseout="this.style.boxShadow='none'; this.style.borderColor='#e1e8ed';">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.75rem;">
                                    <div style="background: <?= $scoreBg ?>; color: <?= $scoreColor ?>; border: 1px solid <?= $scoreColor ?>; padding: 0.25rem 0.65rem; border-radius: 6px; font-weight: 800; font-size: 0.85rem;">
                                        ★ <?= $score ?>% Match Score
                                    </div>
                                    <span style="font-size: 0.75rem; color: #8898aa; font-weight: 600;">
                                        <?= date('d M Y', strtotime($match['rfq_date'])) ?>
                                    </span>
                                </div>

                                <h3 style="font-size: 1.05rem; font-weight: 700; color: #0c2340; margin: 0 0 0.5rem 0; line-height: 1.3;">
                                    <a href="/rfq/<?= htmlspecialchars($match['rfq_slug']) ?>" style="color: #0c2340; text-decoration: none;">
                                        <?= htmlspecialchars($match['rfq_title']) ?>
                                    </a>
                                </h3>

                                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.75rem; font-size: 0.8rem; color: #5a6e85;">
                                    <span>🏢 <?= htmlspecialchars($match['buyer_company_name']) ?> (<?= htmlspecialchars($match['buyer_country']) ?>)</span>
                                    <span>•</span>
                                    <span>📦 <?= number_format((float)$match['quantity']) ?> <?= htmlspecialchars($match['quantity_unit']) ?></span>
                                    <span>•</span>
                                    <span>📍 <?= htmlspecialchars($match['incoterm']) ?></span>
                                </div>

                                <?php if (!empty($reasons)): ?>
                                    <div style="background: #f8fafc; border-radius: 6px; padding: 0.6rem 0.75rem; margin-bottom: 1rem;">
                                        <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 0.35rem;">
                                            Match Factors:
                                        </div>
                                        <ul style="margin: 0; padding-left: 1.1rem; font-size: 0.78rem; color: #334155; line-height: 1.4;">
                                            <?php foreach (array_slice($reasons, 0, 3) as $r): ?>
                                                <li><?= htmlspecialchars($r) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 0.75rem; margin-top: 0.5rem;">
                                <div>
                                    <span style="font-size: 0.75rem; color: #64748b; display: block;">Target Price</span>
                                    <strong style="font-size: 0.95rem; color: #0c2340;">
                                        <?= !empty($match['target_unit_price']) ? htmlspecialchars($match['currency']) . ' ' . number_format((float)$match['target_unit_price'], 2) : 'Open Bid' ?>
                                    </strong>
                                </div>
                                <a href="/rfq/<?= htmlspecialchars($match['rfq_slug']) ?>" class="btn" style="background: #0c2340; color: #ffffff; font-size: 0.85rem; font-weight: 700; padding: 0.45rem 1rem; border-radius: 6px; text-decoration: none;">
                                    Submit Quotation →
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
            
            <!-- SECTION 2: LEAD ROUTING RULES -->
            <div style="background: #ffffff; border-radius: 12px; padding: 1.75rem; border: 1px solid #e1e8ed; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                    <div>
                        <h2 style="font-size: 1.15rem; font-weight: 800; color: #0c2340; margin: 0;">
                            ⚡ Automated Lead Routing Rules
                        </h2>
                        <span style="font-size: 0.8rem; color: #64748b;">Auto-assign incoming buyer RFQs & inquiries by territory</span>
                    </div>
                    <a href="/automation/rules/create" class="btn" style="background: #f68b1f; color: #ffffff; font-size: 0.8rem; font-weight: 700; padding: 0.4rem 0.85rem; border-radius: 6px; text-decoration: none;">
                        + New Rule
                    </a>
                </div>

                <?php if (empty($routingRules)): ?>
                    <p style="color: #64748b; font-size: 0.9rem; text-align: center; padding: 2rem 0;">
                        No routing rules active. Add a rule to automatically route leads by country or order value.
                    </p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <?php foreach ($routingRules as $rule): ?>
                            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; display: flex; justify-content: space-between; align-items: center; background: <?= $rule['status'] === 'active' ? '#ffffff' : '#f8fafc' ?>;">
                                <div>
                                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                                        <strong style="color: #0c2340; font-size: 0.95rem;">
                                            <?= htmlspecialchars($rule['rule_name']) ?>
                                        </strong>
                                        <span style="font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 4px; <?= $rule['status'] === 'active' ? 'background: #eafaf1; color: #27ae60;' : 'background: #f1f5f9; color: #94a3b8;' ?>">
                                            <?= strtoupper($rule['status']) ?>
                                        </span>
                                    </div>
                                    <div style="font-size: 0.8rem; color: #64748b;">
                                        <span>Trigger: <code><?= htmlspecialchars($rule['event_trigger']) ?></code></span> •
                                        <span>Target: <strong><?= $rule['country_code'] ? htmlspecialchars($rule['country_code']) : 'All Countries' ?></strong></span> •
                                        <span>Rep: <?= $rule['first_name'] ? htmlspecialchars($rule['first_name'] . ' ' . $rule['last_name']) : 'Team Pool' ?></span>
                                    </div>
                                </div>
                                <div style="display: flex; gap: 0.5rem;">
                                    <form action="/automation/rules/<?= $rule['id'] ?>/toggle" method="POST" style="margin: 0;">
                                        <button type="submit" class="btn" style="background: none; border: 1px solid #cbd5e1; padding: 0.3rem 0.6rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600; cursor: pointer;">
                                            <?= $rule['status'] === 'active' ? 'Pause' : 'Activate' ?>
                                        </button>
                                    </form>
                                    <form action="/automation/rules/<?= $rule['id'] ?>/delete" method="POST" style="margin: 0;" onsubmit="return confirm('Delete this routing rule?');">
                                        <button type="submit" class="btn" style="background: none; border: 1px solid #fee2e2; color: #ef4444; padding: 0.3rem 0.6rem; border-radius: 4px; font-size: 0.75rem; font-weight: 600; cursor: pointer;">
                                            ✕
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SECTION 3: PIPELINE FOLLOW-UP TRIGGERS -->
            <div style="background: #ffffff; border-radius: 12px; padding: 1.75rem; border: 1px solid #e1e8ed; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                    <div>
                        <h2 style="font-size: 1.15rem; font-weight: 800; color: #0c2340; margin: 0;">
                            ⏱️ Pipeline Follow-up Triggers
                        </h2>
                        <span style="font-size: 0.8rem; color: #64748b;">Automate quote reminders & idle deal actions</span>
                    </div>
                </div>

                <!-- Quick Add Trigger Form -->
                <form action="/automation/triggers/store" method="POST" style="background: #f8fafc; border-radius: 8px; padding: 1rem; margin-bottom: 1.25rem; border: 1px solid #e2e8f0;">
                    <div style="font-size: 0.8rem; font-weight: 700; color: #0c2340; margin-bottom: 0.5rem;">+ Add New Automation Trigger</div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <input type="text" name="title" placeholder="Trigger Title (e.g. 3-Day Quote Follow-up)" required style="padding: 0.45rem 0.65rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem; grid-column: span 2;">
                        <select name="trigger_event" required style="padding: 0.45rem 0.65rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem;">
                            <?php foreach ($triggerOptions as $tKey => $tLabel): ?>
                                <option value="<?= htmlspecialchars($tKey) ?>"><?= htmlspecialchars($tLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="action_type" required style="padding: 0.45rem 0.65rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem;">
                            <?php foreach ($actionOptions as $aKey => $aLabel): ?>
                                <option value="<?= htmlspecialchars($aKey) ?>"><?= htmlspecialchars($aLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn" style="background: #0c2340; color: #ffffff; font-size: 0.8rem; font-weight: 700; padding: 0.45rem 1rem; border-radius: 6px; border: none; cursor: pointer; width: 100%;">
                        Register Trigger
                    </button>
                </form>

                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <?php if (empty($pipelineTriggers)): ?>
                        <p style="color: #64748b; font-size: 0.85rem; text-align: center; margin: 1rem 0;">No pipeline triggers registered yet.</p>
                    <?php else: ?>
                        <?php foreach ($pipelineTriggers as $trig): ?>
                            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem; display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <div style="font-weight: 700; font-size: 0.9rem; color: #0c2340;">
                                        <?= htmlspecialchars($trig['title']) ?>
                                    </div>
                                    <div style="font-size: 0.78rem; color: #64748b;">
                                        <span>Trigger: <?= $triggerOptions[$trig['trigger_event']] ?? $trig['trigger_event'] ?></span><br>
                                        <span>Action: <?= $actionOptions[$trig['action_type']] ?? $trig['action_type'] ?></span> •
                                        <span>Executed: <strong><?= (int)$trig['execution_count'] ?> times</strong></span>
                                    </div>
                                </div>
                                <div style="display: flex; gap: 0.4rem;">
                                    <form action="/automation/triggers/<?= $trig['id'] ?>/toggle" method="POST" style="margin: 0;">
                                        <button type="submit" class="btn" style="background: none; border: 1px solid #cbd5e1; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.7rem; font-weight: 600; cursor: pointer;">
                                            <?= $trig['status'] === 'active' ? 'Pause' : 'Activate' ?>
                                        </button>
                                    </form>
                                    <form action="/automation/triggers/<?= $trig['id'] ?>/delete" method="POST" style="margin: 0;" onsubmit="return confirm('Delete this trigger?');">
                                        <button type="submit" class="btn" style="background: none; border: 1px solid #fee2e2; color: #ef4444; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.7rem; font-weight: 600; cursor: pointer;">
                                            ✕
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <!-- SECTION 4: AUTOMATION EXECUTION AUDIT LOGS -->
        <div style="background: #ffffff; border-radius: 12px; padding: 1.75rem; border: 1px solid #e1e8ed; box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
            <h2 style="font-size: 1.15rem; font-weight: 800; color: #0c2340; margin: 0 0 1rem 0; border-bottom: 2px solid #f0f4f8; padding-bottom: 0.75rem;">
                📋 Automation Execution History & Audit Logs
            </h2>

            <?php if (empty($logs)): ?>
                <p style="color: #64748b; font-size: 0.85rem; text-align: center; padding: 2rem 0;">No automated workflow events logged yet.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr style="background: #f8fafc; color: #475569; text-align: left; font-weight: 700; border-bottom: 1px solid #e2e8f0;">
                                <th style="padding: 0.75rem 1rem;">Timestamp</th>
                                <th style="padding: 0.75rem 1rem;">Automation Type</th>
                                <th style="padding: 0.75rem 1rem;">Action Executed</th>
                                <th style="padding: 0.75rem 1rem;">Status</th>
                                <th style="padding: 0.75rem 1rem;">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 0.75rem 1rem; color: #64748b; white-space: nowrap;">
                                        <?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem;">
                                        <code style="background: #f1f5f9; padding: 0.2rem 0.4rem; border-radius: 4px; font-size: 0.75rem; color: #0c2340;">
                                            <?= htmlspecialchars($log['automation_type']) ?>
                                        </code>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; font-weight: 600; color: #1e293b;">
                                        <?= htmlspecialchars($log['action_executed']) ?>
                                    </td>
                                    <td style="padding: 0.75rem 1rem;">
                                        <span style="font-size: 0.75rem; font-weight: 700; padding: 0.2rem 0.5rem; border-radius: 4px; <?= $log['status'] === 'success' ? 'background: #eafaf1; color: #27ae60;' : ($log['status'] === 'skipped' ? 'background: #fef5ec; color: #f68b1f;' : 'background: #fdf2f2; color: #e74c3c;') ?>">
                                            <?= strtoupper($log['status']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 0.75rem 1rem; color: #64748b; font-size: 0.8rem; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?= htmlspecialchars($log['details'] ?? '—') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>
