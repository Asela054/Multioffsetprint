<?php
/**
 * Customerturnoverreportinfo
 * Customer Yearly Turn-Over Report model (CodeIgniter 3)
 *
 * Load:  $this->load->model('Customerturnoverreportinfo');
 * Call:  $data = $this->Customerturnoverreportinfo->CustomerYearlyTurnoverReport();
 *
 * POST params: customer (id), fromdate, todate  (year => fromdate=Y-01-01, todate=Y-12-31)
 * Follows the same conventions as Debtorreportinfo:
 *   - customer table/columns come from getconfigdata('debtor_report')
 *   - company / branch come from $_SESSION
 *   - receipts: tbl_receivable (status=1, poststatus=1 => realized)
 *   - pending PD cheques: tbl_receivable (postdatedstatus=1, poststatus=0)
 */
class Customerturnoverreportinfo extends CI_Model
{
    // Rating thresholds on payment ratio (%) - adjust to the client's policy
    private $ratingBands = [
        ['min' => 90, 'grade' => 'A', 'label' => 'Excellent'],
        ['min' => 75, 'grade' => 'B', 'label' => 'Good'],
        ['min' => 50, 'grade' => 'C', 'label' => 'Average'],
        ['min' => 0,  'grade' => 'D', 'label' => 'Poor'],
    ];

