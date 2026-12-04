<?php

/*
 * DataTables server-side processing for the Job Material Return Report
 */

$table = 'tbl_jobcard_return_material';
$primaryKey = 'idtbl_jobcard_return_material';

$columns = array(

    array(
        'db' => 'u.idtbl_jobcard_return_material',
        'dt' => 'idtbl_jobcard_return_material',
        'field' => 'idtbl_jobcard_return_material'
    ),
    array(
        'db' => 'u.jobcardreturnno',
        'dt' => 'jobcardreturnno',
        'field' => 'jobcardreturnno'
    ),
    array(
        'db' => 'u.returndate',
        'dt' => 'returndate',
        'field' => 'returndate'
    ),
    array(
        'db' => 'uj.jobcardno',
        'dt' => 'jobcardno',
        'field' => 'jobcardno'
    ),
    array(
        'db' => 'uc.customer',
        'dt' => 'customer',
        'field' => 'customer'
    ),
    array(
        'db' => 'uj.date',
        'dt' => 'jobdate',
        'field' => 'jobdate',
        'as' => 'jobdate'
    ),
    array(
        'db' => 'cid.job_no',
        'dt' => 'jobno',
        'field' => 'jobno',
        'as' => 'jobno'
    ),
    array(
        'db' => 'uj.job_description',
        'dt' => 'job_description',
        'field' => 'job_description'
    ),
    array(
        'db' => "CASE
                    WHEN u.sectiontype = 1 THEN 'Material Section'
                    WHEN u.sectiontype = 2 THEN 'Printing Section'
                    WHEN u.sectiontype = 3 THEN 'Coating Section'
                    WHEN u.sectiontype = 4 THEN 'Foiling Section'
                    WHEN u.sectiontype = 5 THEN 'Lamination Section'
                    WHEN u.sectiontype = 6 THEN 'Pasting Section'
                    WHEN u.sectiontype = 7 THEN 'Rimming Section'
                    ELSE ''
                END",
        'dt' => 'sectiontype',
        'field' => 'sectiontype',
        'as' => 'sectiontype'
    ),
    array(
        'db' => 'um.materialinfocode',
        'dt' => 'materialinfocode',
        'field' => 'materialinfocode'
    ),
    array(
        'db' => 'um.materialname',
        'dt' => 'materialname',
        'field' => 'materialname'
    ),
    array(
        'db' => 'u.batchno',
        'dt' => 'batchno',
        'field' => 'batchno'
    ),
    array(
        'db' => 'u.returnqty',
        'dt' => 'returnqty',
        'field' => 'returnqty'
    ),
    array(
        'db' => 'ums.measure_type',
        'dt' => 'uom',
        'field' => 'uom',
        'as' => 'uom'
    ),
    array(
        'db' => 'u.unitprice',
        'dt' => 'unitprice',
        'field' => 'unitprice'
    ),
    array(
        'db' => '(u.returnqty * u.unitprice)',
        'dt' => 'total',
        'field' => 'total',
        'as' => 'total'
    ),
    array(
        // ASSUMPTION: 1 = Approved, anything else = Pending. Adjust to your system.
        'db' => "CASE
                    WHEN u.approvedstatus = 1 THEN 'Approved'
                    ELSE 'Pending'
                END",
        'dt' => 'approvedstatus',
        'field' => 'approvedstatus',
        'as' => 'approvedstatus'
    ),
    array(
        'db' => 'u.status',
        'dt' => 'status',
        'field' => 'status'
    )
);

// SQL server connection information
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

$companyID = isset($_POST['company_id']) ? $conn->real_escape_string($_POST['company_id']) : 0;

$whereConds = array();

// ASSUMPTION: 1 and 2 are valid records, 3 (deleted) is excluded. Adjust if needed.
$whereConds[] = "u.status IN (1, 2)";

// Company filter
$whereConds[] = "uj.tbl_company_idtbl_company = '".$companyID."'";

// Customer filter
$customer = isset($_POST['customer']) ? $conn->real_escape_string($_POST['customer']) : '';
if ($customer !== '' && $customer !== 'all') {
    $whereConds[] = "uj.tbl_customer_idtbl_customer = '$customer'";
}

// Date filter
if (!empty($_POST['search_from_date']) && !empty($_POST['search_to_date'])) {
    $from = $conn->real_escape_string($_POST['search_from_date']);
    $to   = $conn->real_escape_string($_POST['search_to_date']);
    $whereConds[] = "DATE(u.returndate) BETWEEN '$from' AND '$to'";
}

// Job filter
if (!empty($_POST['job'])) {
    $job = $conn->real_escape_string($_POST['job']);
    $whereConds[] = "cid.job_no LIKE '%$job%'";
}

$conn->close();

$extraWhere = implode(' AND ', $whereConds);

$joinQuery = "
    FROM tbl_jobcard_return_material AS u

    /* Job Card */
    LEFT JOIN tbl_jobcard AS uj
        ON uj.idtbl_jobcard = u.tbl_jobcard_idtbl_jobcard

    /* Customer */
    LEFT JOIN tbl_customer AS uc
        ON uc.idtbl_customer = uj.tbl_customer_idtbl_customer

    /* Customer Inquiry Detail (job no) */
    LEFT JOIN tbl_customerinquiry_detail AS cid
        ON cid.tbl_customerinquiry_idtbl_customerinquiry =
           uj.tbl_customerinquiry_idtbl_customerinquiry

    /* Material */
    LEFT JOIN tbl_print_material_info AS um
        ON um.idtbl_print_material_info =
           u.tbl_print_material_info_idtbl_print_material_info

    /* Measurement / UOM */
    LEFT JOIN tbl_measurements AS ums
        ON ums.idtbl_mesurements = um.tbl_measurements_idtbl_measurements
";

echo json_encode(
    SSP::simple($_POST, $sql_details, $table, $primaryKey, $columns, $joinQuery, $extraWhere)
);