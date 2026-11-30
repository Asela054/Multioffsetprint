<?php

error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);

header('Content-Type: application/json');

require('config.php');

$conn = new mysqli($db_host, $db_username, $db_password, $db_name);

if ($conn->connect_error) {
	die(json_encode(array('error' => 'Database connection failed')));
}

$conn->set_charset('utf8');

// Allow long batch lists in GROUP_CONCAT (default is 1024 characters)
$conn->query("SET SESSION group_concat_max_len = 100000");


// company_id passed from the view (read from the CI session)
$companyID = isset($_POST['company_id']) ? $conn->real_escape_string($_POST['company_id']) : 0;


/* ---------- Filters (applied to the raw stock rows before grouping) ---------- */

$where = array();

$where[] = "s.status=1";
$where[] = "mi.status=1";
$where[] = "s.qty > 0";
$where[] = "s.tbl_company_idtbl_company='" . $companyID . "'";

if (!empty($_POST['group']) && $_POST['group'] !== 'all') {
	$group = $conn->real_escape_string($_POST['group']);
	$where[] = "mi.tbl_material_group_idtbl_material_group='" . $group . "'";
}

if (!empty($_POST['date_from'])) {
	$dateFrom = $conn->real_escape_string($_POST['date_from']);
	$where[] = "s.grndate >= '" . $dateFrom . "'";
}

if (!empty($_POST['date_to'])) {
	$dateTo = $conn->real_escape_string($_POST['date_to']);
	$where[] = "s.grndate <= '" . $dateTo . "'";
}

if (!empty($_POST['product_search'])) {
	$search = $conn->real_escape_string($_POST['product_search']);
	$where[] = "(mi.materialname LIKE '%$search%' OR mi.materialinfocode LIKE '%$search%' OR s.batchno LIKE '%$search%')";
}

$innerWhere = implode(" AND ", $where);


/* ---------- Grouped stock: one row per product + UOM ---------- */

$groupedSql = "
	SELECT
		mi.idtbl_print_material_info AS material_id,
		mi.materialinfocode AS code,
		mi.materialname AS product_name,
		mg.`group` AS category,
		GROUP_CONCAT(DISTINCT s.batchno ORDER BY s.batchno SEPARATOR ', ') AS batch,
		SUM(s.qty) AS qty,
		mt.measure_type AS uom
	FROM tbl_print_stock s
	LEFT JOIN tbl_print_material_info mi
		ON mi.idtbl_print_material_info = s.tbl_print_material_info_idtbl_print_material_info
	LEFT JOIN tbl_material_group mg
		ON mg.idtbl_material_group = mi.tbl_material_group_idtbl_material_group
	LEFT JOIN tbl_measurements mt
		ON mt.idtbl_mesurements = s.measure_type_id
	WHERE $innerWhere
	GROUP BY mi.idtbl_print_material_info, mt.idtbl_mesurements
";


/* ---------- DataTables parameters ---------- */

$draw   = isset($_POST['draw']) ? (int) $_POST['draw'] : 1;
$start  = isset($_POST['start']) ? max(0, (int) $_POST['start']) : 0;
$length = isset($_POST['length']) ? (int) $_POST['length'] : 10;

// Table search box
$tableSearch = '';
if (isset($_POST['search']) && is_array($_POST['search'])) {
	$tableSearch = trim($_POST['search']['value']);
}

$searchSql = '';
if ($tableSearch !== '') {
	$ts = $conn->real_escape_string($tableSearch);
	$searchSql = " WHERE (t.code LIKE '%$ts%' OR t.product_name LIKE '%$ts%' OR t.category LIKE '%$ts%' OR t.batch LIKE '%$ts%' OR t.uom LIKE '%$ts%')";
}

// Ordering (whitelisted columns, index matches the view's columns)
$orderColumns = array('t.code', 't.product_name', 't.category', 't.batch', 't.qty', 't.uom');
$orderSql = ' ORDER BY t.product_name ASC';

if (isset($_POST['order'][0]['column']) && isset($orderColumns[(int) $_POST['order'][0]['column']])) {
	$col = $orderColumns[(int) $_POST['order'][0]['column']];
	$dir = (isset($_POST['order'][0]['dir']) && strtolower($_POST['order'][0]['dir']) === 'desc') ? 'DESC' : 'ASC';
	$orderSql = " ORDER BY $col $dir";
}

$limitSql = ($length > 0) ? " LIMIT $start, $length" : '';


/* ---------- Counts ---------- */

$recordsTotal = 0;
$res = $conn->query("SELECT COUNT(*) AS c FROM ($groupedSql) AS t");
if ($res) {
	$recordsTotal = (int) $res->fetch_assoc()['c'];
}

$recordsFiltered = $recordsTotal;
if ($searchSql !== '') {
	$res = $conn->query("SELECT COUNT(*) AS c FROM ($groupedSql) AS t $searchSql");
	if ($res) {
		$recordsFiltered = (int) $res->fetch_assoc()['c'];
	}
}


/* ---------- Data ---------- */

$data = array();

$res = $conn->query("SELECT t.* FROM ($groupedSql) AS t $searchSql $orderSql $limitSql");

if ($res) {
	while ($row = $res->fetch_assoc()) {
		$row['qty'] = (float) $row['qty'];
		$data[] = $row;
	}
} else {
	echo json_encode(array(
		'draw' => $draw,
		'recordsTotal' => 0,
		'recordsFiltered' => 0,
		'data' => array(),
		'error' => $conn->error
	));
	$conn->close();
	exit;
}

$conn->close();

echo json_encode(array(
	'draw' => $draw,
	'recordsTotal' => $recordsTotal,
	'recordsFiltered' => $recordsFiltered,
	'data' => $data
));