    public function CustomerYearlyTurnoverReport($customer = null, $fromdate = null, $todate = null)
    {
        $customer  = $customer  ?: $this->input->post('recordID');
        $fromdate  = $fromdate  ?: $this->input->post('fromdate');
        $todate    = $todate    ?: $this->input->post('todate');
        $companyID = $_SESSION['company_id'];
        $branchID  = $_SESSION['branch_id'];
        
        if (empty($customer)) {
            return ['status' => false, 'message' => 'Customer is required'];
        }
        if (empty($fromdate) || empty($todate)) {
            // Current financial year: 1 April to 31 March
            $startYear = ((int)date('n') >= 4) ? (int)date('Y') : (int)date('Y') - 1;
            $fromdate  = $startYear . '-04-01';
            $todate    = ($startYear + 1) . '-03-31';
        }

        // ---- Customer master (same config pattern as debtor report) ----
        $configdata = getconfigdata('debtor_report');
        $tablename  = $configdata->row(0)->tbl_name;
        $column1    = $configdata->row(0)->col_name; // id
        $column2    = $configdata->row(1)->col_name; // name
        $column3    = $configdata->row(2)->col_name; // ref no

        $custInfo = $this->db->query(
            "SELECT c.$column1 AS idtbl_customer, c.$column2 AS customer, c.$column3 AS ref_no
             FROM $tablename c WHERE c.$column1 = ? LIMIT 1",
            [(int)$customer]
        )->row();

        if (empty($custInfo)) {
            return ['status' => false, 'message' => 'Customer not found'];
        }

        // ---- 1. Turn-over (customer + all customers, same period) ----
        $turnover = $this->db->query(
            "SELECT
                COALESCE(SUM(CASE WHEN s.tbl_customer_idtbl_customer = ? THEN s.invamount END), 0) AS customer_turnover,
                COALESCE(SUM(s.invamount), 0) AS total_turnover,
                COUNT(DISTINCT CASE WHEN s.tbl_customer_idtbl_customer = ? THEN s.invno END) AS invoice_count
             FROM tbl_sales_info s
             WHERE s.status = 1 AND s.poststatus = 1
               AND s.invdate BETWEEN ? AND ?
               AND s.tbl_company_idtbl_company = ?
               AND s.tbl_company_branch_idtbl_company_branch = ?",
            [(int)$customer, (int)$customer, $fromdate, $todate, $companyID, $branchID]
        )->row();
        
        $customerTurnover = (float)$turnover->customer_turnover;
        $totalTurnover    = (float)$turnover->total_turnover;
        $turnoverPct      = $totalTurnover > 0 ? round(($customerTurnover / $totalTurnover) * 100, 2) : 0;

        // Monthly invoiced amount (1..12 => amount)
        $monthlyTurnover = array_fill(1, 12, 0.0);
        $rows = $this->db->query(
            "SELECT MONTH(s.invdate) AS m, SUM(s.invamount) AS amt
             FROM tbl_sales_info s
             WHERE s.tbl_customer_idtbl_customer = ? AND s.status = 1 AND s.poststatus = 1
               AND s.invdate BETWEEN ? AND ?
               AND s.tbl_company_idtbl_company = ?
               AND s.tbl_company_branch_idtbl_company_branch = ?
             GROUP BY MONTH(s.invdate)",
            [(int)$customer, $fromdate, $todate, $companyID, $branchID]
        )->result();
        foreach ($rows as $r) {
            $monthlyTurnover[(int)$r->m] = (float)$r->amt;
        }
        
        // ---- 2. Payments in the period: cash / cheque / PD cheque ----
        // cash       : realized, no cheque no
        // cheque     : realized, cheque no present, not post-dated
        // pd_realized: realized, post-dated cheque that has been banked/posted
        // pd_pending: post-dated cheque not yet posted (poststatus = 0)
        $pay = $this->db->query(
            "SELECT
                COALESCE(SUM(CASE WHEN r.poststatus = 1 AND COALESCE(r.chequeno,'') = '' THEN r.amount END), 0) AS cash,
                COALESCE(SUM(CASE WHEN r.poststatus = 1 AND COALESCE(r.chequeno,'') <> '' AND COALESCE(r.postdatedstatus,0) = 0 THEN r.amount END), 0) AS cheque,
                COALESCE(SUM(CASE WHEN r.poststatus = 1 AND COALESCE(r.postdatedstatus,0) = 1 THEN r.amount END), 0) AS pd_realized,
                COALESCE(SUM(CASE WHEN r.poststatus = 0 AND COALESCE(r.postdatedstatus,0) = 1 THEN r.amount END), 0) AS pd_pending
             FROM tbl_receivable r
             WHERE r.payer = ? AND r.status = 1
               AND r.recdate BETWEEN ? AND ?
               AND r.tbl_company_idtbl_company = ?
               AND r.tbl_company_branch_idtbl_company_branch = ?",
            [(int)$customer, $fromdate, $todate, $companyID, $branchID]
        )->row();
        
        $cash       = (float)$pay->cash;
        $cheque     = (float)$pay->cheque;
        $pdRealized = (float)$pay->pd_realized;
        $pdPending  = (float)$pay->pd_pending;
        $totalPaid  = $cash + $cheque + $pdRealized;

        $paymentRatio   = $customerTurnover > 0 ? round(($totalPaid / $customerTurnover) * 100, 2) : 0;
        $paymentRatioPD = $customerTurnover > 0 ? round((($totalPaid + $pdPending) / $customerTurnover) * 100, 2) : 0;

        // ---- 3. Outstanding as of todate (all invoices - all realized receipts) ----
        $bal = $this->db->query(
            "SELECT
                (SELECT COALESCE(SUM(s.invamount), 0) FROM tbl_sales_info s
                  WHERE s.tbl_customer_idtbl_customer = ? AND s.status = 1 AND s.poststatus = 1
                    AND s.invdate <= ?
                    AND s.tbl_company_idtbl_company = ? AND s.tbl_company_branch_idtbl_company_branch = ?)
                -
                (SELECT COALESCE(SUM(r.amount), 0) FROM tbl_receivable r
                  WHERE r.payer = ? AND r.status = 1 AND r.poststatus = 1
                    AND r.recdate <= ?
                    AND r.tbl_company_idtbl_company = ? AND r.tbl_company_branch_idtbl_company_branch = ?)
                AS outstanding",
            [(int)$customer, $todate, $companyID, $branchID,
             (int)$customer, $todate, $companyID, $branchID]
        )->row();
        $outstanding = (float)$bal->outstanding;
        
        // ---- 4. Pending post-dated cheque list (current state, not date limited) ----
        $pdList = $this->db->query(
            "SELECT r.receiptno, r.amount, r.chequedate, r.chequeno, r.narration
             FROM tbl_receivable r
             WHERE r.payer = ? AND r.status = 1
               AND r.postdatedstatus = 1 AND r.poststatus = 0
               AND r.tbl_company_idtbl_company = ?
               AND r.tbl_company_branch_idtbl_company_branch = ?
             ORDER BY r.chequedate ASC",
            [(int)$customer, $companyID, $branchID]
        )->result();
        
        // ---- 5. Orders (customer inquiry / PO) yearly + monthly ----
        $monthlyOrders = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyOrders[$m] = ['count' => 0, 'value' => 0.0];
        }
        $ordRows = $this->db->query(
            "SELECT MONTH(ci.`date`) AS m,
                    COUNT(DISTINCT ci.idtbl_customerinquiry) AS order_count,
                    COALESCE(SUM(cd.qty * cd.unitprice), 0) AS order_value
             FROM tbl_customerinquiry ci
             LEFT JOIN tbl_customerinquiry_detail cd
                    ON cd.tbl_customerinquiry_idtbl_customerinquiry = ci.idtbl_customerinquiry
                   AND cd.status = 1
             WHERE ci.tbl_customer_idtbl_customer = ? AND ci.status = 1
               AND ci.`date` BETWEEN ? AND ?
               AND ci.tbl_company_idtbl_company = ?
               AND ci.tbl_company_branch_idtbl_company_branch = ?
             GROUP BY MONTH(ci.`date`)",
            [(int)$customer, $fromdate, $todate, $companyID, $branchID]
        )->result();
        
