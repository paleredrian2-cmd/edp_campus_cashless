<?php
require_once __DIR__ . '/manage_vendors_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
    <title>Manage Vendors - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.24/dist/sweetalert2.all.min.js"></script>
    <style>
        /* ── Document Preview Button ── */
        .btn-preview-doc {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #e3f2fd;
            color: #1565c0;
            border: none;
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            white-space: nowrap;
        }
        .btn-preview-doc:hover {
            background: #bbdefb;
        }

        /* ── Document Viewer Modal ── */
        .doc-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.75);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        .doc-modal-overlay.open { display: flex; }
        .doc-modal-box {
            background: #fff;
            border-radius: 16px;
            width: 90%;
            max-width: 780px;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.35);
        }
        .doc-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 24px;
            border-bottom: 1px solid #e5e7eb;
            background: #1A1A47;
            color: white;
        }
        .doc-modal-header h3 { margin: 0; font-size: 16px; }
        .doc-modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 22px;
            cursor: pointer;
            line-height: 1;
            opacity: .8;
        }
        .doc-modal-close:hover { opacity: 1; }
        .doc-modal-body {
            flex: 1;
            overflow: auto;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8fafc;
            min-height: 300px;
        }
        .doc-modal-body img {
            max-width: 100%;
            max-height: 65vh;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
        }
        .doc-modal-body iframe {
            width: 100%;
            height: 65vh;
            border: none;
            border-radius: 8px;
        }
        .doc-modal-footer {
            padding: 14px 24px;
            border-top: 1px solid #e5e7eb;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            background: white;
        }
        .no-doc-placeholder {
            text-align: center;
            color: #A3ACAE;
            padding: 40px;
        }
        .no-doc-placeholder i { font-size: 48px; display: block; margin-bottom: 12px; }
        .doc-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            padding: 3px 8px;
            border-radius: 20px;
            font-weight: 600;
        }
        .doc-badge.no-doc { background: #f5f5f5; color: #9e9e9e; }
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
            <a href="../manage_user/manage_users.php" class="nav-item"><i class="fas fa-users"></i> Manage Users</a>
            <a href="../monitor_transaction/monitor_trasactions.php" class="nav-item"><i class="fas fa-exchange-alt"></i> Monitor Transactions</a>
            <a href="manage_vendor.php" class="nav-item active"><i class="fas fa-store"></i> Manage Vendors</a>
            <a href="../generate_report/generate_report.php" class="nav-item"><i class="fas fa-chart-bar"></i> Generate Reports</a>
            <a href="../active_log/activity_log.php" class="nav-item"><i class="fas fa-history"></i> Activity Log</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </button>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Manage Vendors</h1>
        </div>

        <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
            <div class="stat-card">
                <div class="stat-label">Total Vendors</div>
                <div class="stat-value"><?php echo htmlspecialchars($stats['total']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Active</div>
                <div class="stat-value" style="color: #28a745;"><?php echo htmlspecialchars($stats['active']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pending</div>
                <div class="stat-value" style="color: #ffc107;"><?php echo htmlspecialchars($stats['pending']); ?></div>
            </div>
        </div>

        <div class="content-card">
            <div class="search-filter-bar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search vendors...">
                </div>
            </div>
            <table class="data-table" id="vendorsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Business</th>
                        <th>Owner</th>
                        <th>Category</th>
                        <th>Document</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($vendors as $v): ?>
                <tr data-id="<?php echo htmlspecialchars($v['vendor_id']); ?>">
                    <td><?php echo htmlspecialchars($v['vendor_id']); ?></td>
                    <td><?php echo htmlspecialchars($v['business_name']); ?></td>
                    <td><?php echo htmlspecialchars($v['owner_name']); ?></td>
                    <td><?php echo htmlspecialchars($v['category']); ?></td>

                    <!-- Document column: Preview button (like Vendor Approvals) -->
                    <td>
                        <?php if (!empty($v['verification_doc'])): ?>
            <?php $doc_url = 'document.php?vendor_id=' . (int) $v['vendor_id']; ?>
                            <button class="btn-preview-doc"
                                onclick="viewDocument(
                                    <?php echo $v['vendor_id']; ?>,
                                    '<?php echo htmlspecialchars(addslashes($v['business_name'])); ?>',
                                    '<?php echo htmlspecialchars(addslashes($doc_url)); ?>'
                                )">
                                <i class="fas fa-image"></i> Preview
                            </button>
                        <?php else: ?>
                            <span class="doc-badge no-doc">
                                <i class="fas fa-file-slash"></i> None
                            </span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <span class="status-badge status-<?php echo htmlspecialchars($v['status']); ?>">
                            <?php echo ucfirst(htmlspecialchars($v['status'])); ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-btns">
                            <!-- Edit -->
                            <button class="action-btn edit"
                                onclick="editVendor(
                                    <?php echo $v['vendor_id']; ?>,
                                    '<?php echo htmlspecialchars(addslashes($v['business_name'])); ?>',
                                    '<?php echo htmlspecialchars(addslashes($v['category'])); ?>',
                                    '<?php echo htmlspecialchars($v['status']); ?>'
                                )"
                                title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>

                            <!-- Toggle Status -->
                            <button class="action-btn view"
                                onclick="toggleVendorStatus(<?php echo $v['vendor_id']; ?>)"
                                title="Enable/Disable">
                                <i class="fas fa-lock<?php echo $v['status'] === 'active' ? '' : '-open'; ?>"></i>
                            </button>

                            <!-- Delete -->
                            <button class="action-btn delete"
                                onclick="deleteVendor(<?php echo $v['vendor_id']; ?>)"
                                title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Edit Vendor Modal -->
<div class="modal-overlay" id="vendorModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Edit Vendor</h3>
            <button class="modal-close" onclick="closeModal('vendorModal')">&times;</button>
        </div>
        <form id="vendorForm">
            <input type="hidden" name="action"    value="save">
            <input type="hidden" name="vendor_id" id="vendorId">
            <div class="form-group">
                <label>Business Name</label>
                <input type="text" name="business_name" id="businessName" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Category</label>
                <input type="text" name="category" id="category" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="vendorStatus" class="form-control">
                    <option value="active">Active</option>
                    <option value="pending">Pending</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 24px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('vendorModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Vendor</button>
            </div>
        </form>
    </div>
</div>

<!-- Document Viewer Modal -->
<div class="doc-modal-overlay" id="docModal">
    <div class="doc-modal-box">
        <div class="doc-modal-header">
            <h3><i class="fas fa-file-alt" style="margin-right:8px;"></i>
                Verification Document — <span id="docVendorName"></span>
            </h3>
            <button class="doc-modal-close" onclick="closeDocModal()">&times;</button>
        </div>
        <div class="doc-modal-body" id="docModalBody"></div>
        <div class="doc-modal-footer">
            <input type="file" id="replacementDocument" accept=".pdf,.jpg,.jpeg,.png" hidden>
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('replacementDocument').click()">
                <i class="fas fa-upload"></i> Replace Document
            </button>
            <a id="docDownloadBtn" href="#" target="_blank" class="btn btn-primary" download>
                <i class="fas fa-download"></i> Download
            </a>
            <button class="btn btn-secondary" onclick="closeDocModal()">Close</button>
        </div>
    </div>
</div>

<script src="../../assets/js/main.js"></script>
<script>
setupLiveSearch('searchInput', 'vendorsTable', [1, 2, 3]);

function editVendor(id, name, category, status) {
    document.getElementById('vendorId').value     = id;
    document.getElementById('businessName').value = name;
    document.getElementById('category').value     = category;
    document.getElementById('vendorStatus').value = status;
    openModal('vendorModal');
}

document.getElementById('vendorForm').addEventListener('submit', function(e) {
    e.preventDefault();
    if (!validateForm('vendorForm')) return;
    const formData = new FormData(this);
    const vendorName = formData.get('business_name') || 'Vendor';
    const vendorCategory = formData.get('category') || 'Uncategorized';
    const vendorStatus = formData.get('status') || 'active';

    dispatchAppEvent('vendor_saved', {
        vendorId: formData.get('vendor_id') || 'new',
        name: vendorName,
        category: vendorCategory,
        status: vendorStatus,
        email: formData.get('email') || 'vendor@example.com'
    });

    let data = '';
    for (let [key, value] of formData.entries()) {
        data += (data ? '&' : '') + encodeURIComponent(key) + '=' + encodeURIComponent(value);
    }
    ajaxRequest('manage_vendor.php', 'POST', data, function(response) {
        if (response.success) {
            showToast(response.message, 'success');
            closeModal('vendorModal');
            setTimeout(() => location.reload(), 500);
        } else {
            showToast(response.message, 'error');
        }
    });
});

function toggleVendorStatus(id) {
    ajaxRequest('manage_vendor.php', 'POST', 'action=toggle_status&id=' + id, function(response) {
        if (response.success) {
            showToast(response.message, 'success');
            setTimeout(() => location.reload(), 500);
        }
    });
}

function deleteVendor(id) {
    dispatchAppEvent('vendor_deleted', {
        vendorId: id,
        deletedBy: 'admin'
    });

    confirmDelete('Delete Vendor', 'This will permanently delete the vendor and their account. This cannot be undone. Continue?', function() {
        ajaxRequest('manage_vendor.php', 'POST', 'action=delete&id=' + id, function(response) {
            if (response.success) {
                showToast(response.message, 'success');
                const row = document.querySelector('tr[data-id="' + id + '"]');
                if (row) {
                    row.style.transition = 'opacity .3s';
                    row.style.opacity    = '0';
                    setTimeout(() => row.remove(), 350);
                }
            } else {
                showToast(response.message || 'Failed to delete vendor.', 'error');
            }
        });
    });
}

function viewDocument(vendorId, businessName, docUrl) {
    document.getElementById('docModal').dataset.vendorId = vendorId;
    document.getElementById('docVendorName').textContent = businessName;
    const body        = document.getElementById('docModalBody');
    const downloadBtn = document.getElementById('docDownloadBtn');
    downloadBtn.href  = docUrl;

    const ext       = docUrl.split('?')[0].split('.').pop().toLowerCase();
    const imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (imageExts.includes(ext)) {
        body.innerHTML = '';
        const img      = new Image();
        img.alt        = 'Verification Document';
        img.style.maxWidth     = '100%';
        img.style.maxHeight    = '65vh';
        img.style.borderRadius = '8px';
        img.style.boxShadow    = '0 4px 20px rgba(0,0,0,0.12)';
        img.onerror = function() {
            body.innerHTML = `
                <div class="no-doc-placeholder">
                    <i class="fas fa-exclamation-triangle" style="color:#ffc107;font-size:40px;display:block;margin-bottom:12px;"></i>
                    <p>The verification document is missing or unavailable.</p>
                    <p>Use <strong>Replace Document</strong> below to upload a replacement.</p>
                    <p style="font-size:11px;color:#A3ACAE;word-break:break-all;margin:8px 0;">URL: ${docUrl}</p>
                    <a href="${docUrl}" target="_blank" class="btn btn-primary" style="margin-top:12px;display:inline-flex;align-items:center;gap:6px;">
                        <i class="fas fa-external-link-alt"></i> Open in new tab
                    </a>
                </div>`;
        };
        img.src = docUrl;
        body.appendChild(img);
    } else if (ext === 'pdf') {
        body.innerHTML = `<iframe src="${docUrl}"></iframe>`;
    } else {
        body.innerHTML = `
            <div class="no-doc-placeholder">
                <i class="fas fa-file-alt"></i>
                <p>Preview not available for this file type.</p>
                <p style="font-size:12px;color:#A3ACAE;">Use the Download button to view the file.</p>
            </div>`;
    }

    document.getElementById('docModal').classList.add('open');
}

document.getElementById('replacementDocument').addEventListener('change', async function() {
    const file = this.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('action', 'replace_document');
    formData.append('vendor_id', document.getElementById('docModal').dataset.vendorId || '');
    formData.append('verification_doc', file);

    try {
        const response = await fetch('manage_vendor.php', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: formData
        });
        const result = await response.json();
        showToast(result.message || 'Unable to replace the document.', result.success ? 'success' : 'error');
        if (result.success) window.location.reload();
    } catch (error) {
        showToast('Unable to upload the document. Please try again.', 'error');
    } finally {
        this.value = '';
    }
});

function closeDocModal() {
    document.getElementById('docModal').classList.remove('open');
    document.getElementById('docModalBody').innerHTML = '';
}

document.getElementById('docModal').addEventListener('click', function(e) {
    if (e.target === this) closeDocModal();
});

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDocModal(); });
</script>
</body>
</html>
