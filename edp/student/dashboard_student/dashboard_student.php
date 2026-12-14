<?php
require_once __DIR__ . '/dashboard_student_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.24/dist/sweetalert2.all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <style>
        .btn-scan {
            background: #28a745;
            color: #fff; border: none; border-radius: 10px;
            padding: 10px 22px; font-size: 14px; font-weight: 600;
            cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
            transition: opacity .2s;
        }
        .btn-scan:hover { opacity: .85; }

        #scannerOverlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.6);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        #scannerOverlay.show { display: flex; }

        .scanner-box {
            background: #fff;
            border-radius: 16px;
            width: 100%;
            max-width: 420px;
            margin: 16px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .scanner-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            border-bottom: 1px solid #f0f2f5;
        }
        .scanner-head h3 {
            margin: 0; font-size: 16px; font-weight: 700;
            color: #1a2940; display: flex; align-items: center; gap: 8px;
        }
        .scanner-close {
            background: none; border: none;
            font-size: 22px; color: #A3ACAE;
            cursor: pointer; line-height: 1; padding: 0;
        }
        .scanner-close:hover { color: #1a2940; }
        .scanner-body { padding: 20px; }

        .s-tabs { display: flex; border-bottom: 2px solid #f0f2f5; margin-bottom: 18px; }
        .s-tab {
            flex: 1; padding: 9px; text-align: center;
            font-size: 13px; font-weight: 600; color: #A3ACAE;
            cursor: pointer; border-bottom: 2px solid transparent;
            margin-bottom: -2px; transition: all .18s; user-select: none;
        }
        .s-tab.on { color: #28a745; border-bottom-color: #28a745; }
        .s-panel { display: none; flex-direction: column; align-items: center; gap: 14px; }
        .s-panel.on { display: flex; }

        .cam-viewport {
            position: relative; width: 100%; aspect-ratio: 1;
            background: #111; border-radius: 14px; overflow: hidden;
        }
        #camVideo { width: 100%; height: 100%; object-fit: cover; display: block; }
        .cam-no-video {
            position: absolute; inset: 0;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            gap: 10px; color: #555;
        }
        .cam-no-video i { font-size: 36px; }
        .cam-no-video span { font-size: 13px; }

        .cb { position: absolute; width: 40px; height: 40px; border-color: #28a745; border-style: solid; border-width: 0; }
        .cb.tl { top:15%;left:15%; border-top-width:3px; border-left-width:3px; border-top-left-radius:6px; }
        .cb.tr { top:15%;right:15%; border-top-width:3px; border-right-width:3px; border-top-right-radius:6px; }
        .cb.bl { bottom:15%;left:15%; border-bottom-width:3px; border-left-width:3px; border-bottom-left-radius:6px; }
        .cb.br { bottom:15%;right:15%; border-bottom-width:3px; border-right-width:3px; border-bottom-right-radius:6px; }

        #camScanLine {
            display: none; position: absolute;
            left: 15%; width: 70%; height: 2px;
            background: linear-gradient(90deg, transparent, #28a745, transparent);
            animation: sweepLine 2s linear infinite;
        }
        @keyframes sweepLine { 0%{top:15%} 100%{top:85%} }
        @keyframes dotBlink  { 0%,100%{opacity:1} 50%{opacity:.2} }

        .cam-status {
            display: flex; align-items: center; justify-content: center;
            gap: 7px; font-size: 12px; color: #5C748C; min-height: 18px;
        }
        .cam-dot { width: 7px; height: 7px; border-radius: 50%; background: #aaa; flex-shrink: 0; }
        .cam-dot.green { background: #28a745; animation: dotBlink 1.2s infinite; }
        .cam-dot.amber { background: #ffc107; }
        .cam-dot.red   { background: #dc3545; }

        .up-zone {
            width: 100%; border: 2px dashed #c8d6e0; border-radius: 14px;
            padding: 28px 16px; text-align: center;
            cursor: pointer; transition: border-color .2s, background .2s;
            background: #f8fafc; box-sizing: border-box;
        }
        .up-zone:hover { border-color: #28a745; background: #f0fdf4; }
        .up-zone i { font-size: 32px; color: #A3ACAE; display: block; margin-bottom: 8px; }
        .up-zone p { font-size: 13px; color: #5C748C; margin: 0; }
        .up-zone small { font-size: 11px; color: #A3ACAE; }

        .up-preview { display: none; flex-direction: column; align-items: center; gap: 10px; width: 100%; }
        .up-preview img { max-width: 200px; max-height: 200px; border-radius: 10px; border: 1px solid #e0e7ef; }
        .up-btns { display: flex; gap: 8px; width: 100%; }
        .btn-read {
            flex: 1; padding: 10px; font-size: 13px; font-weight: 600;
            background: #28a745; color: #fff; border: none; border-radius: 9px;
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            gap: 6px; transition: opacity .2s;
        }
        .btn-read:hover { opacity: .86; }
        .btn-retry {
            padding: 10px 14px; font-size: 13px; background: none;
            border: 1px solid #d1d5db; border-radius: 9px;
            color: #5C748C; cursor: pointer; transition: background .2s;
        }
        .btn-retry:hover { background: #f0f2f5; }
        .up-status { font-size: 12px; text-align: center; min-height: 16px; color: #5C748C; }
        .up-status.err { color: #dc3545; font-weight: 600; }
        .up-status.ok  { color: #28a745; font-weight: 600; }

        .pending-summary-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px; }
        .pending-summary-card { background: #fff; border-radius: 14px; padding: 18px 20px; border-left: 4px solid #ffc107; box-shadow: 0 2px 10px rgba(0,0,0,0.06); display: flex; flex-direction: column; gap: 6px; }
        .pending-summary-card.cashin  { border-color: #28a745; }
        .pending-summary-card.payment { border-color: #6CA2D5; }
        .pending-summary-card .ps-label { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: #A3ACAE; display: flex; align-items: center; gap: 6px; }
        .pending-summary-card .ps-value { font-size: 22px; font-weight: 800; color: #1a2940; line-height: 1; }
        .pending-summary-card .ps-sub { font-size: 12px; color: #5C748C; }
        .badge-count { display: inline-flex; align-items: center; justify-content: center; background: #ffc107; color: #1a2940; font-size: 11px; font-weight: 700; border-radius: 20px; padding: 2px 8px; min-width: 22px; }
        .badge-count.green { background: #d4edda; color: #155724; }
        .badge-count.blue  { background: #cce5ff; color: #004085; }
        .pending-list { list-style: none; padding: 0; margin: 0; }
        .pending-list li { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f0f2f5; font-size: 14px; color: #1a2940; }
        .pending-list li:last-child { border-bottom: none; }
        .pending-list .pl-date { font-size: 12px; color: #A3ACAE; }
        .pending-list .pl-amount { font-weight: 700; color: #28a745; }
        .pending-list .pl-amount.pay { color: #6CA2D5; }

        .txn-icon { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
        .txn-icon.cashin  { background: #d4edda; color: #155724; }
        .txn-icon.payment { background: #cce5ff; color: #004085; }
        .txn-icon.cashout { background: #fff3cd; color: #856404; }
        .txn-row { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f0f2f5; }
        .txn-row:last-child { border-bottom: none; }
        .txn-details { flex: 1; }
        .txn-details .txn-type { font-size: 13px; font-weight: 600; color: #1a2940; text-transform: capitalize; }
        .txn-details .txn-date { font-size: 11px; color: #A3ACAE; }
        .txn-amount { font-weight: 700; font-size: 14px; }
        .txn-amount.pos { color: #28a745; }
        .txn-amount.neg { color: #dc3545; }
        .balance-actions { display: flex; flex-wrap: wrap; gap: 8px; }

        .cashier-note {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12px;
            color: #166534;
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* QR Vendor display (read-only) */
        .vendor-qr-display {
            padding: 10px 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #f8fafc;
            font-size: 14px;
            font-weight: 600;
            color: #1a2940;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .vendor-qr-badge {
            margin-left: auto;
            font-size: 11px;
            background: #d4edda;
            color: #155724;
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 700;
        }

        @media (max-width: 600px) { .pending-summary-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <aside class="sidebar">
        <div class="user-profile">
            <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
            <div class="user-name"><?php echo htmlspecialchars($user_name); ?></div>
            <div class="user-role">Student</div>
        </div>
        <nav class="nav-menu">
            <a href="dashboard_student.php" class="nav-item active"><i class="fas fa-home"></i> Dashboard</a>
            <a href="../request_payment/request_payment.php" class="nav-item"><i class="fas fa-clipboard-list"></i> Request Payment (Items)</a>
            <a href="../transaction_history/transaction_history.php" class="nav-item"><i class="fas fa-list-alt"></i> Transaction History</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </button>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Dashboard</h1>
            <span style="color:#A3ACAE;"><?php echo date('F d, Y'); ?></span>
        </div>

        <!-- Balance Card -->
        <div class="balance-card">
            <div class="balance-info">
                <h3>Available Balance</h3>
                <div class="balance-amount">₱<?php echo number_format($balance, 2); ?></div>
            </div>
            <div class="balance-actions">
                <button class="btn btn-cashin" onclick="openModal('cashinModal')">
                    <i class="fas fa-plus"></i> Cash-in
                </button>
                <button class="btn btn-pay" onclick="openManualPayModal()">
                    <i class="fas fa-credit-card"></i> Pay
                </button>
                <button class="btn-scan" onclick="openScanner()">
                    <i class="fas fa-qrcode"></i> Scan QR
                </button>
            </div>
        </div>

        <!-- Spending Stats -->
        <div class="quick-actions">
            <div class="quick-action-card">
                <h4>Today's Spending</h4>
                <div class="amount">₱<?php echo number_format($today_spending, 2); ?></div>
            </div>
            <div class="quick-action-card">
                <h4>This Week</h4>
                <div class="amount">₱<?php echo number_format($week_spending, 2); ?></div>
            </div>
            <div class="quick-action-card">
                <h4>Transactions</h4>
                <div class="amount"><?php echo $total_transactions; ?> total</div>
            </div>
        </div>

        <!-- Pending Requests -->
        <h2 style="font-size:16px;font-weight:700;color:#1a2940;margin:24px 0 12px;">Pending Requests</h2>
        <div class="pending-summary-grid">
            <div class="pending-summary-card cashin">
                <div class="ps-label">
                    <i class="fas fa-arrow-down" style="color:#28a745;"></i> Cash-in Requests
                    <span class="badge-count green"><?php echo intval($pending_cashin_summary['count']); ?></span>
                </div>
                <div class="ps-value">₱<?php echo number_format($pending_cashin_summary['total'] ?? 0, 2); ?></div>
              
            </div>
            <div class="pending-summary-card payment">
                <div class="ps-label">
                    <i class="fas fa-credit-card" style="color:#6CA2D5;"></i> Payments
                    <span class="badge-count blue"><?php echo intval($pending_payments_summary['count']); ?></span>
                </div>
            </div>
        </div>

        <?php if (!empty($pending_cashin)): ?>
        <div class="content-card" style="margin-bottom:16px;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-clock" style="color:#ffc107;"></i> Pending Cash-in</h3>
            </div>
            <ul class="pending-list">
                <?php foreach ($pending_cashin as $pc): ?>
                <li>
                    <div>
                        <div style="font-weight:600;">Cash-in Request #<?php echo $pc['request_id']; ?></div>
                        <div class="pl-date"><?php echo date('M d, Y h:i A', strtotime($pc['created_at'])); ?></div>
                    </div>
                    <div class="pl-amount">+₱<?php echo number_format($pc['amount'], 2); ?></div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if (!empty($pending_payments)): ?>
        <div class="content-card" style="margin-bottom:24px;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-clock" style="color:#ffc107;"></i> Pending Payments</h3>
            </div>
            <ul class="pending-list">
                <?php foreach ($pending_payments as $pp): ?>
                <li>
                    <div>
                        <div style="font-weight:600;"><?php echo htmlspecialchars($pp['description'] ?: 'Payment #' . $pp['payment_id']); ?></div>
                        <div class="pl-date"><?php echo date('M d, Y h:i A', strtotime($pp['created_at'])); ?></div>
                    </div>
                    <div class="pl-amount pay">-₱<?php echo number_format($pp['amount'], 2); ?></div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if (empty($pending_cashin) && empty($pending_payments)): ?>
        <div class="content-card" style="margin-bottom:24px;">
            <div style="text-align:center;padding:28px 0;color:#A3ACAE;">
                <i class="fas fa-check-circle" style="font-size:32px;color:#28a745;display:block;margin-bottom:8px;"></i>
                No pending requests!
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent Transactions -->
        <div class="content-card">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="card-title"><i class="fas fa-history"></i> Recent Transactions</h3>
                <a href="../transaction_history/transaction_history.php" style="font-size:13px;color:#6CA2D5;text-decoration:none;font-weight:600;">View All →</a>
            </div>
            <?php if (empty($recent_txns)): ?>
            <p style="text-align:center;color:#A3ACAE;padding:20px 0;">No transactions yet.</p>
            <?php else: ?>
            <?php foreach ($recent_txns as $t):
                $icon   = $t['type'] === 'cash-in' ? 'fa-arrow-down' : ($t['type'] === 'cash-out' ? 'fa-arrow-up' : 'fa-credit-card');
                $iclass = $t['type'] === 'cash-in' ? 'cashin' : ($t['type'] === 'cash-out' ? 'cashout' : 'payment');
                $aclass = $t['type'] === 'cash-in' ? 'pos' : 'neg';
                $prefix = $t['type'] === 'cash-in' ? '+' : '-';
                $label  = $t['business_name'] ? htmlspecialchars($t['business_name']) : ucfirst($t['type']);
            ?>
            <div class="txn-row">
                <div class="txn-icon <?php echo $iclass; ?>"><i class="fas <?php echo $icon; ?>"></i></div>
                <div class="txn-details">
                    <div class="txn-type"><?php echo $label; ?></div>
                    <div class="txn-date"><?php echo date('M d, Y h:i A', strtotime($t['created_at'])); ?></div>
                    <?php if ($t['status'] === 'completed'): ?>
                    <a href="../transaction_history/cashin_receipt.php?transaction_id=<?php echo (int) $t['transaction_id']; ?>" style="display:inline-block;margin-top:5px;color:#1A1A47;font-size:12px;font-weight:600;"><i class="fas fa-receipt"></i> View receipt</a>
                    <?php endif; ?>
                </div>
                <div class="txn-amount <?php echo $aclass; ?>"><?php echo $prefix; ?>₱<?php echo number_format($t['amount'], 2); ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- ══════════════════════════════════════════════════════════
     CASH-IN MODAL
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="cashinModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-plus-circle"></i> Request Cash-in</h3>
            <button class="modal-close" onclick="closeModal('cashinModal')">&times;</button>
        </div>
        <form action="../quick_request/quick_request.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($quickRequestToken); ?>">
            <input type="hidden" name="request_type" value="cashin">
            <input type="hidden" name="redirect_to"  value="dashboard">

            <p style="color:#5C748C;font-size:13px;margin-bottom:20px;">
            </p>

            <div class="form-group">
                <label>Amount (₱) <span style="color:#dc3545;">*</span></label>
                <input type="number" name="amount" class="form-control"
                       min="1" step="0.01" required
                       placeholder="Enter amount to cash-in">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">
                <i class="fas fa-paper-plane"></i> Submit Request
            </button>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════
     PAY MODAL
     - Manual mode: shows vendor dropdown
     - QR mode: hides dropdown, shows read-only vendor name
     ══════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="payModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title"><i class="fas fa-credit-card"></i> Make Payment</h3>
            <button class="modal-close" onclick="closeModal('payModal'); resetPayModal()">&times;</button>
        </div>
        <form action="../quick_request/quick_request.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($quickRequestToken); ?>">
            <input type="hidden" name="request_type" value="payment">
            <input type="hidden" name="redirect_to"  value="dashboard">

            <div class="form-group">
                <label>Vendor</label>

                <!-- QR mode: read-only vendor display (hidden by default) -->
                <div id="vendorQrDisplay" style="display:none;">
                    <input type="hidden" name="vendor_id" id="payVendorIdHidden">
                    <div class="vendor-qr-display">
                        <i class="fas fa-qrcode" style="color:#28a745;"></i>
                        <span id="vendorQrName"></span>
                        <span class="vendor-qr-badge">QR Scanned</span>
                    </div>
                </div>

                <!-- Manual mode: vendor dropdown (shown by default) -->
                <div id="vendorDropdownDisplay">
                    <select name="vendor_id" id="payVendorSelect" class="form-control" required>
                        <option value="">Select Vendor</option>
                        <?php foreach ($vendors as $v): ?>
                        <option value="<?php echo $v['vendor_id']; ?>"><?php echo htmlspecialchars($v['business_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Amount (₱)</label>
                <input type="number" name="amount" id="payAmount" class="form-control"
                       min="1" max="<?php echo $balance; ?>" step="0.01" required
                       oninput="this.setCustomValidity(Number(this.value) > Number(this.max) ? 'Insufficient balance.' : '')"
                       placeholder="Enter amount">
            </div>

            <p style="color:#5C748C;font-size:13px;margin-bottom:20px;">
                <i class="fas fa-wallet"></i> Available Balance: ₱<?php echo number_format($balance, 2); ?>
            </p>
            <button type="submit" class="btn btn-primary" style="width:100%;">
                <i class="fas fa-credit-card"></i> Pay Now
            </button>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════
     SCANNER MODAL
     ══════════════════════════════════════════════════════════ -->
<div id="scannerOverlay" onclick="handleOverlayClick(event)">
    <div class="scanner-box" onclick="event.stopPropagation()">
        <div class="scanner-head">
            <h3><i class="fas fa-qrcode"></i> Scan Vendor QR</h3>
            <button class="scanner-close" onclick="closeScanner()" aria-label="Close">&times;</button>
        </div>
        <div class="scanner-body">
            <div class="s-tabs">
                <div class="s-tab on" id="sTabCam" onclick="sTab('cam')"><i class="fas fa-camera"></i> Camera</div>
                <div class="s-tab" id="sTabUp"  onclick="sTab('up')"><i class="fas fa-image"></i> Upload Image</div>
            </div>
            <div class="s-panel on" id="sPanelCam">
                <p style="font-size:13px;color:#5C748C;text-align:center;margin:0;">
                    Point camera at the <strong>vendor's QR code</strong>
                </p>
                <div class="cam-viewport">
                    <div class="cam-no-video" id="camNoVideo">
                        <i class="fas fa-camera"></i>
                        <span id="camNoMsg">Starting camera…</span>
                    </div>
                    <video id="camVideo" style="display:none;width:100%;height:100%;object-fit:cover;" autoplay playsinline muted></video>
                    <div class="cb tl"></div><div class="cb tr"></div>
                    <div class="cb bl"></div><div class="cb br"></div>
                    <div id="camScanLine"></div>
                </div>
                <canvas id="camCanvas" style="display:none;"></canvas>
                <div class="cam-status">
                    <div class="cam-dot" id="camDot"></div>
                    <span id="camStatusTxt">Initializing…</span>
                </div>
            </div>
            <div class="s-panel" id="sPanelUp">
                <p style="font-size:13px;color:#5C748C;text-align:center;margin:0;">
                    Upload a photo or screenshot of the <strong>vendor's QR</strong>
                </p>
                <div class="up-zone" id="upZone" onclick="document.getElementById('upFileInput').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Click to choose a QR image</p>
                    <small>PNG · JPG · GIF supported</small>
                </div>
                <input type="file" id="upFileInput" accept="image/*" style="display:none;">
                <div class="up-preview" id="upPreview">
                    <img id="upPreviewImg" src="" alt="QR preview">
                    <div class="up-btns">
                        <button class="btn-read" onclick="decodeUpload()"><i class="fas fa-search"></i> Read QR Code</button>
                        <button class="btn-retry" onclick="resetUpload()"><i class="fas fa-redo"></i></button>
                    </div>
                </div>
                <canvas id="upCanvas" style="display:none;"></canvas>
                <div class="up-status" id="upStatus"></div>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/main.js"></script>
<script>
// ── Toast alerts on redirect ──────────────────────────────────────────────────
const urlParams = new URLSearchParams(window.location.search);
<?php if (is_array($quickRequestFlash)): ?>
Swal.fire({
    icon: <?php echo !empty($quickRequestFlash['success']) ? '"success"' : '"error"'; ?>,
    title: <?php echo json_encode(!empty($quickRequestFlash['success']) ? 'Request complete' : 'Request not completed'); ?>,
    text: <?php echo json_encode((string) ($quickRequestFlash['message'] ?? '')); ?>,
    confirmButtonColor: '#1A1A47'
});
<?php endif; ?>
if (urlParams.get('success') === 'payment') {
    Swal.fire({ icon:'success', title:'Payment Completed!', text:'Your payment was completed successfully.', timer:3000, showConfirmButton:false, toast:true, position:'top-end' });
}
if (urlParams.get('success') === 'cashin') {
    Swal.fire({ icon:'success', title:'Cash-in Requested!', text:'Awaiting cashier approval.', timer:3000, showConfirmButton:false, toast:true, position:'top-end' });
}

// ── Pay modal helpers ─────────────────────────────────────────────────────────

/**
 * Open the Pay modal in MANUAL mode (dropdown visible, no QR pre-selection).
 * Called by the "Pay" button in the balance card.
 */
function openManualPayModal() {
    resetPayModal();          // ensure we're always in manual/clean state
    openModal('payModal');
}

/**
 * Reset the Pay modal back to manual/dropdown mode.
 * Call this whenever the modal is closed or after a QR payment flow.
 */
function resetPayModal() {
    // Show dropdown, hide QR display
    document.getElementById('vendorDropdownDisplay').style.display = 'block';
    document.getElementById('vendorQrDisplay').style.display       = 'none';

    // Clear QR data
    document.getElementById('vendorQrName').textContent    = '';
    document.getElementById('payVendorIdHidden').value     = '';

    // Re-enable & reset the dropdown
    const sel = document.getElementById('payVendorSelect');
    sel.disabled = false;
    sel.setAttribute('required', 'required');
    sel.value = '';

    // Clear amount
    document.getElementById('payAmount').value = '';
}

// ── Scanner state ─────────────────────────────────────────────────────────────
let camStream = null, camRAF = null, camDone = false, fallTimer = null;

const overlay      = document.getElementById('scannerOverlay');
const camVideo     = document.getElementById('camVideo');
const camNoVideo   = document.getElementById('camNoVideo');
const camNoMsg     = document.getElementById('camNoMsg');
const camScanLine  = document.getElementById('camScanLine');
const camCanvas    = document.getElementById('camCanvas');
const camDot       = document.getElementById('camDot');
const camStatusTxt = document.getElementById('camStatusTxt');
const upFileInput  = document.getElementById('upFileInput');
const upZone       = document.getElementById('upZone');
const upPreview    = document.getElementById('upPreview');
const upPreviewImg = document.getElementById('upPreviewImg');
const upCanvas     = document.getElementById('upCanvas');
const upStatus     = document.getElementById('upStatus');

function openScanner() {
    camDone = false;
    overlay.classList.add('show');
    document.body.style.overflow = 'hidden';
    sTab('cam');
    resetUpload();
    startCam();
}

function closeScanner() {
    stopCam();
    clearTimeout(fallTimer);
    overlay.classList.remove('show');
    document.body.style.overflow = '';
    resetUpload();
}

function handleOverlayClick(e) {
    if (e.target === overlay) closeScanner();
}

function sTab(t) {
    document.getElementById('sTabCam').classList.toggle('on', t === 'cam');
    document.getElementById('sTabUp').classList.toggle('on',  t === 'up');
    document.getElementById('sPanelCam').classList.toggle('on', t === 'cam');
    document.getElementById('sPanelUp').classList.toggle('on',  t === 'up');
    if (t === 'cam') startCam(); else stopCam();
}

function setStatus(dotCls, msg) {
    camDot.className      = 'cam-dot ' + dotCls;
    camStatusTxt.textContent = msg;
}

async function startCam() {
    camDone = false;
    setStatus('', 'Requesting camera…');
    try {
        camStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        camVideo.srcObject = camStream;
        camVideo.style.display   = 'block';
        camNoVideo.style.display = 'none';
        camScanLine.style.display = 'block';
        camVideo.onloadedmetadata = () => {
            camVideo.play();
            setStatus('green', 'Scanning — hold QR steady…');
            camRAF    = requestAnimationFrame(scanFrame);
            fallTimer = setTimeout(() => setStatus('amber', 'Having trouble? Try the Upload tab →'), 8000);
        };
    } catch (err) {
        camNoMsg.textContent      = 'Camera unavailable';
        camScanLine.style.display = 'none';
        setStatus('red', 'No camera — use the Upload tab instead');
    }
}

function stopCam() {
    if (camRAF)    { cancelAnimationFrame(camRAF); camRAF = null; }
    if (camStream) { camStream.getTracks().forEach(t => t.stop()); camStream = null; }
    camVideo.style.display    = 'none';
    camNoVideo.style.display  = 'flex';
    camScanLine.style.display = 'none';
    camDone = false;
}

function scanFrame() {
    if (camDone) return;
    if (camVideo.readyState === camVideo.HAVE_ENOUGH_DATA) {
        camCanvas.width  = camVideo.videoWidth;
        camCanvas.height = camVideo.videoHeight;
        const ctx  = camCanvas.getContext('2d');
        ctx.drawImage(camVideo, 0, 0, camCanvas.width, camCanvas.height);
        const img  = ctx.getImageData(0, 0, camCanvas.width, camCanvas.height);
        const code = jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
        if (code) {
            camDone = true;
            clearTimeout(fallTimer);
            camScanLine.style.display = 'none';
            setStatus('green', 'QR detected! Verifying…');
            sendToken(code.data);
            return;
        }
    }
    camRAF = requestAnimationFrame(scanFrame);
}

// ── Upload tab ────────────────────────────────────────────────────────────────
upFileInput.addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        upPreviewImg.src = e.target.result;
        upZone.style.display    = 'none';
        upPreview.style.display = 'flex';
        upStatus.textContent    = '';
        upStatus.className      = 'up-status';
    };
    reader.readAsDataURL(file);
});

function decodeUpload() {
    upStatus.className   = 'up-status';
    upStatus.textContent = 'Reading QR code…';
    const tmp = new Image();
    tmp.onload = () => {
        upCanvas.width  = tmp.naturalWidth;
        upCanvas.height = tmp.naturalHeight;
        const ctx  = upCanvas.getContext('2d');
        ctx.drawImage(tmp, 0, 0);
        const data = ctx.getImageData(0, 0, upCanvas.width, upCanvas.height);
        const code = jsQR(data.data, data.width, data.height, { inversionAttempts: 'attemptBoth' });
        if (!code) {
            upStatus.className   = 'up-status err';
            upStatus.textContent = 'No QR found — try a clearer or larger image.';
            return;
        }
        upStatus.className   = 'up-status ok';
        upStatus.textContent = 'QR detected! Verifying…';
        sendToken(code.data);
    };
    tmp.src = upPreviewImg.src;
}

function resetUpload() {
    upFileInput.value        = '';
    upPreviewImg.src         = '';
    upPreview.style.display  = 'none';
    upZone.style.display     = 'block';
    upStatus.textContent     = '';
    upStatus.className       = 'up-status';
}

// ── QR token → server ─────────────────────────────────────────────────────────
function sendToken(raw) {
    stopCam();
    clearTimeout(fallTimer);

    const fd = new FormData();
    fd.append('token', raw);

    fetch('../scan_qr/scan_qr.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            closeScanner();

            if (!res.success) {
                Swal.fire({ icon: 'error', title: 'Unknown QR', text: res.error || 'Not a registered vendor QR.' });
                return;
            }

            if (res.type === 'vendor') {
                // ── QR mode: hide dropdown, show read-only vendor info ──
                document.getElementById('vendorDropdownDisplay').style.display = 'none';
                document.getElementById('vendorQrDisplay').style.display       = 'block';
                document.getElementById('vendorQrName').textContent            = res.name;
                document.getElementById('payVendorIdHidden').value             = res.id;

                // Disable the dropdown so it won't submit a conflicting value
                const sel     = document.getElementById('payVendorSelect');
                sel.disabled  = true;
                sel.removeAttribute('required');

                openModal('payModal');

                Swal.fire({
                    icon: 'success',
                    title: 'Vendor scanned!',
                    text: 'Paying to: ' + res.name + '. Enter the amount.',
                    timer: 2500,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            } else {
                Swal.fire({ icon: 'info', title: 'QR Recognized', text: res.name + ' (' + res.type + ')' });
            }
        })
        .catch(() => {
            Swal.fire({ icon: 'error', title: 'Network error', text: 'Could not reach server. Try again.' });
        });
}
</script>
</body>
</html>
