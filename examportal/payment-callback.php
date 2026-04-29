<?php
require_once __DIR__ . '/config.php';

$post = $_POST;
if (!$post) {
    // GET redirect (should not happen for PayU, but handle gracefully)
    redirect(SITE_URL . '/payment-result.php?status=error');
}

$payuSalt = getSetting('payu_salt', PAYU_SALT);
$status   = $post['status'] ?? '';
$txnid    = $post['txnid'] ?? '';
$hash     = $post['hash'] ?? '';

$db = getDB();

// Load payment record
$st = $db->prepare("SELECT * FROM payments WHERE txnid=? LIMIT 1");
$st->execute([$txnid]);
$payment = $st->fetch();

if (!$payment) {
    redirect(SITE_URL . '/payment-result.php?status=error&msg=' . urlencode('Payment record not found'));
}

$userId = $payment['user_id'];

if ($status === 'success' && verifyPayuHash($post, $payuSalt)) {
    // Success
    $payuTxnid = $post['mihpayid'] ?? '';
    $mode      = $post['mode'] ?? '';
    $bankRef   = $post['bank_ref_num'] ?? '';
    $raw       = json_encode($post);

    $db->prepare("UPDATE payments SET payu_txnid=?,status='success',mode=?,bank_ref=?,raw_response=?,updated_at=NOW() WHERE txnid=?")
       ->execute([$payuTxnid, $mode, $bankRef, $raw, $txnid]);

    // Grant access
    $db->prepare("UPDATE users SET is_paid=1, paid_at=NOW() WHERE id=?")
       ->execute([$userId]);

    // Send email
    $user = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
    $user->execute([$userId]);
    $user = $user->fetch();
    if ($user) {
        sendPaymentSuccessEmail($user['email'], $user['name'], $txnid, $payment['amount']);
    }

    redirect(SITE_URL . '/payment-result.php?status=success&txnid=' . urlencode($txnid));
} else {
    // Failed
    $errMsg = $post['error_Message'] ?? ($post['field9'] ?? 'Payment failed');
    $raw    = json_encode($post);

    $db->prepare("UPDATE payments SET status='failed',error_msg=?,raw_response=?,updated_at=NOW() WHERE txnid=?")
       ->execute([$errMsg, $raw, $txnid]);

    redirect(SITE_URL . '/payment-result.php?status=failed&msg=' . urlencode($errMsg));
}
