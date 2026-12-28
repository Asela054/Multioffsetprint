<?php class Goodreceivereturninfo extends CI_Model {

public function Getsupplier() {
	$companyID = $_SESSION['company_id'];

    $this->db->select('`idtbl_supplier`, `suppliername`');
    $this->db->from('tbl_supplier');
    $this->db->where('status', 1);
	$this->db->where('tbl_company_idtbl_company', $companyID);

    return $this->db->get();
}

/**
 * GRN numbers for the Select2 picker (server-side search).
 * Returns at most 5 rows, filtered by the typed term.
 */
public function Getgrnaccsupllier() {
	$recordID  = $this->input->post('recordID');
	$term      = trim((string)$this->input->post('term'));
	$companyID = $_SESSION['company_id'];
	$branchID  = $_SESSION['branch_id'];

	// no supplier selected -> nothing to list
	if (empty($recordID)) {
		echo json_encode(array());
		return;
	}

	$this->db->select('idtbl_print_grn, grn_no');
	$this->db->from('tbl_print_grn');
	$this->db->where('status', 1);
	$this->db->where('approvestatus', 1);
	$this->db->where('tbl_supplier_idtbl_supplier', $recordID);
	$this->db->where('tbl_company_idtbl_company', $companyID);
	$this->db->where('tbl_company_branch_idtbl_company_branch', $branchID);

	if ($term !== '') {
		$this->db->like('grn_no', $term);
	}

	$this->db->order_by('idtbl_print_grn', 'DESC');
	$this->db->limit(5);

	$list = array();
	foreach ($this->db->get()->result() as $row) {
		$list[] = array('id' => $row->idtbl_print_grn, 'text' => $row->grn_no);
	}

	echo json_encode($list);
}

public function Getmeasuretype() {
    $this->db->select('`idtbl_mesurements`, `measure_type`');
    $this->db->from('tbl_measurements');
    $this->db->where('status', 1);

    return $this->db->get();
}

public function Getordertype() {
	$this->db->select('`idtbl_material_group`, `group`');
	$this->db->from('tbl_material_group');
	$this->db->where('status', 1);


	return $respond=$this->db->get();
}

/**
 * True when the GRN's type (material group) name contains "service".
 */
private function _isServiceGrn($grnID) {
	$this->db->select('g.`group`');
	$this->db->from('tbl_print_grn AS p');
	$this->db->join('tbl_material_group AS g', 'g.idtbl_material_group = p.grntype', 'left');
	$this->db->where('p.idtbl_print_grn', $grnID);
	$res = $this->db->get();

	if ($res->num_rows() > 0 && !empty($res->row(0)->group)) {
		return (stripos($res->row(0)->group, 'service') !== false);
	}

	return false;
}

public function Getordertypesetgrn(){
	$recordID = $this->input->post('recordID');

	$this->db->select('grntype, batchno');
	$this->db->from('tbl_print_grn');
	$this->db->where('status', 1);
	$this->db->where('idtbl_print_grn', $recordID);

	$respond = $this->db->get();

	$obj = new stdClass();
	$obj->grnType   = $respond->num_rows() > 0 ? $respond->row(0)->grntype : '';
	$obj->batchNo   = $respond->num_rows() > 0 ? $respond->row(0)->batchno : '';
	$obj->isService = $this->_isServiceGrn($recordID) ? 1 : 0;

	echo json_encode($obj);
}

/**
 * Products on a GRN always live in tbl_print_material_info, referenced from
 * tbl_print_grndetail via tbl_print_material_info_idtbl_print_material_info
 * — regardless of GRN type (Spare Part / Material / Machine).
 *
 * For a Service GRN the label shown is the GRN line's comment instead of the
 * material name (falls back to the material name if the comment is empty).
 */
public function Getproducts(){
	$grnNo = $this->input->post('grnNo');

	$isService = $this->_isServiceGrn($grnNo);

	if ($isService) {
		$this->db->select("ua.idtbl_print_material_info AS id, IF(u.comment IS NULL OR u.comment = '', ua.materialname, u.comment) AS name", FALSE);
	} else {
		$this->db->select('ua.idtbl_print_material_info AS id, ua.materialname AS name');
	}
	$this->db->from('tbl_print_grndetail AS u');
	$this->db->join('tbl_print_material_info AS ua', 'ua.idtbl_print_material_info = u.tbl_print_material_info_idtbl_print_material_info', 'left');
	$this->db->where('u.tbl_print_grn_idtbl_print_grn', $grnNo);
	$this->db->where('u.status', 1);

	$respond = $this->db->get()->result();

	echo json_encode($respond);
}

public function Getproductdetails(){
	$productID = $this->input->post('productID');
	$batchNo   = $this->input->post('batchNo');
	$grnNo     = $this->input->post('grnNo');

	$this->db->select('qty, unitprice, tbl_measurements_idtbl_mesurements AS measure_id');
	$this->db->from('tbl_print_grndetail');
	$this->db->where('tbl_print_material_info_idtbl_print_material_info', $productID);
	$this->db->where('tbl_print_grn_idtbl_print_grn', $grnNo);
	$this->db->where('status', 1);
	$respondgrn = $this->db->get();

	$this->db->select('qty, measure_type_id, unitprice');
	$this->db->from('tbl_print_stock');
	$this->db->where('tbl_print_material_info_idtbl_print_material_info', $productID);
	$this->db->where('batchno', $batchNo);
	$this->db->where('status', 1);
	$respondstock = $this->db->get();

	$stockPrice   = $respondstock->num_rows() > 0 ? $respondstock->row(0)->unitprice : 0;
	$grnPrice     = $respondgrn->num_rows()   > 0 ? $respondgrn->row(0)->unitprice   : 0;
	$stockMeasure = $respondstock->num_rows() > 0 ? $respondstock->row(0)->measure_type_id : 0;
	$grnMeasure   = $respondgrn->num_rows()   > 0 ? $respondgrn->row(0)->measure_id        : '';

	$obj = new stdClass();
	$obj->orderedQty  = $respondgrn->num_rows()   > 0 ? $respondgrn->row(0)->qty   : 0;
	$obj->stockQty    = $respondstock->num_rows() > 0 ? $respondstock->row(0)->qty : 0;
	// stock UOM first (normal types), GRN line UOM as fallback (services)
	$obj->measureType = $stockMeasure > 0 ? $stockMeasure : $grnMeasure;
	$obj->unitPrice   = $stockPrice > 0 ? $stockPrice : $grnPrice;

	echo json_encode($obj);
}

private function _getVatRate($grnID) {
	$companyID = $_SESSION['company_id'];

	if (!in_array((int)$companyID, array(1, 2), true) || empty($grnID)) {
		return 0;
	}

	// non-VAT GRN -> no VAT on its return
	$this->db->select('vatamount');
	$this->db->from('tbl_print_grn');
	$this->db->where('idtbl_print_grn', $grnID);
	$grn = $this->db->get();

	if ($grn->num_rows() == 0 || (float)$grn->row(0)->vatamount <= 0) {
		return 0;
	}

	$vat   = 18;
	$today = date('Y-m-d');

	$this->db->select('percentage');
	$this->db->from('tbl_tax_control');
	$this->db->where('status', 1);
	$this->db->where('effective_from <=', $today);
	$this->db->group_start();
		$this->db->where('effective_to >=', $today);
		$this->db->or_where('effective_to IS NULL', null, false);
	$this->db->group_end();
	$this->db->order_by('effective_from', 'DESC');
	$this->db->limit(1);
	$res = $this->db->get();

	if ($res->num_rows() > 0) {
		$vat = (float)$res->row(0)->percentage;
	}

	return $vat;
}

public function Getvat() {
	echo json_encode(array('vat' => $this->_getVatRate($this->input->post('grnNo'))));
}

public function Goodreceivereturninsertupdate() {
    $this->db->trans_begin();

    $userID    = $_SESSION['userid'];
    $companyID = $_SESSION['company_id'];
    $branchID  = $_SESSION['branch_id'];

    $tableData = $this->input->post('tableData');

	$supplier     = $this->input->post('supplier');
	$grnNo        = $this->input->post('grnNo');
	$grnType      = $this->input->post('grnType'); // now an idtbl_material_group value
	$batchNo      = $this->input->post('batchNo');
	$discount     = $this->input->post('discount');
	$subTotal     = $this->input->post('subTotal');
	$remark       = $this->input->post('remark');
	$returnDate   = $this->input->post('returnDate');

	// fall back to today if the date is missing
	if (empty($returnDate)) {
		$returnDate = date('Y-m-d');
	}

	// ---- Return note number: same format as the credit note number, only the prefix differs ----
	// Prefix = GRR + 2 digit financial year (financial year starts in April), e.g. GRR25
	$calendarYear = date("Y", strtotime($returnDate));
	$month        = date("m", strtotime($returnDate));
	if ($month >= 1 && $month <= 3) {
		$financialYear = $calendarYear - 1;
	} else {
		$financialYear = $calendarYear;
	}

	$financialYear = substr($financialYear, -2);
	$returnNoteNo  = tr_batch_num('GRR' . $financialYear, $branchID);
	$returnNoteNo  = preg_replace('/^(.{5})000/', '$1', $returnNoteNo);

	// VAT is decided on the server (company_id 1 and 2 only) - the browser value is ignored
	$vat = $this->_getVatRate($grnNo);
	$subTotal     = (float)$subTotal;
	$vatAmount    = round(($subTotal / 100) * $vat, 2);
	$totalPayment = round($subTotal + $vatAmount, 2);

    $updatedatetime = date('Y-m-d H:i:s');

    $data = array(
        'returnnoteno' => $returnNoteNo,
        'grnreturndate' => $returnDate,
        'batchno'      => $batchNo,
        'grn_no'       => $grnNo,
        'grn_type'     => $grnType,
        'discount'     => $discount,
        'subtotal'     => $subTotal,
        'vat'          => $vat,
        'vatamount'    => $vatAmount,
		'tbl_company_idtbl_company'                => $companyID,
		'tbl_company_branch_idtbl_company_branch'  => $branchID,
        'totalpayment' => $totalPayment,
        'remark'       => $remark,
        'approvestatus'=> '0',
        'status'       => '1',
        'insertdatetime'=> $updatedatetime,
        'tbl_user_idtbl_user'          => $userID,
        'tbl_supplier_idtbl_supplier'  => $supplier
	);

    $this->db->insert('tbl_print_grn_return', $data);

    $grnReturnID = $this->db->insert_id();

	foreach($tableData as $rowtabledata) {
		$product           = $rowtabledata['col_2'];
		$orderedQty        = $rowtabledata['col_3'];
		$availableStockQty = $rowtabledata['col_4'];
		$returnQty         = $rowtabledata['col_5'];
		$unitPrice         = $rowtabledata['col_6'];
		$uom               = $rowtabledata['col_8'];
		$unitDiscount      = $rowtabledata['col_9'];
		$comment           = $rowtabledata['col_10'];
		$total             = $rowtabledata['col_12'];

        $data = array(
            'ordered_qty'        => $orderedQty,
            'avalible_stock_qty' => $availableStockQty,
            'return_qty'         => $returnQty,
            'measure_type_id'    => $uom,
            'unit_price'         => $unitPrice,
            'unit_discount'      => $unitDiscount,
            'comment'            => $comment,
            'total'              => $total,
            'status'             => '1',
            'insertdatetime'     => $updatedatetime,
            // products always come from tbl_print_material_info (see Getproducts above)
            'tbl_print_material_info_idtbl_print_material_info' => $product,
            'tbl_material_group_idtbl_material_group' => $grnType,
            'tbl_user_idtbl_user'            => $userID,
            'tbl_print_grn_idtbl_print_grn'  => $grnNo,
            'tbl_print_grn_return_idtbl_print_grn_return' => $grnReturnID
        );

		$this->db->insert('tbl_print_grn_return_detail', $data);
	}

    if ($this->db->trans_status() === TRUE) {
        $this->db->trans_commit();

        $actionObj = new stdClass();
        $actionObj->icon    = 'fas fa-save';
        $actionObj->title   = '';
        $actionObj->message = 'Record Added Successfully';
        $actionObj->url     = '';
        $actionObj->target  = '_blank';
        $actionObj->type    = 'success';

        $obj = new stdClass();
        $obj->status = 1;
        $obj->action = json_encode($actionObj);

        echo json_encode($obj);
    } else {
        $this->db->trans_rollback();

        $actionObj = new stdClass();
        $actionObj->icon    = 'fas fa-exclamation-triangle';
        $actionObj->title   = '';
        $actionObj->message = 'Record Error';
        $actionObj->url     = '';
        $actionObj->target  = '_blank';
        $actionObj->type    = 'danger';

        $obj = new stdClass();
        $obj->status = 0;
        $obj->action = json_encode($actionObj);

        echo json_encode($obj);
    }
}

public function Goodreceivereturnview() {
    $recordID = $this->input->post('recordID');

	$this->db->select('u.*, ua.suppliername AS suppliername');
	$this->db->from('tbl_print_grn_return AS u');
	$this->db->join('tbl_supplier AS ua', 'ua.idtbl_supplier = u.tbl_supplier_idtbl_supplier', 'left');
	$this->db->where('u.idtbl_print_grn_return', $recordID);
	$this->db->where('u.status', 1);

	$respond = $this->db->get();

	$this->db->select('u.*, ua.materialname, ua.materialinfocode, ud.measure_type');
	$this->db->from('tbl_print_grn_return_detail AS u');
	$this->db->join('tbl_print_material_info AS ua', 'ua.idtbl_print_material_info = u.tbl_print_material_info_idtbl_print_material_info', 'left');
	$this->db->join('tbl_measurements AS ud', 'ud.idtbl_mesurements = u.measure_type_id', 'left');
	$this->db->where('u.tbl_print_grn_return_idtbl_print_grn_return', $recordID);
	$this->db->where('u.status', 1);

	$responddetails = $this->db->get();

    $html = '
			<div class="row">
				<div class="col-12 text-right" style="font-family: cursive;font-size:15px; font-weight: bold;">'.$respond->row(0)->suppliername.'</div>
				<div class="col-12"><hr>
					<h6>Batch No: '.$respond->row(0)->batchno.'</h6>
					<h6>Return Date: '.$respond->row(0)->grnreturndate.'</h6>
				</div>
			</div>
			<div class="row">
				<div class="col-12"><hr>
				<table class="table table-striped table-bordered table-sm">
					<thead>
						<tr>
							<th>Material Info</th>
							<th class="text-right">Unit Price</th>
							<th class="text-right">Return Qty</th>
							<th class="text-center">Uom</th>
							<th class="text-right">Discount</th>
							<th>Comment</th>
							<th class="text-right">Total</th>
						</tr>
					</thead>
					<tbody>';

	foreach($responddetails->result() as $rowdetails) {
		$materialLabel = $rowdetails->materialname;
		if (!empty($rowdetails->materialinfocode)) {
			$materialLabel .= ' / ' . $rowdetails->materialinfocode;
		}

		$html .= '<tr>
					<td>'.$materialLabel.'</td>
					<td class="text-right">'.number_format(($rowdetails->unit_price), 2).'</td>
					<td class="text-right">'.$rowdetails->return_qty.'</td>
					<td class="text-center">'.$rowdetails->measure_type.'</td>
					<td class="text-right">'.number_format(($rowdetails->unit_discount), 2).'</td>
					<td>'.$rowdetails->comment.'</td>
					<td class="text-right">'.number_format(($rowdetails->total), 2).'</td>
				</tr>';
	}

	$html .= '</tbody>
			</table>
			<table border="0" width="100%" style="border-collapse: collapse;">
				<tbody>
					<tr>
						<td width="80%" style="text-align: right; font-weight: bold; padding: 5px;">Discount</td>
						<td width="20%" style="text-align: right; font-weight: bold; padding: 5px;">Rs. ' . number_format(($respond->row(0)->discount), 2) . '</td>
					</tr>
					<tr>
						<td width="80%" style="text-align: right; font-weight: bold; padding: 5px;">Sub Total</td>
						<td width="20%" style="text-align: right; font-weight: bold; padding: 5px;">Rs. ' . number_format(($respond->row(0)->subtotal), 2) . '</td>
					</tr>
					<tr>
						<td width="80%" style="text-align: right; font-weight: bold; padding: 5px;">Vat(%)</td>
						<td width="20%" style="text-align: right; font-weight: bold; padding: 5px;">' . $respond->row(0)->vat . '%</td>
					</tr>
					<tr>
						<td width="80%" style="text-align: right; font-weight: bold; padding: 5px;">Vat Amount</td>
						<td width="20%" style="text-align: right; font-weight: bold; padding: 5px;">Rs. ' . number_format(($respond->row(0)->vatamount), 2) . '</td>
					</tr>
					<tr>
						<td width="80%" style="text-align: right; font-weight: bold; padding: 5px;"><strong><span style="color: black; font-size: 18px;">Final Price</span></strong></td>
						<td width="20%" style="text-align: right; font-weight: bold; padding: 5px;"><span style="color: black; font-size: 18px;">Rs. ' . number_format(($respond->row(0)->totalpayment), 2) . '</span></td>
					</tr>
				</tbody>
			</table>
		</div>';

	echo $html;
}

public function Goodreceivereturnstatus($x, $y) {
    $this->db->trans_begin();

    $userID  = $_SESSION['userid'];
    $recordID = $x;
    $type    = $y;
    $updatedatetime = date('Y-m-d H:i:s');

    if ($type == 1) {
		$data = array(
			'approvestatus' => '1',
			'updateuser'    => $userID,
			'updatedatetime'=> $updatedatetime
		);

		$this->db->where('idtbl_print_grn_return', $recordID);
		$this->db->update('tbl_print_grn_return', $data);

		$this->db->select('batchno, tbl_supplier_idtbl_supplier');
		$this->db->from('tbl_print_grn_return');
		$this->db->where('idtbl_print_grn_return', $recordID);
		$this->db->where('status', 1);

		$respond = $this->db->get();

		$batchno  = $respond->row(0)->batchno;
		$supplier = $respond->row(0)->tbl_supplier_idtbl_supplier;

		$this->db->select('return_qty, tbl_print_material_info_idtbl_print_material_info');
		$this->db->from('tbl_print_grn_return_detail');
		$this->db->where('tbl_print_grn_return_idtbl_print_grn_return', $recordID);
		$this->db->where('status', 1);

		$responddetails = $this->db->get();

		foreach($responddetails->result() as $rowdetail) {
            $return_qty  = $rowdetail->return_qty;
            $material_id = $rowdetail->tbl_print_material_info_idtbl_print_material_info;

			$this->db->set('qty', 'qty-'.$return_qty, FALSE);
			$this->db->where('tbl_print_material_info_idtbl_print_material_info', $material_id);
			$this->db->where('batchno', $batchno);
			$this->db->where('supplier_id', $supplier);
			$this->db->update('tbl_print_stock');
		}

		$this->db->trans_complete();

		if ($this->db->trans_status() === TRUE) {
			$this->db->trans_commit();

			$actionObj = new stdClass();
			$actionObj->icon    = 'fas fa-check';
			$actionObj->title   = '';
			$actionObj->message = 'Approved Successfully';
			$actionObj->url     = '';
			$actionObj->target  = '_blank';
			$actionObj->type    = 'success';

			$this->session->set_flashdata('msg', json_encode($actionObj));
			redirect('Goodreceivereturn');
		} else {
			$this->db->trans_rollback();

			$actionObj = new stdClass();
			$actionObj->icon    = 'fas fa-warning';
			$actionObj->title   = '';
			$actionObj->message = 'Record Error';
			$actionObj->url     = '';
			$actionObj->target  = '_blank';
			$actionObj->type    = 'danger';

			$this->session->set_flashdata('msg', json_encode($actionObj));
			redirect('Goodreceivereturn');
		}
	}
	else if ($type == 3) {
		$data = array(
			'status'         => '3',
			'updateuser'     => $userID,
			'updatedatetime' => $updatedatetime
		);

		$this->db->where('idtbl_print_grn_return', $recordID);
		$this->db->update('tbl_print_grn_return', $data);

		$this->db->trans_complete();

		if ($this->db->trans_status() === TRUE) {
			$this->db->trans_commit();

			$actionObj = new stdClass();
			$actionObj->icon    = 'fas fa-trash-alt';
			$actionObj->title   = '';
			$actionObj->message = 'Reject Successfully';
			$actionObj->url     = '';
			$actionObj->target  = '_blank';
			$actionObj->type    = 'danger';

			$this->session->set_flashdata('msg', json_encode($actionObj));
			redirect('Goodreceivereturn');
		} else {
			$this->db->trans_rollback();

			$actionObj = new stdClass();
			$actionObj->icon    = 'fas fa-warning';
			$actionObj->title   = '';
			$actionObj->message = 'Record Error';
			$actionObj->url     = '';
			$actionObj->target  = '_blank';
			$actionObj->type    = 'danger';

			$this->session->set_flashdata('msg', json_encode($actionObj));
			redirect('Goodreceivereturn');
		}
	}
}
}