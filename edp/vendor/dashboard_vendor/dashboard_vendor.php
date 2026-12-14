<?php
require_once __DIR__ . '/dashboard_vendor_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Dashboard - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.24/dist/sweetalert2.all.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .summary-card {
            background: #fff;
            border-radius: 14px;
            padding: 18px 20px;
            border-left: 4px solid #6CA2D5;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .summary-card.today { border-color: #28a745; }
        .summary-card.week  { border-color: #6CA2D5; }
        .summary-card.total { border-color: #1a2940; }
        .sc-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: #A3ACAE; display: flex; align-items: center; gap: 6px; }
        .sc-value { font-size: 22px; font-weight: 800; color: #1a2940; line-height: 1; }
        .sc-sub   { font-size: 12px; color: #5C748C; }
        .sc-fee   { font-size: 11px; color: #b45309; display: flex; align-items: center; gap: 4px; margin-top: 2px; }

        .fee-pill {
            display: inline-flex; align-items: center; gap: 4px;
            background: #fff8e1; border: 1px solid #ffe082;
            border-radius: 20px; padding: 2px 8px;
            font-size: 11px; color: #b45309; font-weight: 700;
        }
        .net-label {
            display: inline-flex; align-items: center; gap: 4px;
            background: #d4edda; border-radius: 20px; padding: 2px 8px;
            font-size: 11px; color: #155724; font-weight: 700;
        }

        .badge-pill { display: inline-flex; align-items: center; justify-content: center; border-radius: 20px; padding: 2px 8px; font-size: 11px; font-weight: 700; min-width: 22px; }
        .badge-pill.green  { background: #d4edda; color: #155724; }
        .badge-pill.blue   { background: #cce5ff; color: #004085; }
        .badge-pill.red    { background: #f8d7da; color: #721c24; }

        .pending-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px; }
        .pending-card { background: #fff; border-radius: 14px; padding: 18px 20px; border-left: 4px solid #ffc107; box-shadow: 0 2px 10px rgba(0,0,0,0.06); display: flex; flex-direction: column; gap: 6px; }
        .pending-card.cashouts { border-color: #dc3545; }

        .qr-section { background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); margin-bottom: 24px; display: flex; gap: 28px; align-items: flex-start; }
        .qr-code-wrap { display: flex; flex-direction: column; align-items: center; gap: 12px; flex-shrink: 0; }
        .qr-frame { background: #fff; border: 2px solid #f0f2f5; border-radius: 16px; padding: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); position: relative; }
        .qr-frame::before, .qr-frame::after { content: ''; position: absolute; width: 22px; height: 22px; border-color: #28a745; border-style: solid; }
        .qr-frame::before { top: -2px; left: -2px; border-width: 3px 0 0 3px; border-radius: 6px 0 0 0; }
        .qr-frame::after  { bottom: -2px; right: -2px; border-width: 0 3px 3px 0; border-radius: 0 0 6px 0; }
        #vendorQRCode canvas, #vendorQRCode img { display: block; border-radius: 6px; }
        .qr-business-name { font-size: 13px; font-weight: 700; color: #1a2940; text-align: center; max-width: 180px; }
        .qr-info h3 { font-size: 16px; font-weight: 700; color: #1a2940; margin: 0 0 8px; }
        .qr-info p  { font-size: 13px; color: #5C748C; margin: 0 0 16px; line-height: 1.6; }
        .qr-token-chip { display: inline-flex; align-items: center; gap: 6px; background: #f0f2f5; border-radius: 8px; padding: 6px 12px; font-size: 11px; color: #5C748C; font-family: monospace; margin-top: 4px; }
        .qr-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 16px; }
        .btn-qr-download { background: #1a2940; color: #fff; border: none; border-radius: 10px; padding: 9px 18px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; transition: opacity .2s; }
        .btn-qr-download:hover { opacity: .85; }
        .btn-qr-print { background: none; border: 1.5px solid #d1d5db; color: #5C748C; border-radius: 10px; padding: 9px 18px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; transition: background .2s; }
        .btn-qr-print:hover { background: #f0f2f5; }

        .txn-icon { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
        .txn-icon.payment { background: #d4edda; color: #155724; }
        .txn-icon.pending { background: #fff3cd; color: #856404; }
        .txn-icon.failed  { background: #f8d7da; color: #721c24; }
        .txn-row { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f0f2f5; }
        .txn-row:last-child { border-bottom: none; }
        .txn-details { flex: 1; }
        .txn-details .txn-name { font-size: 13px; font-weight: 600; color: #1a2940; }
        .txn-details .txn-date { font-size: 11px; color: #A3ACAE; }
        .txn-amount-wrap { display: flex; flex-direction: column; align-items: flex-end; gap: 3px; }
        .txn-amount { font-weight: 700; font-size: 14px; }
        .txn-amount.pos { color: #28a745; }
        .txn-status-pill { font-size: 10px; font-weight: 700; border-radius: 20px; padding: 2px 8px; }
        .txn-status-pill.completed { background: #d4edda; color: #155724; }
        .txn-status-pill.pending   { background: #fff3cd; color: #856404; }
        .txn-status-pill.failed    { background: #f8d7da; color: #721c24; }

        .alert-banner { display: flex; align-items: center; justify-content: space-between; background: #fff8e1; border: 1.5px solid #ffc107; border-radius: 12px; padding: 14px 18px; margin-bottom: 20px; gap: 16px; }
        .alert-banner .ab-text h4 { margin: 0 0 4px; font-size: 14px; color: #1a2940; }
        .alert-banner .ab-text p  { margin: 0; font-size: 13px; color: #5C748C; }

        /* Fee notice banner */
        .fee-notice-bar {
            background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 12px;
            padding: 12px 16px; margin-bottom: 20px;
            display: flex; align-items: center; gap: 10px;
            font-size: 13px; color: #92400e;
        }

        .cashier-note { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 8px 12px; font-size: 12px; color: #166534; margin-top: 4px; display: flex; align-items: center; gap: 6px; }

        @media (max-width: 768px) {
            .summary-grid { grid-template-columns: 1fr 1fr; }
            .qr-section   { flex-direction: column; align-items: center; }
            .qr-info      { width: 100%; }
        }
        @media (max-width: 480px) {
            .summary-grid { grid-template-columns: 1fr; }
            .pending-grid { grid-template-columns: 1fr; }
        }
        @media print {
            .sidebar, .page-header, .balance-card,
            .summary-grid, .pending-grid,
            .alert-banner, .content-card, .fee-notice-bar,
            .qr-info { display: none !important; }
            .qr-section { display: flex !important; justify-content: center; border: none; box-shadow: none; padding: 40px; }
        }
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
            <a href="dashboard_vendor.php" class="nav-item active"><i class="fas fa-home"></i> Dashboard</a>
            <a href="../receive_payment/receive_payment.php" class="nav-item"><i class="fas fa-hand-holding-usd"></i> Receive Payments</a>
            <a href="../recent_payments/recent_payments.php" class="nav-item"><i class="fas fa-credit-card"></i> Recent Payments</a>
            <a href="../cashout_requests/cashout_requests.php" class="nav-item"><i class="fas fa-wallet"></i> Cash-Out Requests</a>
            <a href="../vendor_report/vendor_report.php" class="nav-item"><i class="fas fa-wallet"></i> Reports</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </button>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Sales Overview</h1>
            <span style="color:#A3ACAE;"><?php echo date('F d, Y'); ?></span>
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

        <!-- Platform fee notice -->

        <!-- Balance Card -->
        <div class="balance-card">
            <div class="balance-info">
                <h3>Available Balance</h3>
                <div class="balance-amount">₱<?php echo number_format($balance, 2); ?></div>
                <p style="opacity:.7;margin-top:8px;">
                    <?php echo $balance > 0 ? 'Ready to cash out' : 'No balance available'; ?>
                </p>
            </div>
            <button class="btn btn-cashin" onclick="openModal('cashoutModal')">
                <i class="fas fa-wallet"></i> Cash Out
            </button>
        </div>

        <!-- Sales Summary -->
        <div class="summary-grid">
            <!-- Today -->
            <div class="summary-card today">
                <div class="sc-label"><i class="fas fa-sun" style="color:#28a745;"></i> Today's Sales</div>
                <div class="sc-value">₱<?php echo number_format($sales['today_net'] ?? 0, 2); ?></div>
                <div class="sc-sub">
                    <span class="badge-pill green"><?php echo $sales['today_count']; ?> txn<?php echo $sales['today_count'] != 1 ? 's' : ''; ?></span>
                </div>
                <?php if (($sales['today_fees'] ?? 0) > 0): ?>
                <div class="sc-fee"><i class="fas fa-percent"></i> Historical payment fee: ₱<?php echo number_format($sales['today_fees'], 2); ?> &nbsp;|&nbsp; Gross: ₱<?php echo number_format($sales['today_gross'], 2); ?></div>
                <?php endif; ?>
            </div>

            <!-- This Week -->
            <div class="summary-card week">
                <div class="sc-label"><i class="fas fa-calendar-week" style="color:#6CA2D5;"></i> This Week</div>
                <div class="sc-value">₱<?php echo number_format($sales['week_net'] ?? 0, 2); ?></div>
                <div class="sc-sub">
                    <span class="badge-pill blue"><?php echo $sales['week_count']; ?> txn<?php echo $sales['week_count'] != 1 ? 's' : ''; ?></span>
                </div>
                <?php if (($sales['week_gross'] ?? 0) > ($sales['week_net'] ?? 0)): ?>
                <div class="sc-fee"><i class="fas fa-percent"></i> Gross: ₱<?php echo number_format($sales['week_gross'], 2); ?></div>
                <?php endif; ?>
            </div>

            <!-- Total Earnings -->
            <div class="summary-card total">
                <div class="sc-label"><i class="fas fa-chart-line" style="color:#1a2940;"></i> Total Earnings</div>
                <div class="sc-value">₱<?php echo number_format($sales['total_net'] ?? 0, 2); ?></div>
                <div class="sc-sub"><?php echo $sales['total_txn_count']; ?> completed transaction<?php echo $sales['total_txn_count'] != 1 ? 's' : ''; ?></div>
                <?php if (($sales['total_fees'] ?? 0) > 0): ?>
                <div class="sc-fee"><i class="fas fa-percent"></i> Historical payment fees: ₱<?php echo number_format($sales['total_fees'], 2); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pending Items -->
        <h2 style="font-size:16px;font-weight:700;color:#1a2940;margin:0 0 12px;">Pending Items</h2>
        <div class="pending-grid">
            <div class="pending-card cashouts">
                <div class="sc-label">
                    <i class="fas fa-wallet" style="color:#dc3545;"></i> Cash-Out Requests
                    <span class="badge-pill red"><?php echo $pending_cashout_count; ?></span>
                </div>
                <div class="sc-value">₱<?php echo number_format($pending_cashout_total, 2); ?></div>
             </div>
        </div>

        <?php if ($pending_ack > 0): ?>
        <div class="alert-banner">
            <div class="ab-text">
                <h4><i class="fas fa-bell" style="color:#ffc107;margin-right:6px;"></i>
                    <?php echo $pending_ack; ?> payment<?php echo $pending_ack != 1 ? 's' : ''; ?> waiting for acknowledgment
                </h4>
                <p>Please acknowledge received payments to complete the transactions.</p>
            </div>
            <a href="../receive_payment/receive_payment.php" class="btn btn-primary">
                <i class="fas fa-hand-holding-usd"></i> Acknowledge Now
            </a>
        </div>
        <?php endif; ?>

        <!-- QR Code Section -->
        <h2 style="font-size:16px;font-weight:700;color:#1a2940;margin:0 0 12px;">Your Vendor QR Code</h2>
        <div class="qr-section">
            <div class="qr-code-wrap">
                <div class="qr-frame">
                    <div id="vendorQRCode"></div>
                </div>
                <div class="qr-business-name"><?php echo htmlspecialchars($vendor['business_name'] ?? 'Your Business'); ?></div>
            </div>
            <div class="qr-info">
                <h3>Let students scan to pay you</h3>
                <p>Display this QR code at your stall or counter. Students simply open their Campus Cashless app, tap <strong>Scan QR</strong>, and point their camera at this code to send you a payment instantly.</p>
                <div class="qr-token-chip">
                    <i class="fas fa-fingerprint"></i>
                    Token: <?php echo htmlspecialchars(substr($qr_token, 0, 16) . '…'); ?>
                </div>
                <div class="qr-actions">
                    <button class="btn-qr-download" onclick="downloadQR()">
                        <i class="fas fa-download"></i> Download QR
                    </button>
                    <button class="btn-qr-print" onclick="window.print()">
                        <i class="fas fa-print"></i> Print QR
                    </button>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="content-card">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="card-title"><i class="fas fa-history"></i> Recent Transactions</h3>
                <a href="../recent_payments/recent_payments.php" style="font-size:13px;color:#6CA2D5;text-decoration:none;font-weight:600;">View All →</a>
            </div>
            <?php if (empty($recent_txns)): ?>
            <p style="text-align:center;color:#A3ACAE;padding:20px 0;">No transactions yet.</p>
            <?php else: ?>
            <?php foreach ($recent_txns as $t):
                $iclass = $t['status'] === 'completed' ? 'payment' : $t['status'];
                $icon   = $t['status'] === 'completed' ? 'fa-check' : ($t['status'] === 'pending' ? 'fa-clock' : 'fa-times');
                $fee    = $t['platform_fee'] ?? 0;
                $net    = $t['net_amount']   ?? $t['amount'];
            ?>
            <div class="txn-row">
                <div class="txn-icon <?php echo $iclass; ?>">
                    <i class="fas <?php echo $icon; ?>"></i>
                </div>
                <div class="txn-details">
                    <div class="txn-name"><?php echo htmlspecialchars($t['student_name'] ?? 'Student'); ?></div>
                    <div class="txn-date"><?php echo date('M d, Y h:i A', strtotime($t['created_at'])); ?></div>
                </div>
                <div class="txn-amount-wrap">
                    <div class="txn-amount pos">+₱<?php echo number_format($net, 2); ?></div>
                    <?php if ($fee > 0): ?>
                    <span class="fee-pill"><i class="fas fa-percent"></i>₱<?php echo number_format($fee, 2); ?> fee</span>
                    <?php endif; ?>
                    <span class="txn-status-pill <?php echo $t['status']; ?>"><?php echo ucfirst($t['status']); ?></span>
                </div>
            </div>
            <?php endforeach; ?>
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
        <!-- 1% fee notice inside modal -->
        <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:12px;color:#92400e;display:flex;align-items:center;gap:8px;">
            <i class="fas fa-percent"></i>
            A <strong>1% platform fee</strong> will be deducted. You will receive the net amount in cash.
        </div>
        <form action="../cashout_requests/cashout_requests.php" method="POST">
             
            <div class="form-group">
                <label>Amount (₱)</label>
                <input type="number" name="amount" id="cashoutAmount" class="form-control"
                    min="1" max="<?php echo $balance; ?>" step="0.01"
                    oninput="this.setCustomValidity(Number(this.value) > Number(this.max) ? 'Insufficient balance.' : ''); updateCashoutFee(this.value)"
                    required placeholder="Enter amount to cash out">
            </div>
            <!-- Live fee preview -->
            <div id="cashoutFeePreview" style="display:none;background:#f8fafc;border:1px solid #e0e7ef;border-radius:8px;padding:12px 14px;margin-bottom:16px;font-size:13px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                    <span style="color:#5C748C;">Requested amount</span>
                    <strong id="previewGross">₱0.00</strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:4px;color:#b45309;">
                    <span>Platform fee (1%)</span>
                    <strong id="previewFee">−₱0.00</strong>
                </div>
                <hr style="margin:6px 0;border-color:#e0e7ef;">
                <div style="display:flex;justify-content:space-between;color:#166534;font-weight:700;">
                    <span>You receive in cash</span>
                    <strong id="previewNet">₱0.00</strong>
                </div>
            </div>
            <p style="color:#5C748C;font-size:13px;margin-bottom:20px;">
                <i class="fas fa-wallet"></i> Available Balance: ₱<?php echo number_format($balance, 2); ?>
            </p>
            <button type="submit" class="btn btn-primary" style="width:100%;">
                <i class="fas fa-paper-plane"></i> Submit Request
            </button>
        </form>
    </div>
</div>

<script src="../../assets/js/main.js"></script>
<script>
// Generate QR Code
(function () {
    const payload = <?php echo json_encode($qr_payload); ?>;
    const el = document.getElementById('vendorQRCode');
    if (!el) return;
    new QRCode(el, {
        text: payload, width: 180, height: 180,
        colorDark: '#1a2940', colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.H
    });
})();

function downloadQR() {
    const el     = document.getElementById('vendorQRCode');
    const canvas = el.querySelector('canvas');
    const img    = el.querySelector('img');
    if (canvas) {
        const link = document.createElement('a');
        link.download = 'vendor-qr-<?php echo $vendor_id; ?>.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    } else if (img) {
        const link = document.createElement('a');
        link.download = 'vendor-qr-<?php echo $vendor_id; ?>.png';
        link.href = img.src;
        link.click();
    } else {
        Swal.fire({ icon: 'info', title: 'QR not ready', text: 'Please wait a moment and try again.' });
    }
}

// Live fee preview in cash-out modal
function updateCashoutFee(val) {
    const gross = parseFloat(val) || 0;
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
