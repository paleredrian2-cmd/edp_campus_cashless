<?php
require_once __DIR__ . '/recent_payments_process.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recent Payments - Campus Cashless</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .filter-bar {
            background: #fff;
            border-radius: 14px;
            padding: 16px 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
        }
        .filter-bar .fg { display: flex; flex-direction: column; gap: 4px; }
        .filter-bar label { font-size: 11px; font-weight: 700; color: #A3ACAE; text-transform: uppercase; letter-spacing: .5px; }
        .filter-bar input,
        .filter-bar select { border: 1.5px solid #e0e7ef; border-radius: 8px; padding: 7px 12px; font-size: 13px; color: #1a2940; background: #f8fafc; outline: none; transition: border .2s; }
        .filter-bar input:focus,
        .filter-bar select:focus { border-color: #6CA2D5; }
        .filter-bar .fg.search { flex: 1; min-width: 180px; }
        .btn-filter { background: #1a2940; color: #fff; border: none; border-radius: 8px; padding: 8px 18px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; height: 36px; }
        .btn-filter:hover { opacity: .85; }
        .btn-reset  { background: none; border: 1.5px solid #d1d5db; color: #5C748C; border-radius: 8px; padding: 7px 14px; font-size: 13px; font-weight: 600; cursor: pointer; height: 36px; }
        .btn-reset:hover { background: #f0f2f5; }

        .summary-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
        }
        .ss-chip {
            background: #fff;
            border-radius: 12px;
            padding: 12px 18px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
            gap: 2px;
            flex: 1;
            min-width: 130px;
        }
        .ss-chip .label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: #A3ACAE; }
        .ss-chip .val   { font-size: 18px; font-weight: 800; color: #1a2940; }
        .ss-chip.green  { border-left: 3px solid #28a745; }
        .ss-chip.amber  { border-left: 3px solid #ffc107; }
        .ss-chip.red    { border-left: 3px solid #dc3545; }
        .ss-chip.dark   { border-left: 3px solid #1a2940; }
        .ss-chip.fee    { border-left: 3px solid #d97706; }

        .fee-pill { display: inline-flex; align-items: center; gap: 4px; background: #fff8e1; border: 1px solid #ffe082; border-radius: 20px; padding: 2px 8px; font-size: 11px; color: #b45309; font-weight: 700; }
        .net-pill { display: inline-flex; align-items: center; gap: 4px; background: #d4edda; border-radius: 20px; padding: 2px 8px; font-size: 11px; color: #155724; font-weight: 700; }

        .status-pill { display: inline-flex; align-items: center; border-radius: 20px; padding: 3px 10px; font-size: 11px; font-weight: 700; }
        .status-pill.completed { background: #d4edda; color: #155724; }
        .status-pill.pending   { background: #fff3cd; color: #856404; }
        .status-pill.failed    { background: #f8d7da; color: #721c24; }

        .pagination { display: flex; gap: 6px; align-items: center; justify-content: center; margin-top: 24px; flex-wrap: wrap; }
        .pg-btn { border: 1.5px solid #e0e7ef; background: #fff; color: #1a2940; border-radius: 8px; padding: 6px 12px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; transition: background .15s; }
        .pg-btn:hover { background: #f0f2f5; }
        .pg-btn.active { background: #1a2940; color: #fff; border-color: #1a2940; }
        .pg-btn.disabled { opacity: .4; pointer-events: none; }

        .receipt-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-width: 84px;
            padding: 7px 10px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            color: #5C748C;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.2;
            text-decoration: none;
            white-space: nowrap;
        }
        .receipt-link:hover { background: #f0f2f5; }

        .empty-note { text-align: center; color: #A3ACAE; padding: 40px 0; font-size: 14px; }

        @media (max-width: 600px) {
            .filter-bar { flex-direction: column; }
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
            <a href="../dashboard_vendor/dashboard_vendor.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="../receive_payment/receive_payment.php" class="nav-item"><i class="fas fa-hand-holding-usd"></i> Receive Payments</a>
            <a href="recent_payments.php" class="nav-item active"><i class="fas fa-credit-card"></i> Recent Payments</a>
            <a href="../cashout_requests/cashout_requests.php" class="nav-item"><i class="fas fa-wallet"></i> Cash-Out Requests</a>
            <a href="../vendor_report/vendor_report.php" class="nav-item"><i class="fas fa-chart-bar"></i> Reports</a>
        </nav>
        <button class="logout-btn" onclick="window.location.href='../../auth/logout/logout.php'">
            <i class="fas fa-sign-out-alt"></i> Log Out
        </button>
    </aside>

    <main class="main-content">
        <div class="page-header">
            <h1 class="page-title">Recent Payments</h1>
            <span style="color:#A3ACAE;"><?php echo htmlspecialchars($vendor['business_name'] ?? ''); ?></span>
        </div>

        <!-- Platform fee notice -->

        <!-- Filters -->
        <form method="GET" class="filter-bar">
            <div class="fg search">
                <label>Search Student</label>
                <input type="text" name="search" placeholder="Student name…" value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="fg">
                <label>From</label>
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>">
            </div>
            <div class="fg">
                <label>To</label>
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>">
            </div>
            <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Filter</button>
            <a href="recent_payments.php" class="btn-reset">Reset</a>
        </form>

        <!-- Summary strip -->
        <div class="summary-strip">
            <div class="ss-chip green">
                <div class="label">Completed</div>
                <div class="val"><?php echo number_format($summary['completed_count']); ?></div>
            </div>
            <div class="ss-chip dark">
                <div class="label">Credited to Wallet</div>
                <div class="val">₱<?php echo number_format($summary['net_total'], 2); ?></div>
            </div>
            <div class="ss-chip fee">
                <div class="label">Historical Payment Fees</div>
                <div class="val">₱<?php echo number_format($summary['fee_total'], 2); ?></div>
            </div>
            
        </div>

        <!-- Table -->
        <div class="content-card">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="card-title"><i class="fas fa-list"></i> Transactions
                    <span style="font-size:13px;font-weight:400;color:#A3ACAE;margin-left:8px;"><?php echo number_format($total_rows); ?> record<?php echo $total_rows != 1 ? 's' : ''; ?></span>
                </h3>
            </div>

            <?php if (empty($transactions)): ?>
            <div class="empty-note">
                <i class="fas fa-inbox" style="font-size:40px;display:block;margin-bottom:12px;"></i>
                No transactions found for the selected filters.
            </div>
            <?php else: ?>
            <div style="overflow-x:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Txn ID</th>
                        <th>Student</th>
                        <th>Date &amp; Time</th>
                        <th>Amount Paid</th>
                        <th>Historical Payment Fee</th>
                        <th>Credited to Wallet</th>
                        <th>Status</th>
                        <th>Receipt</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($transactions as $t):
                    $gross = $t['amount'];
                    $fee   = $t['platform_fee'] ?? 0;
                    $net   = $t['net_amount']   ?? $gross;
                ?>
                <tr>
                    <td style="font-family:monospace;color:#5C748C;">#<?php echo $t['transaction_id']; ?></td>
                    <td>
                        <div style="font-weight:600;color:#1a2940;"><?php echo htmlspecialchars($t['student_name'] ?? '—'); ?></div>
                    </td>
                    <td>
                        <div style="font-size:13px;color:#1a2940;"><?php echo date('M d, Y', strtotime($t['created_at'])); ?></div>
                        <div style="font-size:11px;color:#A3ACAE;"><?php echo date('h:i A', strtotime($t['created_at'])); ?></div>
                    </td>
                    <td style="font-weight:700;color:#1a2940;">₱<?php echo number_format($gross, 2); ?></td>
                    <td>
                        <?php if ($fee > 0): ?>
                        <span class="fee-pill"><i class="fas fa-minus" style="font-size:9px;"></i>₱<?php echo number_format($fee, 2); ?></span>
                        <?php else: ?>
                        <span style="color:#A3ACAE;font-size:12px;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($t['status'] === 'completed'): ?>
                        <span class="net-pill">₱<?php echo number_format($net, 2); ?></span>
                        <?php else: ?>
                        <span style="color:#A3ACAE;font-size:12px;">—</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="status-pill <?php echo $t['status']; ?>"><?php echo ucfirst($t['status']); ?></span></td>
                    <td><?php if ($t['status'] === 'completed'): ?>
                        <a class="receipt-link" href="transaction_receipt.php?transaction_id=<?php echo (int) $t['transaction_id']; ?>"><i class="fas fa-receipt" aria-hidden="true"></i><span>Receipt</span></a>
                    <?php else: ?>—<?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:#f8fafc;">
                        <td colspan="3" style="text-align:right;font-weight:700;font-size:13px;color:#5C748C;padding:10px 12px;">Page totals:</td>
                        <td style="font-weight:700;color:#1a2940;">
                            ₱<?php echo number_format(array_sum(array_column($transactions, 'amount')), 2); ?>
                        </td>
                        <td>
                            <span class="fee-pill">
                                ₱<?php echo number_format(array_sum(array_map(fn($r) => $r['platform_fee'] ?? 0, $transactions)), 2); ?>
                            </span>
                        </td>
                        <td>
                            <span class="net-pill">
                                ₱<?php echo number_format(array_sum(array_map(fn($r) => $r['status'] === 'completed' ? ($r['net_amount'] ?? $r['amount']) : 0, $transactions)), 2); ?>
                            </span>
                        </td>
                        <td></td><td></td>
                    </tr>
                </tfoot>
            </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1):
                $qs = http_build_query(array_filter([
                    'status'    => $filter_status !== 'all' ? $filter_status : '',
                    'date_from' => $filter_date_from,
                    'date_to'   => $filter_date_to,
                    'search'    => $search,
                ]));
            ?>
            <div class="pagination">
                <a href="?<?php echo $qs; ?>&page=<?php echo max(1, $page-1); ?>"
                   class="pg-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <?php
                $start = max(1, $page - 2);
                $end   = min($total_pages, $page + 2);
                if ($start > 1)           echo '<span style="color:#A3ACAE;padding:0 4px;">…</span>';
                for ($i = $start; $i <= $end; $i++):
                ?>
                <a href="?<?php echo $qs; ?>&page=<?php echo $i; ?>"
                   class="pg-btn <?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor;
                if ($end < $total_pages) echo '<span style="color:#A3ACAE;padding:0 4px;">…</span>';
                ?>
                <a href="?<?php echo $qs; ?>&page=<?php echo min($total_pages, $page+1); ?>"
                   class="pg-btn <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
<script src="../../assets/js/main.js"></script>
</body>
</html>
