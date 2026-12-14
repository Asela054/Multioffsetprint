<?php

// DB table to use
$table = 'tbl_credit_note';

// Table's primary key
$primaryKey = 'idtbl_credit_note';

$columns = array(
	array( 'db' => '`u`.`idtbl_credit_note`', 'dt' => 'idtbl_credit_note', 'field' => 'idtbl_credit_note' ),
	array( 'db' => '`u`.`creditnoteno`', 'dt' => 'creditnoteno', 'field' => 'creditnoteno' ),
	array( 'db' => '`u`.`date`', 'dt' => 'date', 'field' => 'date' ),
	array( 'db' => '`u`.`subtotal`', 'dt' => 'subtotal', 'field' => 'subtotal' ),
	array( 'db' => '`u`.`vat_amount`', 'dt' => 'vat_amount', 'field' => 'vat_amount' ),
	array( 'db' => '`u`.`nettotal`', 'dt' => 'nettotal', 'field' => 'nettotal' ),
	array( 'db' => '`u`.`approvestatus`', 'dt' => 'approvestatus', 'field' => 'approvestatus' ),
	array( 'db' => '`u`.`checkby`', 'dt' => 'checkby', 'field' => 'checkby' ),
	array( 'db' => '`u`.`status`', 'dt' => 'status', 'field' => 'status' ),
	array( 'db' => '`ua`.`inv_no`', 'dt' => 'inv_no', 'field' => 'inv_no' ),
	array( 'db' => '`ub`.`customer`', 'dt' => 'customer', 'field' => 'customer' ),
	array(
		'db' => "IF(`u`.`approvestatus` > 0, COALESCE(`ue`.`name`, ''), '')",
		'dt' => 'approvedby',
		'field' => 'approvedby',
		'as' => 'approvedby'
	),
	array(
		'db' => "COALESCE(`uf`.`name`, '')",
		'dt' => 'checkedby',
		'field' => 'checkedby',
		'as' => 'checkedby'
	),
	array(
		'db' => "CONCAT(
			CASE 
				WHEN `u`.`approvestatus` = 1 THEN '<i class=\"fas fa-check text-success mr-2\"></i>Approved Credit Note'
				WHEN `u`.`approvestatus` = 2 THEN '<i class=\"fa fa-times text-danger mr-2\"></i>Reject Credit Note'
				ELSE '<i class=\"fa fa-spinner text-warning mr-2\"></i>Pending for Approval'
			END
		)",
		'dt' => 'approvestatus_display',
		'field' => 'approvestatus_display',
		'as' => 'approvestatus_display'
	),
);

// SQL server connection information
require('config.php');
$sql_details = array(
	'user' => $db_username,
	'pass' => $db_password,
	'db'   => $db_name,
	'host' => $db_host
);

require('ssp.customized.class.php' );
$companyID = (int)$_POST['company_id'];

$joinQuery = "FROM `tbl_credit_note` AS `u` 
	LEFT JOIN `tbl_print_invoice` AS `ua` ON (`ua`.`idtbl_print_invoice` = `u`.`tbl_print_invoice_idtbl_print_invoice`) 
	LEFT JOIN `tbl_customer` AS `ub` ON (`ub`.`idtbl_customer` = `ua`.`tbl_customer_idtbl_customer`) 
	LEFT JOIN `tbl_user` AS `ue` ON (`ue`.`idtbl_user` = `u`.`tbl_user_idtbl_user`) 
	LEFT JOIN `tbl_user` AS `uf` ON (`uf`.`idtbl_user` = `u`.`checkby`)";

$extraWhere = "`u`.`status` IN (1,2) AND `u`.`tbl_company_idtbl_company`='$companyID'";

echo json_encode(
	SSP::simple( $_POST, $sql_details, $table, $primaryKey, $columns, $joinQuery, $extraWhere)
);