        $yearOrderCount = 0;
        $yearOrderValue = 0.0;
        foreach ($ordRows as $o) {
            $monthlyOrders[(int)$o->m] = ['count' => (int)$o->order_count, 'value' => (float)$o->order_value];
            $yearOrderCount += (int)$o->order_count;
            $yearOrderValue += (float)$o->order_value;
        }

        // ---- 6. Rating ----
        $rating = $this->getRating($paymentRatio, $customerTurnover);

        return [
            'status'   => true,
            'customer' => $custInfo,
            'period'   => ['from' => $fromdate, 'to' => $todate],
            'turnover' => [
                'amount'        => $customerTurnover,
                'percentage'    => $turnoverPct,
                'all_customers' => $totalTurnover,
                'invoice_count' => (int)$turnover->invoice_count,
                'monthly'       => $monthlyTurnover,
            ],
            'payments' => [
                'cash'                  => $cash,
                'cheque'                => $cheque,
                'pd_realized'           => $pdRealized,
                'pd_pending'            => $pdPending,
                'total_received'        => $totalPaid,
                'payment_ratio'         => $paymentRatio,
                'payment_ratio_with_pd' => $paymentRatioPD,
            ],
            'outstanding' => [
                'as_of'            => $todate,
                'balance'          => $outstanding,
                'pd_pending'       => $pdPending,
                'after_pd_cheques' => $outstanding - $pdPending,
            ],
            'pd_cheques' => $pdList,
            'orders' => [
                'yearly'  => ['count' => $yearOrderCount, 'value' => $yearOrderValue],
                'monthly' => $monthlyOrders,
            ],
            'rating' => $rating,
        ];
    }

    private function getRating($paymentRatio, $turnover)
    {
        if ($turnover <= 0) {
            return ['grade' => '-', 'label' => 'No turn-over'];
        }
        foreach ($this->ratingBands as $band) {
            if ($paymentRatio >= $band['min']) {
                return ['grade' => $band['grade'], 'label' => $band['label']];
            }
        }
        return ['grade' => 'D', 'label' => 'Poor'];
    }
}
