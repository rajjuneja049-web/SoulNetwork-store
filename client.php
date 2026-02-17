<?php
$order = null; $err = ""; $msg = "";

// 1. Handle Refund Submission
if (isset($_POST['submit_refund'])) {
    $id = $_POST['order_id'];
    $refund_qr = htmlspecialchars($_POST['refund_qr']);
    $orders = json_decode(file_get_contents('orders.json'), true);
    
    foreach ($orders as &$o) {
        if ($o['id'] == $id) {
            $o['refund_info'] = $refund_qr;
            $order = $o; // Keep data for display
            break;
        }
    }
    file_put_contents('orders.json', json_encode($orders, JSON_PRETTY_PRINT));
    $msg = "Refund details sent to Admin.";
}

// 2. Track Order
if (isset($_POST['track']) || isset($_POST['submit_refund'])) {
    $id = trim($_POST['order_id']);
    $orders = json_decode(file_get_contents('orders.json'), true);
    foreach ($orders as $o) { if ($o['id'] == $id) { $order = $o; break; } }
    if (!$order) $err = "Order ID not found.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order | Ghost</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<nav>
    <div class="brand">GHOST CLIENT</div>
    <div class="links"><a href="index.php">Home</a></div>
</nav>

<div class="container" style="min-height:80vh; display:flex; align-items:center; justify-content:center;">
    <div class="form-box" style="width:100%;">
        <h2 style="text-align:center; color:white; margin-bottom:20px;">Track Your Order</h2>
        
        <?php if(!$order): ?>
            <form method="POST">
                <label>Order ID</label>
                <input type="text" name="order_id" placeholder="e.g. A7X99" required>
                <button name="track" class="btn btn-main" style="width:100%; justify-content:center;">Check Status</button>
            </form>
            <?php if($err) echo "<p style='color:#ff4444; text-align:center; margin-top:15px;'>$err</p>"; ?>
        
        <?php else: ?>
            <div style="margin-top:10px; border-top:1px solid #333; padding-top:20px;">
                <p><strong>Service:</strong> <?php echo $order['service']; ?></p>
                <p><strong>Status:</strong> 
                    <span style="font-weight:bold; color:<?php echo ($order['status']=='Denied'?'red': ($order['status']=='Verifying'?'#ffcc00':'var(--accent)')); ?>">
                        <?php echo $order['status']; ?>
                    </span>
                </p>

                <?php if($order['status'] == 'Denied'): ?>
                    <div style="background:rgba(255,0,0,0.1); border:1px solid red; padding:15px; border-radius:8px; margin-top:20px;">
                        <h3 style="color:red; font-size:1.1rem; margin-bottom:10px;">⚠ Payment Denied</h3>
                        <p style="color:#ccc; font-size:0.9rem;">Your payment was denied. <strong>Your ID will be deleted in 24h.</strong></p>
                        
                        <?php if($msg): ?>
                            <p style="color:#00ff88; margin-top:10px; font-weight:bold;"><?php echo $msg; ?></p>
                        <?php else: ?>
                            <p style="color:white; margin-top:15px; font-weight:bold;">Give your QR for refund:</p>
                            <form method="POST" style="margin-top:10px;">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <input type="text" name="refund_qr" placeholder="Enter UPI ID or GPay Number" required>
                                <button name="submit_refund" class="btn btn-main" style="width:100%; background:#ff4444;">Submit for Refund</button>
                            </form>
                        <?php endif; ?>
                    </div>

                <?php elseif($order['status'] == 'Verifying'): ?>
                    <div style="background:rgba(255,204,0,0.1); border:1px solid #ffcc00; padding:15px; border-radius:8px; margin-top:20px; text-align:center;">
                        <p style="color:#ffcc00;">Payment Verification Pending.</p>
                        <p style="color:#888; font-size:0.8rem;">Please wait for Admin approval.</p>
                    </div>

                <?php elseif(isset($order['file'])): ?>
                    <div style="background:rgba(0,255,136,0.1); border:1px solid #00ff88; padding:15px; border-radius:8px; margin-top:20px; text-align:center;">
                        <p style="color:#00ff88; font-weight:bold; margin-bottom:10px;">Work Completed!</p>
                        <a href="uploads/<?php echo $order['file']; ?>" class="btn btn-main" style="background:#00ff88; color:black;" download>
                            <i class="fa fa-download"></i> Download File
                        </a>
                    </div>
                <?php endif; ?>

                <a href="client.php" style="display:block; text-align:center; margin-top:20px; color:#888; text-decoration:none;">Check Another ID</a>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
