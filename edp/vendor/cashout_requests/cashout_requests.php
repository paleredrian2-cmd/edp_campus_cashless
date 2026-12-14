<?php
require_once __DIR__ . '/cashout_requests_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cash-Out Requests - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.24/dist/sweetalert2.all.min.js"></script>
    <style>
        .summary-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }
        .ss-chip {
            background: #fff;
            border-radius: 12px;
            padding: 14px 18px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            gap: 2px;
            flex: 1;
            min-width: 140px;
        }
        .ss-chip .label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: #A3ACAE; }
        .ss-chip .val   { font-size: 20px; font-weight: 800; color: #1a2940; }
        .ss-chip .sub   { font-size: 11px; color: #5C748C; }
        .ss-chip.amber  { border-left: 3px solid #ffc107; }
        .ss-chip.green  { border-left: 3px solid #28a745; }
        .ss-chip.red    { border-left: 3px solid #dc3545; }
        .ss-chip.fee    { border-left: 3px solid #d97706; }

        .fee-pill { display: inline-flex; align-items: center; gap: 4px; background: #fff8e1; border: 1px solid #ffe082; border-radius: 20px; padding: 2px 8px; font-size: 11px; color: #b45309; font-weight: 700; }
        .net-pill { display: inline-flex; align-items: center; gap: 4px; background: #d4edda; border-radius: 20px; padding: 2px 8px; font-size: 11px; color: #155724; font-weight: 700; }

        .status-pill { display: inline-flex; align-items: center; border-radius: 20px; padding: 3px 10px; font-size: 11px; font-weight: 700; }
        .status-pill.pending  { background: #fff3cd; color: #856404; }
        .status-pill.approved { background: #d4edda; color: #155724; }
        .status-pill.rejected { background: #f8d7da; color: #721c24; }

        .filter-tabs { display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap; }
        .filter-tab { border: 1.5px solid #e0e7ef; background: #fff; color: #5C748C; border-radius: 20px; padding: 5px 16px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; transition: all .15s; }
        .filter-tab:hover  { background: #f0f2f5; }
        .filter-tab.active { background: #1a2940; color: #fff; border-color: #1a2940; }

        .pagination { display: flex; gap: 6px; align-items: center; justify-content: center; margin-top: 24px; flex-wrap: wrap; }
        .pg-btn { border: 1.5px solid #e0e7ef; background: #fff; color: #1a2940; border-radius: 8px; padding: 6px 12px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; transition: background .15s; }
        .pg-btn:hover { background: #f0f2f5; }
        .pg-btn.active   { background: #1a2940; color: #fff; border-color: #1a2940; }
        .pg-btn.disabled { opacity: .4; pointer-events: none; }

        .empty-note { text-align: center; color: #A3ACAE; padding: 40px 0; font-size: 14px; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <aside class="sidebar">
        <div class="user-profile">
            <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
            <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
            <div class="user-role">Vendor</div>
        </div>
        <nav class="nav-menu">
            <a href="../dashboard_vendor/dashboard_vendor.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="../receive_payment/receive_payment.php" class="nav-item"><i class="fas fa-hand-holding-usd"></i> Receive Payments</a>
            <a href="../recent_payments/recent_payments.php" class="nav-item"><i class="fas fa-credit-card"></i> Recent Payments</a>
            <a href="cashout_requests.php" class="nav-item active"><i class="fas fa-wallet"></i> Cash-Out Requests</a>
            <a href="../vendor_report/vendor_report.php" class="nav-item"><i class="fas fa-chart-bar"></i> Reports</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </button>
    </aside>

    <main class="main-content">
        <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;">
            <h1 class="page-title">Cash-Out Requests</h1>
            <button class="btn btn-primary" onclick="openModal('cashoutModal')">
                <i class="fas fa-plus"></i> New Request
            </button>
        </div>

        <?php if ($flash_success): ?>
        <div class="toast success" style="margin-bottom:20px;display:flex;">
            <i class="fas fa-check-circle"></i>&nbsp;<?php echo htmlspecialchars($flash_success); ?>
        </div>
        <?php endif; ?>
        <?php if ($flash_error): ?>
        <div class="toast error" style="margin-bottom:20px;display:flex;">
            <i class="fas fa-times-circle"></i>&nbsp;<?php echo htmlspecialchars($flash_error); ?>
        </div>
        <?php endif; ?>

        <!-- Fee notice -->
        <div style="background:#fffbeb;border:1.5px solid #fde68a;border-radius:12px;padding:12px 16px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:13px;color:#92400e;">
            <i class="fas fa-percent" style="color:#d97706;font-size:15px;"></i>
            <span>A <strong>1% platform fee</strong> is deducted when a cash-out is approved. </span>
        </div>

        <!-- Balance card -->
        <div class="balance-card" style="margin-bottom:20px;">
            <div class="balance-info">
                <h3>Available Balance</h3>
                <div class="balance-amount">₱<?php echo number_format($balance, 2); ?></div>
                <p style="opacity:.7;margin-top:8px;font-size:13px;">
                    <?php echo $balance > 0 ? 'Ready to cash out' : 'No balance available'; ?>
                </p>
            </div>
            <button class="btn btn-cashin" onclick="openModal('cashoutModal')">
                <i class="fas fa-wallet"></i> Cash Out
            </button>
        </div>

        <!-- Stats -->
        <div class="summary-strip">
            <div class="ss-chip amber">
                <div class="label">Pending</div>
                <div class="val"><?php echo number_format($stats['pending_count']); ?></div>
                <div class="sub">₱<?php echo number_format($stats['pending_total'], 2); ?> awaiting</div>
            </div>
            <div class="ss-chip green">
                <div class="label">Approved (Net)</div>
                <div class="val">₱<?php echo number_format($approved_net_total, 2); ?></div>
                <div class="sub"><?php echo number_format($stats['approved_count']); ?> request<?php echo $stats['approved_count'] != 1 ? 's' : ''; ?></div>
            </div>
            <div class="ss-chip fee">
                <div class="label">Total Fees Paid</div>
                <div class="val">₱<?php echo number_format($approved_fees_total, 2); ?></div>
                <div class="sub">On approved cashouts</div>
            </div>
            <div class="ss-chip red">
                <div class="label">Rejected</div>
                <div class="val"><?php echo number_format($stats['rejected_count']); ?></div>
                <div class="sub">₱<?php echo number_format($stats['rejected_total'], 2); ?></div>
            </div>
        </div>

        <!-- Filter tabs -->
        <div class="filter-tabs">
            <a href="cashout_requests.php?status=all"      class="filter-tab <?php echo $filter_status === 'all'      ? 'active' : ''; ?>">All</a>
            <a href="cashout_requests.php?status=pending"  class="filter-tab <?php echo $filter_status === 'pending'  ? 'active' : ''; ?>">Pending</a>
            <a href="cashout_requests.php?status=approved" class="filter-tab <?php echo $filter_status === 'approved' ? 'active' : ''; ?>">Approved</a>
            <a href="cashout_requests.php?status=rejected" class="filter-tab <?php echo $filter_status === 'rejected' ? 'active' : ''; ?>">Rejected</a>
        </div>

        <!-- Table -->
        <div class="content-card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-list"></i> Request History
                    <span style="font-size:13px;font-weight:400;color:#A3ACAE;margin-left:8px;"><?php echo number_format($total_rows); ?> record<?php echo $total_rows != 1 ? 's' : ''; ?></span>
                </h3>
            </div>

            <?php if (empty($requests)): ?>
            <div class="empty-note">
                <i class="fas fa-inbox" style="font-size:40px;display:block;margin-bottom:12px;"></i>
                No cash-out requests found.
            </div>
            <?php else: ?>
            <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Req ID</th>
                        <th>Date</th>
                        <th>Cashier</th>
                        <th>Requested (Gross)</th>
                        <th>Platform Fee (1%)</th>
                        <th>You Receive (Net)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $r): ?>
                <tr>
                    <td style="font-family:monospace;color:#5C748C;">#<?php echo $r['request_id']; ?></td>
                    <td>
                        <div style="font-size:13px;color:#1a2940;"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></div>
                        <div style="font-size:11px;color:#A3ACAE;"><?php echo date('h:i A', strtotime($r['created_at'])); ?></div>
                    </td>
                    <td><?php echo htmlspecialchars($r['cashier_name'] ?? '—'); ?></td>
                    <td style="font-weight:700;color:#1a2940;">₱<?php echo number_format($r['amount'], 2); ?></td>
                    <td>
                        <span class="fee-pill">
                            <i class="fas fa-minus" style="font-size:9px;"></i>₱<?php echo number_format($r['platform_fee'], 2); ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($r['status'] === 'approved'): ?>
                        <span class="net-pill">₱<?php echo number_format($r['net_amount'], 2); ?></span>
                        <?php elseif ($r['status'] === 'pending'): ?>
                        <span style="font-size:12px;color:#856404;font-weight:600;">~₱<?php echo number_format($r['net_amount'], 2); ?></span>
                        <?php else: ?>
                        <span style="color:#A3ACAE;font-size:12px;">—</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="status-pill <?php echo $r['status']; ?>"><?php echo ucfirst($r['status']); ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1):
                $qs = $filter_status !== 'all' ? 'status=' . urlencode($filter_status) . '&' : '';
            ?>
            <div class="pagination">
                <a href="?<?php echo $qs; ?>page=<?php echo max(1, $page-1); ?>"
                   class="pg-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <?php
                $start = max(1, $page - 2);
                $end   = min($total_pages, $page + 2);
                if ($start > 1) echo '<span style="color:#A3ACAE;padding:0 4px;">…</span>';
                for ($i = $start; $i <= $end; $i++): ?>
                <a href="?<?php echo $qs; ?>page=<?php echo $i; ?>"
                   class="pg-btn <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor;
                if ($end < $total_pages) echo '<span style="color:#A3ACAE;padding:0 4px;">…</span>';
                ?>
                <a href="?<?php echo $qs; ?>page=<?php echo min($total_pages, $page+1); ?>"
                   class="pg-btn <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Cash-Out Modal -->
<div class="modal-overlay" id="cashoutModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-wallet"></i> Request Cash-Out</h3>
            <button class="modal-close" onclick="closeModal('cashoutModal')">&times;</button>
        </div>

        <!-- Fee notice inside modal -->
        <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:12px;color:#92400e;display:flex;align-items:center;gap:8px;">
            <i class="fas fa-percent"></i>
            A <strong>1% platform fee</strong> will be deducted. You will receive the net amount in cash.
        </div>

        <form action="cashout_requests.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
            
            <div class="form-group">
                <label>Amount (₱) <span style="color:#dc3545;">*</span></label>
                <input type="number" name="amount" id="cashoutAmount" class="form-control"
                    min="1" max="<?php echo $balance; ?>" step="0.01"
                    oninput="updateCashoutFee(this)"
                    required placeholder="Enter amount to cash out">
            </div>

            <!-- Live fee preview -->
            <div id="cashoutFeePreview" style="display:none;background:#f8fafc;border:1px solid #e0e7ef;border-radius:10px;padding:14px 16px;margin-bottom:16px;font-size:13px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                    <span style="color:#5C748C;">Requested amount</span>
                    <strong id="previewGross">₱0.00</strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:6px;color:#b45309;">
                    <span>Platform fee (1%)</span>
                    <strong id="previewFee">−₱0.00</strong>
                </div>
                <hr style="margin:8px 0;border-color:#e0e7ef;">
                <div style="display:flex;justify-content:space-between;color:#166534;font-weight:700;font-size:14px;">
                    <span>You receive in cash</span>
                    <strong id="previewNet">₱0.00</strong>
                </div>
            </div>

            <p style="color:#5C748C;font-size:13px;margin-bottom:20px;">
                <i class="fas fa-wallet"></i> Available Balance: <strong>₱<?php echo number_format($balance, 2); ?></strong>
            </p>

            <button type="submit" class="btn btn-primary" style="width:100%;">
                <i class="fas fa-paper-plane"></i> Submit Request
            </button>
        </form>
    </div>
</div>

<script src="../../assets/js/main.js"></script>
<script>
function updateCashoutFee(input) {
    const gross = parseFloat(input.value) || 0;
    const availableBalance = parseFloat(input.max) || 0;
    input.setCustomValidity(gross > availableBalance ? 'Insufficient balance.' : '');
    const fee   = Math.round(gross * 0.01 * 100) / 100;
    const net   = gross - fee;
    const wrap  = document.getElementById('cashoutFeePreview');
    if (gross > 0) {
        wrap.style.display = 'block';
        document.getElementById('previewGross').textContent = '₱' + gross.toFixed(2);
        document.getElementById('previewFee').textContent   = '−₱' + fee.toFixed(2);
        document.getElementById('previewNet').textContent   = '₱' + net.toFixed(2);
    } else {
        wrap.style.display = 'none';
    }
}

document.querySelectorAll('.toast').forEach(function(el) {
    setTimeout(function() { el.style.display = 'none'; }, 4000);
});
</script>
</body>
</html>
