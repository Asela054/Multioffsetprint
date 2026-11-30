<?php

$table = 'tbl_print_invoice';
$primaryKey = 'idtbl_print_invoice';


$columns = array(

	array(
		'db'    => 'CASE 
				WHEN DATE(i.date) < "2026-07-01" THEN i.inv_no
				ELSE i.tax_invoice_num
			END',
		'dt'    => 'inv_no',
		'field' => 'inv_no',
		'as'    => 'inv_no'
	),

	array(
		'db'    => 'i.date',
		'dt'    => 'date',
		'field' => 'date'
	),

	array(
		'db'    => 'c.customer',
		'dt'    => 'customer',
		'field' => 'customer'
	),

	// Description (subquery, so no GROUP BY is needed and it stays searchable)
	array(
		'db'    => '(SELECT GROUP_CONCAT(DISTINCT cid2.job SEPARATOR ", ")
				FROM tbl_print_invoicedetail d2
				JOIN tbl_customerinquiry_detail cid2 ON cid2.job_no = d2.job_no
				WHERE d2.tbl_print_invoice_idtbl_print_invoice = i.idtbl_print_invoice)',
		'dt'    => 'description',
		'field' => 'description',
		'as'    => 'description'
	),

	array(
		'db'    => 'i.subtotal',
		'dt'    => 'exclusive',
		'field' => 'exclusive',
		'as'    => 'exclusive'
	),

	array(
		'db'    => 'i.vat_amount',
		'dt'    => 'tax',
		'field' => 'tax',
		'as'    => 'tax'
	),

	array(
		'db'    => 'i.total',
		'dt'    => 'inclusive',
		'field' => 'inclusive',
		'as'    => 'inclusive'
	)

);


require('config.php');

$sql_details = array(
	'user' => $db_username,
	'pass' => $db_password,
	'db'   => $db_name,
	'host' => $db_host
);

require('ssp.customized.class.php');


$conn = new mysqli($db_host, $db_username, $db_password, $db_name);

if ($conn->connect_error) {
	die(json_encode(array('error' => 'Database connection failed')));
}


// company_id passed from the view (read from the CI session)
$companyID = isset($_POST['company_id']) ? $conn->real_escape_string($_POST['company_id']) : 0;


$where = array();

$where[] = "i.status=1";

$where[] = "i.tbl_company_idtbl_company='" . $companyID . "'";


// Customer filter
if (!empty($_POST['customer']) && $_POST['customer'] != 'all') {
	$customer = $conn->real_escape_string($_POST['customer']);
	$where[] = "i.tbl_customer_idtbl_customer='" . $customer . "'";
}


// Date filter
if (!empty($_POST['search_from_date']) && !empty($_POST['search_to_date'])) {
	$fromDate = $conn->real_escape_string($_POST['search_from_date']);
	$toDate   = $conn->real_escape_string($_POST['search_to_date']);
	$where[]  = "i.date BETWEEN '" . $fromDate . "' AND '" . $toDate . "'";
}


// Tax / Non Tax filter
if (isset($_POST['tax']) && $_POST['tax'] != '') {

	if ($_POST['tax'] == "tax") {
		$where[] = "(i.tax_invoice_num IS NOT NULL AND i.tax_invoice_num != '')";
	}

	if ($_POST['tax'] == "non_tax") {
		$where[] = "(i.tax_invoice_num IS NULL OR i.tax_invoice_num = '')";
	}
}




$whereClause = implode(" AND ", $where);


// Only FROM + JOINs here. No WHERE and no GROUP BY.
$joinQuery = "
FROM tbl_print_invoice i
LEFT JOIN tbl_customer c
	ON c.idtbl_customer = i.tbl_customer_idtbl_customer
";


$result = SSP::simple(
	$_POST,
	$sql_details,
	$table,
	$primaryKey,
	$columns,
	$joinQuery,
	$whereClause
);


/* ---------- Totals (same filters + table search box) ---------- */

$totalWhere = $whereClause;

if (isset($_POST['search']['value']) && trim($_POST['search']['value']) !== '') {
	$term = $conn->real_escape_string(trim($_POST['search']['value']));
	$searchParts = array();

	foreach ($columns as $col) {
		$searchParts[] = "(" . $col['db'] . ") LIKE '%" . $term . "%'";
	}

	$totalWhere .= " AND (" . implode(" OR ", $searchParts) . ")";
}

$totals = array('exclusive' => 0, 'tax' => 0, 'inclusive' => 0);

$res = $conn->query("
	SELECT
		SUM(i.subtotal)   AS exclusive,
		SUM(i.vat_amount) AS tax,
		SUM(i.total)      AS inclusive
	FROM tbl_print_invoice i
	LEFT JOIN tbl_customer c
		ON c.idtbl_customer = i.tbl_customer_idtbl_customer
	WHERE $totalWhere
");

if ($res) {
	$row = $res->fetch_assoc();
	$totals = array(
		'exclusive' => (float) $row['exclusive'],
		'tax'       => (float) $row['tax'],
		'inclusive' => (float) $row['inclusive']
	);
}

$conn->close();

$result['totals'] = $totals;

echo json_encode($result);