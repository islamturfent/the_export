<div style="background-color: #f4f6f9; min-height: 85vh; padding: 2.5rem 0;">
    <div class="container" style="max-width: 800px;">
        
        <div style="margin-bottom: 1.5rem;">
            <a href="/automation" style="color: #64748b; text-decoration: none; font-size: 0.85rem; font-weight: 600;">
                ← Back to Automations Hub
            </a>
        </div>

        <div style="background: #ffffff; border-radius: 12px; padding: 2.5rem; border: 1px solid #e1e8ed; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
            <div style="border-bottom: 2px solid #f0f4f8; padding-bottom: 1rem; margin-bottom: 2rem;">
                <div style="display: inline-block; background: #eef3f8; color: #0c2340; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; padding: 0.2rem 0.6rem; border-radius: 4px; margin-bottom: 0.5rem;">
                    B2B Routing Engine
                </div>
                <h1 style="font-size: 1.6rem; font-weight: 800; color: #0c2340; margin: 0 0 0.5rem 0;">
                    Configure Lead Routing Rule
                </h1>
                <p style="margin: 0; color: #64748b; font-size: 0.9rem;">
                    Define automated routing criteria for incoming buyer RFQs and website inquiries across your export sales personnel.
                </p>
            </div>

            <form action="/automation/rules/store" method="POST">
                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.85rem; margin-bottom: 0.4rem;">
                        Rule Name / Identifier *
                    </label>
                    <input type="text" name="rule_name" placeholder="e.g. DACH Region High-Volume Inquiries (DE, AT, CH)" required style="width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem;">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div>
                        <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.85rem; margin-bottom: 0.4rem;">
                            Event Trigger *
                        </label>
                        <select name="event_trigger" required style="width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem;">
                            <option value="new_rfq">New Buyer RFQ in Matching Vertical</option>
                            <option value="new_inquiry">Website Talep Form Submission</option>
                            <option value="deal_created">New CRM Deal Opportunity</option>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.85rem; margin-bottom: 0.4rem;">
                            Target Country Filter (Optional)
                        </label>
                        <input type="text" name="country_code" placeholder="e.g. DE, FR, US, IT (Leave blank for all)" maxlength="10" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem;">
                        <small style="color: #64748b; font-size: 0.75rem;">ISO-2 country code</small>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                    <div>
                        <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.85rem; margin-bottom: 0.4rem;">
                            Sector / Category (Optional)
                        </label>
                        <select name="category_id" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem;">
                            <option value="">Any Sector / All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.85rem; margin-bottom: 0.4rem;">
                            Minimum Value Threshold ($)
                        </label>
                        <input type="number" step="100" name="min_value" placeholder="0.00" value="0.00" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
                    <div>
                        <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.85rem; margin-bottom: 0.4rem;">
                            Automatically Assign To Team Member
                        </label>
                        <select name="assigned_user_id" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem;">
                            <option value="">Company General Inquiries Pool</option>
                            <?php foreach ($teamMembers as $user): ?>
                                <option value="<?= $user['id'] ?>">
                                    <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?> (<?= htmlspecialchars($user['email']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-weight: 700; color: #0c2340; font-size: 0.85rem; margin-bottom: 0.4rem;">
                            Rule Priority (1 = Top)
                        </label>
                        <input type="number" name="priority" min="1" max="100" value="1" style="width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem;">
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 1rem; border-top: 1px solid #f1f5f9; padding-top: 1.5rem;">
                    <a href="/automation" class="btn" style="background: #f1f5f9; color: #475569; padding: 0.75rem 1.5rem; border-radius: 8px; text-decoration: none; font-weight: 600;">
                        Cancel
                    </a>
                    <button type="submit" class="btn" style="background: #f68b1f; color: #ffffff; border: none; padding: 0.75rem 2rem; border-radius: 8px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 10px rgba(246, 139, 31, 0.3);">
                        Save & Activate Rule
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>
