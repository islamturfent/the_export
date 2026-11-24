<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;"><?= __('user_profile') ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Manage your personal account settings, credentials, and associated companies</p>
            </div>
            <a href="<?= url('/dashboard') ?>" class="btn btn-sm btn-outline-dark">&larr; Back to Dashboard</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Profile & Workspace Navigation Tabs -->
    <div class="subnav-tabs">
        <a href="<?= url('/profile') ?>" class="subnav-tab active">👤 <?= __('user_profile') ?></a>
        <a href="<?= url('/companies/settings') ?>" class="subnav-tab">⚙️ Company Settings</a>
        <a href="<?= url('/companies/members') ?>" class="subnav-tab">👥 <?= __('team_members') ?></a>
        <a href="<?= url('/companies/verification') ?>" class="subnav-tab">🛡️ Company Verification</a>
        <a href="<?= url('/companies/create') ?>" class="subnav-tab">➕ Create New Company</a>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
        
        <!-- Left Column: Profile Details & Password -->
        <div>
            <!-- Profile Info Form -->
            <div class="card" style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem;">👤 Personal Information</h3>
                
                <form action="<?= url('/profile/update') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label" for="prof-first"><?= __('first_name') ?></label>
                            <input type="text" id="prof-first" name="first_name" class="form-control" value="<?= e($user['first_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="prof-last"><?= __('last_name') ?></label>
                            <input type="text" id="prof-last" name="last_name" class="form-control" value="<?= e($user['last_name'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prof-email"><?= __('email') ?></label>
                        <div style="display: flex; gap: 0.75rem; align-items: center;">
                            <input type="email" id="prof-email" class="form-control" value="<?= e($user['email'] ?? '') ?>" disabled style="background: var(--bg-surface-muted);">
                            <?php if (!empty($user['email_verified_at'])): ?>
                                <span class="badge badge-verified" style="white-space: nowrap;">✓ Verified</span>
                            <?php else: ?>
                                <a href="<?= url('/profile/verify-email') ?>" class="btn btn-sm btn-primary" style="white-space: nowrap;">Verify Now</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="prof-phone">Contact Phone</label>
                        <input type="text" id="prof-phone" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" placeholder="+90 5XX XXX XXXX">
                    </div>

                    <button type="submit" class="btn btn-primary">Save Profile Changes</button>
                </form>
            </div>

            <!-- Password Change Form -->
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem;">🔒 Change Password</h3>
                
                <form action="<?= url('/profile/change-password') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label class="form-label" for="cur-pass">Current Password</label>
                        <input type="password" id="cur-pass" name="current_password" class="form-control" required placeholder="••••••••">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label class="form-label" for="new-pass">New Password</label>
                            <input type="password" id="new-pass" name="new_password" class="form-control" required placeholder="Min 8 characters">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="conf-pass">Confirm New Password</label>
                            <input type="password" id="conf-pass" name="confirm_password" class="form-control" required placeholder="Repeat new password">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-outline-dark">Update Password</button>
                </form>
            </div>
        </div>

        <!-- Right Column: Associated Companies -->
        <div>
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.15rem; font-weight: 700;">🏢 My Workspaces</h3>
                    <a href="<?= url('/companies/create') ?>" class="btn btn-sm btn-primary">+ New</a>
                </div>
                
                <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1.25rem;">
                    Your account is registered across these enterprise organizations:
                </p>

                <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                    <?php foreach ($companies as $c): ?>
                        <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 0.85rem; background: var(--bg-surface-muted);">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.35rem;">
                                <strong><?= e($c['name']) ?></strong>
                                <span class="badge badge-buyer"><?= strtoupper(e($c['role'])) ?></span>
                            </div>
                            <div style="font-size: 0.8rem; color: var(--text-secondary);">
                                <?= ucfirst(e($c['company_type'])) ?> &bull; <?= e($c['country_code'] ?? 'TR') ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
