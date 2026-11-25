<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;"><?= __('user_profile') ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Manage your personal account settings, credentials, profile photo, and associated companies</p>
            </div>
            <a href="<?= url('/dashboard') ?>" class="btn btn-sm btn-outline-dark">Back to Dashboard</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <!-- Profile Navigation Tabs -->
    <div class="subnav-tabs">
        <a href="<?= url('/profile') ?>" class="subnav-tab active"><?= __('user_profile') ?></a>
        <a href="<?= url('/companies/settings') ?>" class="subnav-tab"><?= __('company_settings') ?></a>
        <a href="<?= url('/companies/members') ?>" class="subnav-tab"><?= __('team_members') ?></a>
        <a href="<?= url('/companies/verification') ?>" class="subnav-tab"><?= __('verify_company') ?></a>
        <a href="<?= url('/companies/create') ?>" class="subnav-tab"><?= __('create_company') ?></a>
    </div>

    <!-- Flash Messages -->
    <?php if ($msg = \Core\Session::flash('error')): ?>
        <div class="alert alert-danger" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #fee2e2; border: 1px solid #f87171; color: #991b1b;">
            <?= e($msg) ?>
        </div>
    <?php endif; ?>
    <?php if ($msg = \Core\Session::flash('success')): ?>
        <div class="alert alert-success" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 8px; background: #dcfce7; border: 1px solid #4ade80; color: #166534;">
            <?= e($msg) ?>
        </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
        
        <!-- Left Column: Profile Details, Avatar & Password -->
        <div>
            <!-- Profile Info & Avatar Form -->
            <div class="card" style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem;">Personal Information</h3>
                
                <form action="<?= url('/profile/update') ?>" method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <!-- Profile Photo / Avatar Section -->
                    <div style="display: flex; align-items: center; gap: 1.25rem; padding: 1rem; background: var(--bg-surface-muted); border-radius: var(--radius-md); margin-bottom: 1.5rem; border: 1px solid var(--border-color);">
                        <div style="position: relative; width: 72px; height: 72px; border-radius: 50%; overflow: hidden; background: #0c2340; border: 2px solid var(--brand-primary); flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                            <?php if (!empty($user['avatar_url'])): ?>
                                <img id="avatarPreview" src="<?= e($user['avatar_url']) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <span id="avatarInitial" style="font-size: 1.75rem; font-weight: 800; color: #f68b1f;">
                                    <?= strtoupper(substr($user['first_name'] ?? 'U', 0, 1)) ?>
                                </span>
                                <img id="avatarPreview" src="" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                            <?php endif; ?>
                        </div>

                        <div style="flex: 1;">
                            <label class="form-label" style="font-size: 0.9rem; font-weight: 700; margin-bottom: 0.25rem;">Profile Photo</label>
                            <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.5rem;">Upload a personal profile image (JPG, PNG, WEBP max 5MB)</p>
                            <input type="file" name="avatar" id="avatarInput" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control" style="font-size: 0.82rem;" onchange="previewAvatar(this)">
                        </div>

                        <?php if (!empty($user['avatar_url'])): ?>
                            <div>
                                <button type="button" onclick="document.getElementById('deleteAvatarForm').submit();" class="btn btn-sm btn-outline-dark" style="color: var(--danger); font-size: 0.78rem;">
                                    Remove
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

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
                                <span class="badge badge-verified" style="white-space: nowrap;">Verified</span>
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

                <!-- Hidden Delete Avatar Form -->
                <?php if (!empty($user['avatar_url'])): ?>
                    <form id="deleteAvatarForm" action="<?= url('/profile/delete-avatar') ?>" method="POST" style="display: none;">
                        <?= csrf_field() ?>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Password Change Form -->
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem;">Change Password</h3>
                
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
                    <h3 style="font-size: 1.15rem; font-weight: 700;">My Companies</h3>
                    <a href="<?= url('/companies/create') ?>" class="btn btn-sm btn-primary">Add New</a>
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

<script>
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('avatarPreview');
            const initial = document.getElementById('avatarInitial');
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            if (initial) {
                initial.style.display = 'none';
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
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
