<?php

/*
 * DataTables server-side processing script for Purchase Orders.
 * See http://datatables.net/usage/server-side for details.
 *
 * @license MIT - http://datatables.net/license_mit
 */

// DB table to use
$table = 'tbl_print_porder';

// Table's primary key
$primaryKey = 'idtbl_print_porder';

// Columns sent back to DataTables.
// `db`    = column/expression in the database
// `dt`    = DataTables column identifier (matches "data" in the JS columns array)
$columns = array(
	array( 'db' => '`u`.`idtbl_print_porder`', 'dt' => 'idtbl_print_porder', 'field' => 'idtbl_print_porder' ),
	array( 'db' => '`u`.`orderdate`', 'dt' => 'orderdate', 'field' => 'orderdate' ),
	array( 'db' => '`u`.`tbl_print_porder_req_idtbl_print_porder_req`', 'dt' => 'tbl_print_porder_req_idtbl_print_porder_req', 'field' => 'tbl_print_porder_req_idtbl_print_porder_req' ),

	// NEW: PO Request number
	array( 'db' => '`ud`.`porder_req_no`', 'dt' => 'porder_req_no', 'field' => 'porder_req_no' ),

	array( 'db' => '`u`.`nettotal`', 'dt' => 'nettotal', 'field' => 'nettotal' ),
	array( 'db' => '`u`.`confirmstatus`', 'dt' => 'confirmstatus', 'field' => 'confirmstatus' ),
	array( 'db' => '`u`.`grnconfirm`', 'dt' => 'grnconfirm', 'field' => 'grnconfirm' ),
	array( 'db' => '`u`.`porder_no`', 'dt' => 'porder_no', 'field' => 'porder_no' ),
	array( 'db' => '`u`.`tbl_material_group_idtbl_material_group`', 'dt' => 'tbl_material_group_idtbl_material_group', 'field' => 'tbl_material_group_idtbl_material_group' ),
	array( 'db' => '`ua`.`suppliername`', 'dt' => 'suppliername', 'field' => 'suppliername' ),
	array( 'db' => '`uc`.`group`', 'dt' => 'group', 'field' => 'group' ),
	array( 'db' => '`u`.`status`', 'dt' => 'status', 'field' => 'status' ),
	array( 'db' => '`u`.`check_by`', 'dt' => 'check_by', 'field' => 'check_by' ),
	array( 'db' => '`u`.`updateuser`', 'dt' => 'updateuser', 'field' => 'updateuser' ),
	array( 'db' => '`ue`.`name`', 'dt' => 'name', 'field' => 'name' ),
	array( 'db' => '`uf`.`contact_person`', 'dt' => 'contact_person', 'field' => 'contact_person' ),
	array(
		'db' => "CONCAT(
			CASE 
				WHEN `u`.`confirmstatus` = 1 THEN '<i class=\"fas fa-check text-success mr-2\"></i>Confirm PO'
				WHEN `u`.`confirmstatus` = 2 THEN '<i class=\"fa fa-times text-danger mr-2\"></i>Reject PO'
				ELSE '<i class=\"fa fa-spinner text-warning mr-2\"></i>Pending PO for Approval'
			END
		)",
		'dt' => 'confirmstatus_display',
		'field' => 'confirmstatus_display',
		'as' => 'confirmstatus_display'
	),
	array(
		'db' => "CONCAT(
			CASE 
				WHEN `u`.`grnconfirm` = 1 THEN '<i class=\"fas fa-check text-success mr-2\"></i>GRN Issued'
				ELSE '<i class=\"fa fa-spinner text-danger mr-2\"></i>Pending GRN for Approval'
			END
		)",
		'dt' => 'grnconfirm_display',
		'field' => 'grnconfirm_display',
		'as' => 'grnconfirm_display'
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

// Cast to int to prevent SQL injection through the POST value
$companyID = intval($_POST['company_id']);

$joinQuery = "FROM `tbl_print_porder` AS `u`
	LEFT JOIN `tbl_supplier` AS `ua` ON (`ua`.`idtbl_supplier` = `u`.`tbl_supplier_idtbl_supplier`)
	LEFT JOIN `tbl_material_group` AS `uc` ON (`uc`.`idtbl_material_group` = `u`.`tbl_material_group_idtbl_material_group`)
	LEFT JOIN `tbl_print_porder_req` AS `ud` ON (`ud`.`idtbl_print_porder_req` = `u`.`tbl_print_porder_req_idtbl_print_porder_req`)
	LEFT JOIN `tbl_user` AS `ue` ON (`ue`.`idtbl_user` = `u`.`approve_by`)
	LEFT JOIN `tbl_po_contact_person` AS `uf` ON (`uf`.`idtbl_po_contact_person` = `u`.`idtbl_po_contact_person`)";

$extraWhere = "`u`.`status` IN (1,2) AND `u`.`tbl_company_idtbl_company`='$companyID'";

echo json_encode(
	SSP::simple($_POST, $sql_details, $table, $primaryKey, $columns, $joinQuery, $extraWhere)
);