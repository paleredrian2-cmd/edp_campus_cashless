<?php require_once __DIR__ . '/manage_users_process.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <title>Manage Users - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.24/dist/sweetalert2.all.min.js"></script>
    <style>
        .page-tabs { display:flex;gap:4px;margin-bottom:24px;background:#f0f2f5;border-radius:12px;padding:4px;width:fit-content; }
        .page-tab { padding:9px 20px;border-radius:9px;font-size:13px;font-weight:600;cursor:pointer;border:none;background:none;color:#5C748C;transition:all .18s;display:flex;align-items:center;gap:7px; }
        .page-tab.active { background:#fff;color:#1a2940;box-shadow:0 1px 6px rgba(0,0,0,0.10); }
        .tab-badge { background:#dc3545;color:#fff;font-size:10px;font-weight:700;border-radius:20px;padding:1px 7px;min-width:18px;text-align:center; }
        .empty-state { text-align:center;padding:48px 20px;color:#A3ACAE; }
        .empty-state i { font-size:40px;display:block;margin-bottom:12px;color:#d1d5db; }
        .empty-state p { font-size:14px; }

        /* Name grid inside modal */
        .name-grid-modal {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 0;
        }

        /* Document viewer modal */
        .doc-modal-overlay { display:none;position:fixed;inset:0;background:rgba(0,0,0,0.75);z-index:9999;align-items:center;justify-content:center; }
        .doc-modal-overlay.open { display:flex; }
        .doc-modal-box { background:#fff;border-radius:16px;width:90%;max-width:780px;max-height:90vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,0.35); }
        .doc-modal-header { display:flex;align-items:center;justify-content:space-between;padding:18px 24px;border-bottom:1px solid #e5e7eb;background:#1A1A47;color:white; }
        .doc-modal-header h3 { margin:0;font-size:16px; }
        .doc-modal-close { background:none;border:none;color:white;font-size:22px;cursor:pointer;line-height:1;opacity:.8; }
        .doc-modal-close:hover { opacity:1; }
        .doc-modal-body { flex:1;overflow:auto;padding:20px;display:flex;align-items:center;justify-content:center;background:#f8fafc;min-height:300px; }
        .doc-modal-body img { max-width:100%;max-height:65vh;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,0.12); }
        .doc-modal-body iframe { width:100%;height:65vh;border:none;border-radius:8px; }
        .doc-modal-footer { padding:14px 24px;border-top:1px solid #e5e7eb;display:flex;gap:10px;justify-content:flex-end;background:white; }
        .no-doc-placeholder { text-align:center;color:#A3ACAE;padding:40px; }
        .no-doc-placeholder i { font-size:48px;display:block;margin-bottom:12px; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <aside class="sidebar">
        <div class="user-profile">
            <div class="user-avatar"><?php echo strtoupper(substr(htmlspecialchars($user_name), 0, 1)); ?></div>
            <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
            <div class="user-role">Admin</div>
        </div>
        <nav class="nav-menu">
            <a href="../dashboard/dashboard_admin.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="manage_users.php" class="nav-item active"><i class="fas fa-users"></i> Manage Users</a>
            <a href="../monitor_transaction/monitor_trasactions.php" class="nav-item"><i class="fas fa-exchange-alt"></i> Monitor Transactions</a>
            <a href="../manage_vendor/manage_vendor.php" class="nav-item"><i class="fas fa-store"></i> Manage Vendors</a>
            <a href="../generate_report/generate_report.php" class="nav-item"><i class="fas fa-chart-bar"></i> Generate Reports</a>
            <a href="../active_log/activity_log.php" class="nav-item"><i class="fas fa-history"></i> Activity Log</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </button>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Manage Users</h1>
            <button class="btn btn-primary" id="addUserBtn" onclick="openAddUser()">
                <i class="fas fa-plus"></i> Add User
            </button>
        </div>

        <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr);">
            <div class="stat-card"><div class="stat-label">Total Students</div><div class="stat-value"><?php echo intval($role_stats['students']); ?></div></div>
            <div class="stat-card"><div class="stat-label">Total Admins</div><div class="stat-value"><?php echo intval($role_stats['admins']); ?></div></div>
            <div class="stat-card"><div class="stat-label">Total Cashiers</div><div class="stat-value"><?php echo intval($role_stats['cashiers']); ?></div></div>
            <div class="stat-card"><div class="stat-label">Total Vendors</div><div class="stat-value"><?php echo intval($role_stats['vendors']); ?></div></div>
        </div>

        <div class="page-tabs">
            <button class="page-tab <?php echo $tab !== 'vendors' ? 'active' : ''; ?>" onclick="switchTab('users')">
                <i class="fas fa-users"></i> All Users
            </button>
            <button class="page-tab <?php echo $tab === 'vendors' ? 'active' : ''; ?>" onclick="switchTab('vendors')">
                <i class="fas fa-store"></i> Vendor Approvals
                <?php if ($pending_vendor_count > 0): ?>
                <span class="tab-badge"><?php echo $pending_vendor_count; ?></span>
                <?php endif; ?>
            </button>
        </div>

        <!-- ── All Users Tab ── -->
        <div id="tabUsers" style="display: <?php echo $tab !== 'vendors' ? 'block' : 'none'; ?>;">
            <div class="content-card">
                <div class="search-filter-bar">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Search users…" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <select class="filter-select" id="roleFilter">
                        <option value="">All Roles</option>
                        <option value="admin"   <?php echo $role_filter === 'admin'   ? 'selected' : ''; ?>>Admin</option>
                        <option value="cashier" <?php echo $role_filter === 'cashier' ? 'selected' : ''; ?>>Cashier</option>
                        <option value="vendor"  <?php echo $role_filter === 'vendor'  ? 'selected' : ''; ?>>Vendor</option>
                        <option value="student" <?php echo $role_filter === 'student' ? 'selected' : ''; ?>>Student</option>
                    </select>
                    <select class="filter-select" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="active"   <?php echo $status_filter === 'active'   ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>

                <table class="data-table" id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th><th>Name</th><th>Student ID</th><th>Email</th><th>Role</th>
                            <th>Status</th><th>First Login</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u):
                            $nameParts = splitName($u['name']);
                        ?>
                        <tr data-id="<?php echo $u['user_id']; ?>">
                            <td><?php echo $u['user_id']; ?></td>
                            <td><?php echo htmlspecialchars($u['name']); ?></td>
                            <td><?php echo htmlspecialchars($u['student_number'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><?php echo ucfirst(htmlspecialchars($u['role'])); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $u['status']; ?>">
                                    <i class="fas fa-circle" style="font-size:8px;"></i> <?php echo $u['status']; ?>
                                </span>
                            </td>
                            <td><?php echo $u['first_login']
                                ? '<span class="status-badge status-pending">Yes</span>'
                                : '<span class="status-badge status-completed">No</span>'; ?>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <button class="action-btn edit" title="Edit"
                                        onclick="editUser(
                                            <?php echo $u['user_id']; ?>,
                                            <?php echo htmlspecialchars(json_encode($nameParts['first']), ENT_QUOTES, 'UTF-8'); ?>,
                                            <?php echo htmlspecialchars(json_encode($nameParts['last']), ENT_QUOTES, 'UTF-8'); ?>,
                                            <?php echo htmlspecialchars(json_encode($u['email']), ENT_QUOTES, 'UTF-8'); ?>,
                                            <?php echo htmlspecialchars(json_encode($u['student_number'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>,
                                            '<?php echo $u['role']; ?>',
                                            '<?php echo $u['status']; ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn view" title="Toggle Status"
                                        onclick="toggleUserStatus(<?php echo $u['user_id']; ?>, '<?php echo $u['role']; ?>')">
                                        <i class="fas fa-lock<?php echo $u['status'] === 'active' ? '' : '-open'; ?>"></i>
                                    </button>
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <button class="action-btn delete" title="Admin cannot be deleted" disabled
                                            style="opacity: 0.4; cursor: not-allowed;">
                                            <i class="fas fa-lock"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="action-btn delete" title="Delete"
                                            onclick="deleteUser(<?php echo $u['user_id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ── Vendor Approvals Tab ── -->
        <div id="tabVendors" style="display: <?php echo $tab === 'vendors' ? 'block' : 'none'; ?>;">
            <div class="content-card">
                <?php if (empty($pending_vendors)): ?>
                <div class="empty-state">
                    <i class="fas fa-store-slash"></i>
                    <p>No pending vendor applications.</p>
                </div>
                <?php else: ?>
                <table class="data-table" id="vendorTable">
                    <thead>
                        <tr>
                            <th>Applicant</th><th>Business Name</th><th>Category</th>
                            <th>Applied</th><th>Document</th><th>Status</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pending_vendors as $pv):
                            $doc_path = !empty($pv['verification_doc']) ? $pv['verification_doc'] : null;
                            $doc_ext  = $doc_path ? strtolower(pathinfo($doc_path, PATHINFO_EXTENSION)) : null;
                            $is_image = in_array($doc_ext, ['jpg','jpeg','png','gif','webp']);
                            $is_pdf   = $doc_ext === 'pdf';
                            $doc_url  = $doc_path ? '../manage_vendor/document.php?vendor_id=' . (int) $pv['vendor_id'] : null;
                        ?>
                        <tr id="vc-<?php echo $pv['user_id']; ?>">
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#1A1A47,#3a3a8f);color:#fff;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;flex-shrink:0;">
                                        <?php echo strtoupper(substr($pv['name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div style="font-weight:600;color:#1a2940;font-size:13px;"><?php echo htmlspecialchars($pv['name']); ?></div>
                                        <div style="font-size:11px;color:#A3ACAE;"><?php echo htmlspecialchars($pv['email']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td style="font-weight:600;color:#1a2940;"><?php echo htmlspecialchars($pv['business_name'] ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($pv['category'] ?: '—'); ?></td>
                            <td style="white-space:nowrap;"><?php echo date('M d, Y', strtotime($pv['created_at'])); ?></td>
                            <td>
                                <?php if ($doc_url): ?>
                                    <button onclick="viewDocument('<?php echo htmlspecialchars(addslashes($doc_url)); ?>','<?php echo htmlspecialchars(addslashes($pv['business_name'])); ?>')"
                                        style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:#1565c0;background:#e3f2fd;border:none;border-radius:6px;padding:4px 10px;cursor:pointer;">
                                        <?php if ($is_image): ?>
                                            <i class="fas fa-image" style="font-size:13px;"></i> Preview
                                        <?php elseif ($is_pdf): ?>
                                            <i class="fas fa-file-pdf" style="font-size:13px;color:#dc3545;"></i> View PDF
                                        <?php else: ?>
                                            <i class="fas fa-file" style="font-size:13px;"></i> Download
                                        <?php endif; ?>
                                    </button>
                                <?php else: ?>
                                    <span style="font-size:12px;color:#A3ACAE;display:inline-flex;align-items:center;gap:5px;">
                                        <i class="fas fa-exclamation-triangle" style="color:#ffc107;"></i> None
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><span class="status-badge status-pending">Pending</span></td>
                            <td>
                                <div class="action-btns">
                                    <button class="action-btn" title="Approve"
                                        style="background:#d4edda;color:#155724;border:none;"
                                        onclick="approveVendor(<?php echo $pv['user_id']; ?>,'<?php echo addslashes(htmlspecialchars($pv['name'])); ?>')">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="action-btn delete" title="Reject"
                                        onclick="rejectVendor(<?php echo $pv['user_id']; ?>,'<?php echo addslashes(htmlspecialchars($pv['name'])); ?>')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- ════════════════════════════════════════════════════════
     Add / Edit User Modal  (First Name + Last Name split)
     ════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="userModal">
    <div class="modal-content" style="max-width:560px;max-height:90vh;overflow-y:auto;">
        <div class="modal-header">
            <h3 class="modal-title" id="modalTitle">Add New User</h3>
            <button class="modal-close" onclick="closeModal('userModal')">&times;</button>
        </div>
        <form id="userForm">
            <input type="hidden" name="action"  value="save">
            <input type="hidden" name="user_id" id="userId" value="0">

            <!-- First Name / Last Name side-by-side -->
            <div class="name-grid-modal">
                <div class="form-group">
                    <label>First Name <span style="color:#dc3545;">*</span></label>
                    <input type="text" name="first_name" id="userFirstName" class="form-control"
                           placeholder="e.g., Juan" required>
                </div>
                <div class="form-group">
                    <label>Last Name <span style="color:#dc3545;">*</span></label>
                    <input type="text" name="last_name" id="userLastName" class="form-control"
                           placeholder="e.g., Dela Cruz" required>
                </div>
            </div>

            <div class="form-group"><label>Email Address</label>
                <input type="email" name="email" id="userEmail" class="form-control" required></div>

            <div class="form-group">
                <label>Role</label>
                <select name="role" id="userRole" class="form-control" required onchange="toggleRoleFields()">
                    <option value="student">Student</option>
                    <option value="vendor">Vendor</option>
                    <option value="cashier">Cashier</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="userStatus" class="form-control">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <div id="studentFields" style="display:none;">
                <div class="form-group"><label>Student ID <span style="color:#dc3545;">*</span></label>
                    <input type="text" name="student_number" id="studentNumber" class="form-control"
                           placeholder="Enter the student ID " maxlength="50"></div>
                <div class="form-group"><label>Course / Program</label>
                    <input type="text" name="course" id="course" class="form-control"
                           placeholder=" Example: BS Computer Science"></div>
                <div class="form-group"><label>Year Level</label>
                    <input type="text" name="year_level" id="yearLevel" class="form-control"
                           placeholder=" Example: 1st Year"></div>
            </div>
            <div id="vendorFields" style="display:none;">
                <div class="form-group"><label>Business Name</label>
                    <input type="text" name="business_name" id="businessName" class="form-control"
                           placeholder="Business name"></div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" id="category" class="form-control">
                        <option value="">Select category</option>
                        <option value="Food & Drinks">Food &amp; Drinks</option>
                        <option value="Snacks & Beverages">Snacks &amp; Beverages</option>
                        <option value="School Supplies">School Supplies</option>
                        <option value="Services">Services</option>
                        <option value="Clothing & Accessories">Clothing &amp; Accessories</option>
                        <option value="Others">Others</option>
                    </select>
                </div>
            </div>

            <div style="display:flex;gap:10px;justify-content:space-between;margin-top:24px;align-items:center;flex-wrap:wrap;">
                <button type="button" class="btn btn-secondary" id="resetPasswordBtn"
                        style="display:none;" onclick="resetUserPassword()">
                    <i class="fas fa-key"></i> Reset Password
                </button>
                <div style="display:flex;gap:10px;margin-left:auto;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('userModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save User</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Temp Password Modal -->
<div class="modal-overlay" id="tempPasswordModal">
    <div class="modal-content" style="max-width:400px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-key"></i> Temporary Password</h3>
            <button class="modal-close"
                    onclick="closeModal('tempPasswordModal'); setTimeout(() => location.reload(), 200);">&times;</button>
        </div>
        <div style="text-align:center;padding:20px;">
            <p id="tempPasswordModalMsg">User created successfully!</p>
            <div style="background:#f8f9fa;padding:15px;border-radius:8px;margin:15px 0;font-family:monospace;font-size:18px;letter-spacing:2px;"
                 id="tempPasswordDisplay"></div>
            <p style="font-size:13px;color:#5C748C;">Copy and share this temporary password with the user.</p>
            <button class="btn btn-primary" onclick="copyTempPassword()" style="margin-top:10px;">
                <i class="fas fa-copy"></i> Copy Password
            </button>
        </div>
    </div>
</div>

<!-- Document Viewer Modal -->
<div class="doc-modal-overlay" id="docModal">
    <div class="doc-modal-box">
        <div class="doc-modal-header">
            <h3><i class="fas fa-file-alt" style="margin-right:8px;"></i>
                Verification Document — <span id="docVendorName"></span></h3>
            <button class="doc-modal-close" onclick="closeDocModal()">&times;</button>
        </div>
        <div class="doc-modal-body" id="docModalBody"></div>
        <div class="doc-modal-footer">
            <a id="docDownloadBtn" href="#" target="_blank" class="btn btn-primary" download>
                <i class="fas fa-download"></i> Download
            </a>
            <button class="btn btn-secondary" onclick="closeDocModal()">Close</button>
        </div>
    </div>
</div>

<script src="../../assets/js/main.js"></script>
<script>
function switchTab(tab) {
    document.getElementById('tabUsers').style.display   = tab === 'users'   ? 'block' : 'none';
    document.getElementById('tabVendors').style.display = tab === 'vendors' ? 'block' : 'none';
    document.querySelectorAll('.page-tab').forEach((btn, i) => {
        btn.classList.toggle('active', (tab === 'users' && i === 0) || (tab === 'vendors' && i === 1));
    });
}

setupLiveSearch('searchInput', 'usersTable', [1, 2, 3]);
document.getElementById('roleFilter').addEventListener('change',   applyFilters);
document.getElementById('statusFilter').addEventListener('change', applyFilters);

function applyFilters() {
    const role   = document.getElementById('roleFilter').value;
    const status = document.getElementById('statusFilter').value;
    const search = document.getElementById('searchInput').value;
    let url = 'manage_users.php?';
    if (role)   url += 'role='   + encodeURIComponent(role)   + '&';
    if (status) url += 'status=' + encodeURIComponent(status) + '&';
    if (search) url += 'search=' + encodeURIComponent(search) + '&';
    window.location.href = url.replace(/&$/, '');
}

function openAddUser() {
    document.getElementById('modalTitle').textContent = 'Add New User';
    document.getElementById('userId').value = 0;
    document.getElementById('userForm').reset();
    document.getElementById('resetPasswordBtn').style.display = 'none';
    toggleRoleFields();
    openModal('userModal');
}
document.getElementById('addUserBtn').addEventListener('click', openAddUser);

function toggleRoleFields() {
    const role = document.getElementById('userRole').value;
    document.getElementById('studentFields').style.display = role === 'student' ? 'block' : 'none';
    document.getElementById('vendorFields').style.display  = role === 'vendor'  ? 'block' : 'none';
    document.getElementById('studentNumber').required = role === 'student';
}

// editUser now accepts firstName + lastName separately
function editUser(id, firstName, lastName, email, studentNumber, role, status) {
    document.getElementById('modalTitle').textContent    = 'Edit User';
    document.getElementById('userId').value              = id;
    document.getElementById('userFirstName').value       = firstName;
    document.getElementById('userLastName').value        = lastName;
    document.getElementById('userEmail').value           = email;
    document.getElementById('studentNumber').value       = studentNumber;
    document.getElementById('userRole').value            = role;
    document.getElementById('userStatus').value          = status;
    document.getElementById('resetPasswordBtn').style.display = 'inline-flex';
    toggleRoleFields();
    openModal('userModal');
}

function resetUserPassword() {
    const id = document.getElementById('userId').value;
    if (!id || id == 0) return;
    confirmDelete('Reset Password', 'Generate a new temporary password for this user?', function() {
        ajaxRequest('manage_users_process.php', 'POST', 'action=reset_password&id=' + id, function(response) {
            if (response.success) {
                closeModal('userModal');
                const tp = response.temp_password ?? (response.data?.temp_password ?? null);
                if (tp) {
                    document.getElementById('tempPasswordModalMsg').textContent = 'Password reset successfully!';
                    document.getElementById('tempPasswordDisplay').textContent  = tp;
                    openModal('tempPasswordModal');
                } else {
                    showToast(response.message, 'success');
                }
            } else {
                showToast(response.message || 'Failed to reset password.', 'error');
            }
        });
    });
}

document.getElementById('userForm').addEventListener('submit', function(e) {
    e.preventDefault();
    if (!validateForm('userForm')) return;

    const formData = new FormData(this);
    const userEmail = formData.get('email') || '';
    const userRole = formData.get('role') || 'student';
    const userName = [formData.get('first_name') || '', formData.get('last_name') || ''].join(' ').trim();
    const userStatus = formData.get('status') || 'active';

    dispatchAppEvent('user_created', {
        userId: formData.get('user_id') || 'new',
        name: userName,
        email: userEmail,
        role: userRole,
        status: userStatus,
        deletedBy: 'admin'
    });

    let data = '';
    for (let [k, v] of formData.entries()) data += (data ? '&' : '') + encodeURIComponent(k) + '=' + encodeURIComponent(v);
    ajaxRequest('manage_users_process.php', 'POST', data, function(response) {
        if (response.success) {
            showToast(response.message, 'success');
            closeModal('userModal');
            const tp = response.temp_password ?? (response.data?.temp_password ?? null);
            if (tp) {
                document.getElementById('tempPasswordModalMsg').textContent = 'User created successfully!';
                document.getElementById('tempPasswordDisplay').textContent  = tp;
                openModal('tempPasswordModal');
            } else {
                setTimeout(() => location.reload(), 500);
            }
        } else {
            showToast(response.message || 'An error occurred.', 'error');
        }
    });
});

function copyTempPassword() {
    const text = document.getElementById('tempPasswordDisplay').textContent;
    navigator.clipboard.writeText(text).then(() => {
        showToast('Password copied!', 'success');
        closeModal('tempPasswordModal');
        setTimeout(() => location.reload(), 500);
    }).catch(() => {
        const el = document.getElementById('tempPasswordDisplay');
        const r  = document.createRange(); r.selectNode(el);
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(r);
        document.execCommand('copy');
        window.getSelection().removeAllRanges();
        showToast('Password copied!', 'success');
        closeModal('tempPasswordModal');
        setTimeout(() => location.reload(), 500);
    });
}

function toggleUserStatus(id, role) {
    ajaxRequest('manage_users_process.php', 'POST', 'action=toggle_status&id=' + id, function(r) {
        if (r.success) {
            const extra = role === 'vendor' ? ' (vendor listing also updated)' : '';
            showToast(r.message + extra, 'success');
            setTimeout(() => location.reload(), 700);
        }
    });
}

function deleteUser(id) {
    dispatchAppEvent('user_deleted', {
        userId: id,
        deletedBy: 'admin'
    });

    confirmDelete('Delete User',
        'This will permanently delete the user and all their data. This cannot be undone. Continue?',
        function() {
            ajaxRequest('manage_users_process.php', 'POST', 'action=delete&id=' + id, function(r) {
                if (r.success) {
                    showToast(r.message, 'success');
                    const row = document.querySelector('tr[data-id="' + id + '"]');
                    if (row) {
                        row.style.transition = 'opacity .3s';
                        row.style.opacity = '0';
                        setTimeout(() => row.remove(), 350);
                    }
                } else {
                    showToast(r.message || 'Failed to delete user.', 'error');
                }
            });
        });
}

function approveVendor(userId, name) {
    Swal.fire({
        title: 'Approve Vendor?',
        html: `Approve <strong>${name}</strong>? Their account will be activated and they'll receive an email notification.`,
        icon: 'question', showCancelButton: true,
        confirmButtonText: '<i class="fas fa-check"></i> Approve',
        confirmButtonColor: '#28a745', cancelButtonText: 'Cancel'
    }).then(result => {
        if (!result.isConfirmed) return;
        ajaxRequest('manage_users_process.php', 'POST', 'action=approve_vendor&id=' + userId, function(r) {
            if (r.success) {
                showToast(r.message, 'success');
                const card = document.getElementById('vc-' + userId);
                if (card) { card.style.opacity = '0'; card.style.transition = 'opacity .3s'; setTimeout(() => card.remove(), 350); }
            } else { showToast(r.message || 'Failed to approve vendor.', 'error'); }
        });
    });
}

function rejectVendor(userId, name) {
    Swal.fire({
        title: 'Reject Vendor Application',
        html: `<p style="margin-bottom:12px;">Provide a reason for rejecting <strong>${name}</strong>:</p>
               <textarea id="rejectReason" class="swal2-textarea" placeholder="e.g., Documents were unclear or invalid…" style="min-height:80px;"></textarea>`,
        icon: 'warning', showCancelButton: true,
        confirmButtonText: '<i class="fas fa-times"></i> Reject',
        confirmButtonColor: '#dc3545', cancelButtonText: 'Cancel',
        preConfirm: () => document.getElementById('rejectReason').value.trim()
                        || 'Your verification documents were not accepted.'
    }).then(result => {
        if (!result.isConfirmed) return;
        const reason = encodeURIComponent(result.value);
        ajaxRequest('manage_users_process.php', 'POST', `action=reject_vendor&id=${userId}&reason=${reason}`, function(r) {
            if (r.success) {
                showToast(r.message, 'success');
                const card = document.getElementById('vc-' + userId);
                if (card) { card.style.opacity = '0'; card.style.transition = 'opacity .3s'; setTimeout(() => card.remove(), 350); }
            } else { showToast(r.message || 'Failed to reject vendor.', 'error'); }
        });
    });
}

function viewDocument(docUrl, businessName) {
    document.getElementById('docVendorName').textContent = businessName;
    const body        = document.getElementById('docModalBody');
    const downloadBtn = document.getElementById('docDownloadBtn');
    downloadBtn.href  = docUrl;
    const ext       = docUrl.split('?')[0].split('.').pop().toLowerCase();
    const imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (imageExts.includes(ext)) {
        body.innerHTML = '';
        const img = new Image();
        img.alt   = 'Verification Document';
        img.style.cssText = 'max-width:100%;max-height:65vh;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,0.12);';
        img.onerror = () => {
            body.innerHTML = `<div class="no-doc-placeholder">
                <i class="fas fa-exclamation-triangle" style="color:#ffc107;font-size:40px;display:block;margin-bottom:12px;"></i>
                <p>Could not load the image.</p>
                <a href="${docUrl}" target="_blank" class="btn btn-primary" style="margin-top:12px;display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-external-link-alt"></i> Open in new tab</a></div>`;
        };
        img.src = docUrl;
        body.appendChild(img);
    } else if (ext === 'pdf') {
        body.innerHTML = `<iframe src="${docUrl}"></iframe>`;
    } else {
        body.innerHTML = `<div class="no-doc-placeholder"><i class="fas fa-file-alt"></i>
            <p>Preview not available for this file type.</p>
            <p style="font-size:12px;color:#A3ACAE;">Use the Download button to view the file.</p></div>`;
    }
    document.getElementById('docModal').classList.add('open');
}

function closeDocModal() {
    document.getElementById('docModal').classList.remove('open');
    document.getElementById('docModalBody').innerHTML = '';
}

document.getElementById('docModal').addEventListener('click', function(e) { if (e.target === this) closeDocModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDocModal(); });

const userEventHandlers = {
    user_created: [
        function(event) {
            console.log('Handler 1: User record prepared for saving.', {
                user: event.name,
                email: event.email,
                role: event.role,
                status: event.status,
                time: event.timestamp
            });
        },
        function(event) {
            console.log('Handler 2: Activity log queued for admin review.', {
                userId: event.userId,
                action: 'Create User',
                role: event.role,
                time: event.timestamp
            });
        },
        function(event) {
            console.log('Handler 3: Notification payload generated for the new account.', {
                recipient: event.email,
                message: `Welcome ${event.name}. Your account has been created as ${event.role}.`,
                status: event.status
            });
        },
        (event) => {
            console.log('Lambda Handler: Welcome email queued for ' + event.email + ' using anonymous function.', {
                user: event.name,
                role: event.role,
                timestamp: event.timestamp
            });
        }
    ]
};

function dispatchUserEvent(eventName, eventData) {
    const event = {
        name: eventName,
        timestamp: new Date().toISOString(),
        ...eventData
    };

    console.log('Event: User submitted new account data -> ' + eventName, event);

    const handlers = userEventHandlers[eventName] || [];
    handlers.forEach((handler, index) => {
        console.log('Calling handler #' + (index + 1) + ' for ' + eventName);
        handler(event);
    });

    return event;
}

toggleRoleFields();
</script>
</body>
</html>
