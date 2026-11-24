<div class="dashboard-header">
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 style="font-size: 1.5rem; font-weight: 800;"><?= __('team_members') ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Assign granular roles, manage user permissions, and invite commercial colleagues</p>
            </div>
            <a href="<?= url('/dashboard') ?>" class="btn btn-sm btn-outline-dark">&larr; Dashboard</a>
        </div>
    </div>
</div>

<div class="container" style="padding: 2.5rem 1.5rem;">
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
        
        <!-- Left: Members List & Pending Invites -->
        <div>
            <!-- Active Members -->
            <div class="card" style="margin-bottom: 2rem;">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem;">Active Organization Members (<?= count($members) ?>)</h3>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($members as $m): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($m['first_name'] . ' ' . $m['last_name']) ?></strong>
                                    </td>
                                    <td><?= e($m['email']) ?></td>
                                    <td>
                                        <?php if ($isOwner && $m['role'] !== 'owner'): ?>
                                            <form action="<?= url('/companies/members/update-role') ?>" method="POST" style="display:inline-flex; align-items:center; gap: 0.35rem;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                                <select name="role" class="tenant-select" onchange="this.form.submit()" style="padding: 2px 6px; font-size: 0.8rem;">
                                                    <option value="admin" <?= $m['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                                    <option value="manager" <?= $m['role'] === 'manager' ? 'selected' : '' ?>>Manager</option>
                                                    <option value="member" <?= $m['role'] === 'member' ? 'selected' : '' ?>>Member</option>
                                                    <option value="procurement" <?= $m['role'] === 'procurement' ? 'selected' : '' ?>>Procurement</option>
                                                    <option value="sales" <?= $m['role'] === 'sales' ? 'selected' : '' ?>>Sales</option>
                                                    <option value="representative" <?= $m['role'] === 'representative' ? 'selected' : '' ?>>Representative</option>
                                                </select>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge <?= $m['role'] === 'owner' ? 'badge-verified' : 'badge-buyer' ?>">
                                                <?= strtoupper(e($m['role'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($isOwner && $m['role'] !== 'owner'): ?>
                                            <form action="<?= url('/companies/members/remove') ?>" method="POST" onsubmit="return confirm('Remove this user from the company?');" style="display:inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-dark" style="color: var(--danger); padding: 2px 8px; font-size: 0.75rem;">Remove</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: var(--text-muted); font-size: 0.8rem;">Protected</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pending Invitations -->
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem;">Pending Invitations</h3>
                
                <?php if (empty($pendingInvites)): ?>
                    <p style="color: var(--text-muted); font-size: 0.85rem;">No pending invitations currently outstanding.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Invited Email</th>
                                    <th>Target Role</th>
                                    <th>Expires</th>
                                    <th>Shareable Link</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingInvites as $inv): ?>
                                    <tr>
                                        <td><strong><?= e($inv['email']) ?></strong></td>
                                        <td><span class="badge badge-buyer"><?= strtoupper(e($inv['role'])) ?></span></td>
                                        <td style="font-size: 0.8rem; color: var(--text-muted);"><?= date('M d, Y', strtotime($inv['expires_at'])) ?></td>
                                        <td>
                                            <input type="text" readonly class="form-control" style="font-size: 0.75rem; padding: 2px 6px;" value="<?= url('/accept-invite/' . e($inv['token'])) ?>" onclick="this.select();">
                                        </td>
                                        <td>
                                            <?php if ($isAdmin): ?>
                                                <form action="<?= url('/companies/members/cancel-invite') ?>" method="POST" style="display:inline;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="invite_id" value="<?= (int)$inv['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-dark" style="padding: 2px 6px; font-size: 0.75rem;">Cancel</button>
                                                </form>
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

        <!-- Right: Invite Form -->
        <div>
            <div class="card">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem;">✉️ <?= __('invite_team_member') ?></h3>
                <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1.25rem;">
                    Send an invitation token allowing a teammate to join this corporate workspace.
                </p>

                <?php if ($isAdmin): ?>
                    <form action="<?= url('/companies/members/invite') ?>" method="POST">
                        <?= csrf_field() ?>

                        <div class="form-group">
                            <label class="form-label" for="inv-email">Teammate Corporate Email</label>
                            <input type="email" id="inv-email" name="email" class="form-control" required placeholder="colleague@yourcompany.com">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="inv-role">Assigned Role</label>
                            <select id="inv-role" name="role" class="form-select" required>
                                <option value="member">Member (Read & Basic operations)</option>
                                <option value="sales">Sales (Quotes, catalog, conversations)</option>
                                <option value="procurement">Procurement (RFQ, purchase orders)</option>
                                <option value="representative">Representative / Agent (Brokered trade)</option>
                                <option value="manager">Manager (Departmental oversight)</option>
                                <option value="admin">Administrator (Full settings & invite rights)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">Generate & Send Invite &rarr;</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info" style="font-size: 0.85rem;">
                        Only company owners or administrators are authorized to send invitations.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
