<?php
// Expects $data = result of Customerturnoverreportinfo->CustomerYearlyTurnoverReport()
if (empty($data['status'])) {
    echo '<div class="alert alert-warning mb-0">' . htmlspecialchars($data['message'] ?? 'No data found') . '</div>';
    return;
}
$n = function ($v) { return number_format((float)$v, 2); };
$months = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
           7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'];
$t = $data['turnover'];
$p = $data['payments'];
$o = $data['outstanding'];
$r = $data['rating'];
$gradeClass = ['A' => 'success', 'B' => 'primary', 'C' => 'warning', 'D' => 'danger'][$r['grade']] ?? 'secondary';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h5 class="mb-0"><?php echo htmlspecialchars($data['customer']->customer); ?></h5>
        <small class="text-muted">
            <?php echo htmlspecialchars($data['customer']->ref_no); ?> |
            <?php echo $data['period']['from']; ?> to <?php echo $data['period']['to']; ?>
        </small>
    </div>
    <div class="text-center">
        <span class="badge badge-<?php echo $gradeClass; ?>" style="font-size:1.4rem;"><?php echo $r['grade']; ?></span><br>
        <small><?php echo $r['label']; ?></small>
    </div>
</div>

<table class="table table-bordered table-sm small">
    <tr>
        <th width="35%">Turn-Over Amount</th>
        <td class="text-right"><?php echo $n($t['amount']); ?></td>
        <th width="25%">Turn-Over %</th>
        <td class="text-right"><?php echo $t['percentage']; ?> %</td>
    </tr>
    <tr>
        <th>Invoices</th>
        <td class="text-right"><?php echo $t['invoice_count']; ?></td>
        <th>Payment Ratio</th>
        <td class="text-right"><?php echo $p['payment_ratio']; ?> %</td>
    </tr>
</table>

<h6>Payments</h6>
<table class="table table-bordered table-sm small">
    <tr><th>Cash</th><td class="text-right"><?php echo $n($p['cash']); ?></td></tr>
    <tr><th>Cheque</th><td class="text-right"><?php echo $n($p['cheque']); ?></td></tr>
    <tr><th>PD Cheque (Realized)</th><td class="text-right"><?php echo $n($p['pd_realized']); ?></td></tr>
    <tr class="table-light"><th>Total Received</th><th class="text-right"><?php echo $n($p['total_received']); ?></th></tr>
    <tr><th>PD Cheque (Pending)</th><td class="text-right"><?php echo $n($p['pd_pending']); ?></td></tr>
</table>

<h6>Outstanding (as of <?php echo $o['as_of']; ?>)</h6>
<table class="table table-bordered table-sm small">
    <tr><th>Outstanding Balance</th><td class="text-right"><?php echo $n($o['balance']); ?></td></tr>
    <tr><th>Less: Pending PD Cheques</th><td class="text-right"><?php echo $n($o['pd_pending']); ?></td></tr>
    <tr class="table-light"><th>Outstanding After PD Cheques</th><th class="text-right"><?php echo $n($o['after_pd_cheques']); ?></th></tr>
</table>

<?php if (!empty($data['pd_cheques'])): ?>
<h6>Pending PD Cheques</h6>
<table class="table table-bordered table-sm small">
    <thead><tr><th>Receipt No</th><th>Cheque No</th><th>Cheque Date</th><th class="text-right">Amount</th></tr></thead>
    <tbody>
    <?php foreach ($data['pd_cheques'] as $pd): ?>
        <tr>
            <td><?php echo htmlspecialchars($pd->receiptno); ?></td>
            <td><?php echo htmlspecialchars($pd->chequeno); ?></td>
            <td><?php echo $pd->chequedate; ?></td>
            <td class="text-right"><?php echo $n($pd->amount); ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<h6>Monthly Orders &amp; Turn-Over</h6>
<div class="table-responsive">
<table class="table table-bordered table-sm small">
    <thead>
        <tr>
            <th>Month</th>
            <th class="text-right">Orders</th>
            <th class="text-right">Order Value</th>
            <th class="text-right">Invoiced</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($months as $m => $label): ?>
        <tr>
            <td><?php echo $label; ?></td>
            <td class="text-right"><?php echo $data['orders']['monthly'][$m]['count']; ?></td>
            <td class="text-right"><?php echo $n($data['orders']['monthly'][$m]['value']); ?></td>
            <td class="text-right"><?php echo $n($t['monthly'][$m]); ?></td>
        </tr>
    <?php endforeach; ?>
        <tr class="table-light">
            <th>Total</th>
            <th class="text-right"><?php echo $data['orders']['yearly']['count']; ?></th>
            <th class="text-right"><?php echo $n($data['orders']['yearly']['value']); ?></th>
            <th class="text-right"><?php echo $n($t['amount']); ?></th>
        </tr>
    </tbody>
</table>
</div>
