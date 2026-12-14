<?php

class Creditnoteinfo extends CI_Model {
    public function Customerget() {
        $comapnyID=$_SESSION['company_id'];

        $this->db->select('customer, idtbl_customer');
        $this->db->from('tbl_customer');
        $this->db->where('status', 1);  
        $this->db->where('tbl_company_idtbl_company', $comapnyID);     
		$respond=$this->db->get();
        return $respond;

    }
    public function Getinvoicelist($searchTerm = null, $customerID = null) {
        $companyID = $_SESSION['company_id'];

        $this->db->select('pi.idtbl_print_invoice, pi.inv_no, pi.date, c.customer');
        $this->db->from('tbl_print_invoice pi');
        $this->db->join('tbl_customer c', 'c.idtbl_customer = pi.tbl_customer_idtbl_customer', 'left');
        $this->db->where('pi.status', 1);
        $this->db->where('pi.tbl_company_idtbl_company', $companyID);

        if (!empty($customerID) && $customerID != 'all') {
            $this->db->where('pi.tbl_customer_idtbl_customer', $customerID);
        }

        if (!empty($searchTerm)) {
            $this->db->group_start();
            $this->db->like('pi.inv_no', $searchTerm, 'both');
            $this->db->or_like('c.customer', $searchTerm, 'both');
            $this->db->group_end();
        }

        $this->db->order_by('pi.idtbl_print_invoice', 'DESC');
        $this->db->limit(20);

        return $this->db->get();
    }
    public function fetchDispatchList() {
        $invoiceId = $this->input->post('hideinvoiceid');

        $this->db->select('dispatch_no, tbl_print_dispatch_idtbl_print_dispatch AS id');
        $this->db->from('tbl_print_invoicedetail');
        $this->db->where('tbl_print_invoice_idtbl_print_invoice', $invoiceId);
        $this->db->where('status', 1);
        $query = $this->db->get();
        $dispatchList = $query->result_array();

        $this->db->select('percentage');
        $this->db->from('tbl_tax_control');
        $this->db->order_by('id_tax_control', 'DESC');
        $this->db->limit(1);
        $vatQuery = $this->db->get();
        $vatPercentage = $vatQuery->row_array()['percentage'];

        echo json_encode([
            'dispatchList' => $dispatchList,
            'percentage' => $vatPercentage
        ]);
    }

    
    public function Getjobdetails() {
        $recordID = $this->input->post('recordID');    
            
        $this->db->select('`qty`, `unitprice`, `job_id`, `job_no`, `job`');
        $this->db->from('tbl_print_invoicedetail');
        $this->db->where('tbl_print_dispatch_idtbl_print_dispatch', $recordID);

        $respond=$this->db->get();

        $obj=new stdClass();
        $obj->qty=$respond->row(0)->qty;
        $obj->unitprice=$respond->row(0)->unitprice;
        $obj->job_id=$respond->row(0)->job_id;
        $obj->job_no=$respond->row(0)->job_no;
        $obj->job=$respond->row(0)->job;

        echo json_encode($obj);
    }

    public function Returninvoiceinsertupdate(){
        $this->db->trans_begin();

        $userID=$_SESSION['userid'];

        $creditnotedate=$this->input->post('cndate');
        $tableData=$this->input->post('tableData');
        $hideinvoiceID=$this->input->post('hideinvoiceID');
        $total=$this->input->post('total');
        $tax=$this->input->post('tax');
        $totalwithtax=$this->input->post('totalwithtax');
        $remark=$this->input->post('remark');
        $company_id=$this->input->post('f_company_id');
        $branch_id=$this->input->post('f_branch_id');

        $updatedatetime=date('Y-m-d H:i:s');
        $today=date('Y-m-d');
        $batchnodate=date('Ymd');

        $calendarYear = date("Y", strtotime($creditnotedate));
        $month        = date("m", strtotime($creditnotedate));
        if ($month >= 1 && $month <= 3) {
            $financialYear = $calendarYear - 1;
        } else {
            $financialYear = $calendarYear;
        }
        
        $financialYear = substr($financialYear, -2);
        $creditnoteno = tr_batch_num('CRN' . $financialYear, $branch_id);
        $creditnoteno = preg_replace('/^(.{5})000/', '$1', $creditnoteno);

        $data = array(
            'creditnoteno'=> $creditnoteno,
            'date'=> $creditnotedate,
            'subtotal'=> $total, 
            'vat_amount'=> $tax, 
            'nettotal'=> $totalwithtax, 
            'remark'=> $remark, 
            'status'=> '1', 
            'insertdatetime'=> $updatedatetime, 
            'tbl_user_idtbl_user'=> $userID, 
            'tbl_company_idtbl_company'=> $company_id, 
            'tbl_company_branch_idtbl_company_branch'=> $branch_id, 
            'tbl_print_invoice_idtbl_print_invoice'=> $hideinvoiceID
        );

        $this->db->insert('tbl_credit_note', $data);

        $returninvoiceID=$this->db->insert_id();

        foreach ($tableData as $rowtabledata) {
            $comment    = $rowtabledata['col_4'];
            $jobID      = $rowtabledata['col_5'];
            $dispatchID = $rowtabledata['col_6'];
            $returnType = $rowtabledata['col_7'];
            $unitprice  = $rowtabledata['col_8'];
            $qty        = $rowtabledata['col_10'];
            $nettotal   = $rowtabledata['col_11'];

            $dataone = array(
                'qty' => $qty,
                'unitprice' => $unitprice,
                'total' => $nettotal,
                'job_id' => $jobID,
                'dispatch_id' => $dispatchID,
                'comment' => $comment,
                'status' => '1',
                'insertdatetime' => $updatedatetime,
                'tbl_credit_note_idtbl_credit_note' => $returninvoiceID,
                'tbl_user_idtbl_user'=> $userID 
            );

            $this->db->insert('tbl_credit_note_detail', $dataone);

            if ($returnType == 2) {
                $data = array(
                    'invoice_status' => '0',
                );

                $this->db->where('idtbl_print_dispatch', $dispatchID);
                $this->db->update('tbl_print_dispatch', $data);
            }
        }       

        $this->db->trans_complete();

        if ($this->db->trans_status() === TRUE) {
            $this->db->trans_commit();
            
            $actionObj=new stdClass();
            $actionObj->icon='fas fa-save';
            $actionObj->title='';
            $actionObj->message='Record Added Successfully';
            $actionObj->url='';
            $actionObj->target='_blank';
            $actionObj->type='success';

            $actionJSON=json_encode($actionObj);

            $obj=new stdClass();
            $obj->status=1;          
            $obj->action=$actionJSON;  
            
            echo json_encode($obj);
        } else {
            $this->db->trans_rollback();

            $actionObj=new stdClass();
            $actionObj->icon='fas fa-exclamation-triangle';
            $actionObj->title='';
            $actionObj->message='Record Error';
            $actionObj->url='';
            $actionObj->target='_blank';
            $actionObj->type='danger';

            $actionJSON=json_encode($actionObj);

            $obj=new stdClass();
            $obj->status=0;          
            $obj->action=$actionJSON;  
            
            echo json_encode($obj);
        }
    }

    public function Creditnoteapprove(){
        $recordID=$this->input->post('recordID');
        $userID = $_SESSION['userid'];
        $company = $_SESSION['company_id'];
        $branch = $_SESSION['branch_id'];
        $confirmnot=$this->input->post('confirmnot');
        $updatedatetime = date('Y-m-d H:i:s');

        $obj = new stdClass();
        $actionObj = new stdClass();

        try {
            $this->db->trans_begin();
            if ($confirmnot == 1) {
                // UPDATE APPROVE STATUS
                $data = array(
                    'approvestatus' => 1,
                    'tbl_user_idtbl_user' => $userID
                );
                $this->db->where('idtbl_credit_note', $recordID);
                $this->db->update('tbl_credit_note', $data);

                // GET API SEGREGATION DATA
                $this->db->select('tbl_credit_note.idtbl_credit_note, tbl_credit_note.creditnoteno, tbl_credit_note.date, tbl_credit_note.nettotal, tbl_credit_note.vat_amount, tbl_credit_note.subtotal, tbl_credit_note.creditnoteno, tbl_print_invoice.tbl_customer_idtbl_customer');
                $this->db->from('tbl_credit_note');
                $this->db->join('tbl_print_invoice', 'tbl_print_invoice.idtbl_print_invoice = tbl_credit_note.tbl_print_invoice_idtbl_print_invoice', 'left');
                $this->db->where('tbl_credit_note.idtbl_credit_note', $recordID);
                $this->db->where('tbl_credit_note.status', 1);
                $respond=$this->db->get();

                $APIstatus = $this->load->model('Apiinfo');
                $APIstatus = $this->Apiinfo->CreditnoteApi($recordID);

                if (empty($APIstatus)) {
                    throw new Exception("Invoice API configuration error: Missing chart of accounts for one or more items.");
                }

                $fullnarration = 'Costing for Credit Note No: ' . $respond->row(0)->creditnoteno;
                $apiurljobfinish = $_SESSION['accountapiurl'].'Api/Creditnoteprocess';

                $postDataList = http_build_query([
                    'userid' => $userID,
                    'company' => $company,
                    'branch' => $branch,
                    'fullnarration' => $fullnarration,
                    'fulltotal' => $respond->row(0)->nettotal,
                    'creditnotedate' => $respond->row(0)->date,
                    'jurnalentrydata' => json_encode($APIstatus)
                ]);

                $ch = curl_init();
                curl_setopt_array($ch, [
                    CURLOPT_URL => $apiurljobfinish,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $postDataList,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_HTTPHEADER => [
                        'Content-Type: application/x-www-form-urlencoded',
                    ]
                ]);
                
                $server_output = curl_exec($ch);
                $curlError = curl_error($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                // Check both HTTP status and API response
                $apiResponsejobfinish = json_decode($server_output, true);

                if ($httpCode != 200 || !isset($apiResponsejobfinish['status']) || $apiResponsejobfinish['status'] !== 'success') {
                    $errorMsg = $apiResponsejobfinish['message'] ?? 'API request failed in jobfinish';
                    throw new Exception($errorMsg);
                }
            }
            else{
                $data = array(
                    'approvestatus' => 2,
                    'tbl_user_idtbl_user' => $userID
                );
                $this->db->where('idtbl_credit_note', $recordID);
                $this->db->update('tbl_credit_note', $data);
            }

            $this->db->trans_commit();
    
            $actionObj->icon = 'fas fa-check-circle';
            $actionObj->title = '';
            $actionObj->message = ($confirmnot == 1) ? 'Invoice Confirmed Successfully' : 'Record Rejected Successfully';
            $actionObj->url = '';
            $actionObj->target = '_blank';
            $actionObj->type = 'success';
    
            $obj->status = 1;
            $obj->action = json_encode($actionObj);
        } catch (Exception $e) {
            $this->db->trans_rollback();
            
            error_log("GRNVoucherapprove Error: " . $e->getMessage());
            
            $actionObj->icon = 'fas fa-exclamation-triangle';
            $actionObj->title = '';
            $actionObj->message = 'Operation Failed: ' . $e->getMessage();
            $actionObj->url = '';
            $actionObj->target = '_blank';
            $actionObj->type = 'danger';
    
            $obj->status = 0;
            $obj->action = json_encode($actionObj);
        }

        echo json_encode($obj);
    }   

    public function Getretruninvoicedetails(){
        $html = '';

        $recordID=$this->input->post('recordID');


        $sql = "SELECT `tbl_credit_note`.`idtbl_credit_note`, `tbl_credit_note`.`date`, `tbl_credit_note`.`nettotal`, `tbl_credit_note`.`vat_amount`, `tbl_credit_note`.`subtotal`, `tbl_credit_note`.`approvestatus`, `tbl_credit_note`.`checkby`
        FROM `tbl_credit_note` WHERE `tbl_credit_note`.`tbl_print_invoice_idtbl_print_invoice`=? AND `tbl_credit_note`.`status`=?";
        $respond = $this->db->query($sql, array($recordID, 1)); 

        $html.='
        <table class="table table-bordered table-striped table-sm nowrap" id="tblReturnInvoicelist">
            <thead>
                <tr>
                <th scope="col">#</th>
                <th scope="col">Date</th>
                <th scope="col">Sub Total</th>
                <th scope="col">VAT Amount</th>
                <th scope="col">Net Total</th>
                <th scope="col">Approve Status</th>
                <th scope="col">Checked By</th>
                <th scope="col">Actions</th>

                </tr>
            </thead>
            <tbody>
        ';
        foreach ($respond->result() as $invoicelist) {
            $approveStatus = '<span class="badge badge-secondary">Pending</span>';
            if ($invoicelist->approvestatus == 1) {
                $approveStatus = '<span class="badge badge-success">Approved</span>';
            } else if ($invoicelist->approvestatus == 2) {
                $approveStatus = '<span class="badge badge-danger">Rejected</span>';
            }

            $checkedBy = '<span class="badge badge-secondary">Not Checked</span>';
            if (!empty($invoicelist->checkby) && $invoicelist->checkby != 0) {
                $checkedBy = '<span class="badge badge-info">Checked</span>';
            }

            $buttonClass = 'btn btn-danger btn-sm btnprintReturn mr-1';
            $viewButton = '<button class="btn btn-dark btn-sm btnviewCreditNote mr-1" id="' . $invoicelist->idtbl_credit_note . '" data-approvestatus="' . $invoicelist->approvestatus . '" data-checkstatus="' . ($invoicelist->checkby ? 1 : 0) . '"><i class="fas fa-eye"></i></button>';
                $html .= '<tr>
                            <td>' . $invoicelist->idtbl_credit_note . '</td>
                            <td>' . $invoicelist->date . '</td>
                            <td>' . number_format($invoicelist->subtotal, 2, '.', ',') . '</td>
                            <td>' . number_format($invoicelist->vat_amount, 2, '.', ',') . '</td>
                            <td>' . number_format($invoicelist->nettotal, 2, '.', ',') . '</td>
                            <td>' . $approveStatus . '</td>
                            <td>' . $checkedBy . '</td>
                            <td>
                            ' . $viewButton . '
                            <button class="' . $buttonClass . '" id="' . $invoicelist->idtbl_credit_note . '"><i class="fas fa-file-alt"></i></button>
                            </td>
                        </tr>';
        }        
        $html.='</tbody></table>';

        echo $html;
    }

    public function GetCreditNoteDetails(){
        $recordID = $this->input->post('recordID');

        $this->db->select('cn.*, c.customer, c.telephone_no, c.address_line1, c.address_line2, c.city, c.state');
        $this->db->from('tbl_credit_note cn');
        $this->db->join('tbl_print_invoice pi', 'pi.idtbl_print_invoice = cn.tbl_print_invoice_idtbl_print_invoice', 'left');
        $this->db->join('tbl_customer c', 'c.idtbl_customer = pi.tbl_customer_idtbl_customer', 'left');
        $this->db->where('cn.idtbl_credit_note', $recordID);
        $query = $this->db->get();
        $creditnote = $query->row();

        if($creditnote){
            echo '<script>
                document.getElementById("creditnotecustomername").innerHTML = "' . addslashes($creditnote->customer) . '";
                document.getElementById("creditnotecustomercontact").innerHTML = "' . addslashes($creditnote->telephone_no) . '";
                document.getElementById("creditnoteaddress1").innerHTML = "' . addslashes($creditnote->address_line1) . '";
                document.getElementById("creditnoteaddress2").innerHTML = "' . addslashes($creditnote->address_line2) . '";
                document.getElementById("creditnotecity").innerHTML = "' . addslashes($creditnote->city) . '";
                document.getElementById("creditnotestate").innerHTML = "' . addslashes($creditnote->state) . '";
            </script>';

            $html = '<table class="table table-bordered table-sm">
                <thead>
                    <tr>
                        <th>Job</th>
                        <th>Qty</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>';

            $this->db->select('cnd.*, pid.job');
            $this->db->from('tbl_credit_note_detail cnd');
            $this->db->join('tbl_print_invoicedetail pid', 'pid.tbl_print_dispatch_idtbl_print_dispatch = cnd.dispatch_id', 'left');
            $this->db->where('cnd.tbl_credit_note_idtbl_credit_note', $recordID);
            $details = $this->db->get()->result();

            foreach($details as $detail){
                $html .= '<tr>
                    <td>' . $detail->job . '</td>
                    <td>' . $detail->qty . '</td>
                    <td>' . number_format($detail->unitprice, 2) . '</td>
                    <td>' . number_format($detail->total, 2) . '</td>
                </tr>';
            }

            $html .= '</tbody></table>';
            $html .= '<div class="row">
                <div class="col-6">
                    <strong>Remark:</strong> ' . $creditnote->remark . '
                </div>
                <div class="col-6 text-right">
                    <strong>Sub Total:</strong> Rs. ' . number_format($creditnote->subtotal, 2) . '<br>
                    <strong>VAT:</strong> Rs. ' . number_format($creditnote->vat_amount, 2) . '<br>
                    <strong>Net Total:</strong> Rs. ' . number_format($creditnote->nettotal, 2) . '
                </div>
            </div>';

            echo $html;
        }
    }

    public function Creditnotestatus(){
        $creditnoteid = $this->input->post('creditnoteid');
        $status = $this->input->post('status');
        $userid = $_SESSION['userid'];

        $data = array(
            'approvestatus' => $status
        );

        $this->db->where('idtbl_credit_note', $creditnoteid);
        $this->db->update('tbl_credit_note', $data);

        if($this->db->affected_rows() > 0){
            $actionObj = new stdClass();
            $actionObj->icon = 'fas fa-check';
            $actionObj->title = '';
            if($status == 1){
                $actionObj->message = 'Credit Note Approved Successfully';
            } else {
                $actionObj->message = 'Credit Note Rejected Successfully';
            }
            $actionObj->url = '';
            $actionObj->target = '_blank';
            $actionObj->type = 'success';

            $actionJSON = json_encode($actionObj);

            $obj = new stdClass();
            $obj->status = 1;
            $obj->action = $actionJSON;

            echo json_encode($obj);
        } else {
            $actionObj = new stdClass();
            $actionObj->icon = 'fas fa-warning';
            $actionObj->title = '';
            $actionObj->message = 'Failed to update status';
            $actionObj->url = '';
            $actionObj->target = '_blank';
            $actionObj->type = 'danger';

            $actionJSON = json_encode($actionObj);

            $obj = new stdClass();
            $obj->status = 0;
            $obj->action = $actionJSON;

            echo json_encode($obj);
        }
    }

    public function Creditnotecheckstatus(){
        $creditnoteid = $this->input->post('creditnoteid');
        $userid = $_SESSION['userid'];

        $data = array(
            'checkby' => $userid
        );

        $this->db->where('idtbl_credit_note', $creditnoteid);
        $this->db->update('tbl_credit_note', $data);

        if($this->db->affected_rows() > 0){
            $actionObj = new stdClass();
            $actionObj->icon = 'fas fa-check';
            $actionObj->title = '';
            $actionObj->message = 'Credit Note Checked Successfully';
            $actionObj->url = '';
            $actionObj->target = '_blank';
            $actionObj->type = 'success';

            $actionJSON = json_encode($actionObj);

            $obj = new stdClass();
            $obj->status = 1;
            $obj->action = $actionJSON;

            echo json_encode($obj);
        } else {
            $actionObj = new stdClass();
            $actionObj->icon = 'fas fa-warning';
            $actionObj->title = '';
            $actionObj->message = 'Failed to check credit note';
            $actionObj->url = '';
            $actionObj->target = '_blank';
            $actionObj->type = 'danger';

            $actionJSON = json_encode($actionObj);

            $obj = new stdClass();
            $obj->status = 0;
            $obj->action = $actionJSON;

            echo json_encode($obj);
        }
    }

    public function Getinvoiceprintdetail(){
        $recordID = $this->input->post('recordID');

        $this->db->select('cn.*, c.customer, c.telephone_no, c.address_line1, c.address_line2, c.city, c.state, c.svat_no, co.company, co.mobile, co.email, co.address1 as company_address1, co.address2 as company_address2');
        $this->db->from('tbl_credit_note cn');
        $this->db->join('tbl_print_invoice pi', 'pi.idtbl_print_invoice = cn.tbl_print_invoice_idtbl_print_invoice', 'left');
        $this->db->join('tbl_customer c', 'c.idtbl_customer = pi.tbl_customer_idtbl_customer', 'left');
        $this->db->join('tbl_company co', 'co.idtbl_company = pi.tbl_company_idtbl_company', 'left');
        $this->db->where('cn.idtbl_credit_note', $recordID);
        $query = $this->db->get();
        $creditnote = $query->row();

        if($creditnote){
            $html = '<div style="font-family: Arial, sans-serif; font-size: 12px; padding: 20px;">';
            
            // Header
            $html .= '<div style="margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px;">';
            $html .= '<h2 style="margin: 0; font-size: 18px; color: #333;">' . htmlspecialchars($creditnote->company) . '</h2>';
            $html .= '<p style="margin: 5px 0; font-size: 11px; color: #666;">' . htmlspecialchars($creditnote->company_address1) . '</p>';
            $html .= '<p style="margin: 5px 0; font-size: 11px; color: #666;">';
            if($creditnote->company_address2) $html .= htmlspecialchars($creditnote->company_address2) . ', ';
            $html .= '<p style="margin: 5px 0; font-size: 11px; color: #666;">Tel: ' . htmlspecialchars($creditnote->mobile) . ' | Email: ' . htmlspecialchars($creditnote->email) . '</p>';
            $html .= '</div>';

            // Title
            $html .= '<h3 style="text-align: center; margin: 20px 0 15px 0; font-size: 16px; color: #333; text-decoration: underline;">CREDIT NOTE</h3>';

            // Invoice Info
            $html .= '<div style="margin-bottom: 15px;">';
            $html .= '<table style="width: 100%; font-size: 11px;">';
            $html .= '<tr>';
            $html .= '<td style="width: 50%;"><strong>Credit Note #:</strong> ' . htmlspecialchars($creditnote->idtbl_credit_note) . '</td>';
            $html .= '<td style="width: 50%; text-align: right;"><strong>Date:</strong> ' . htmlspecialchars($creditnote->date) . '</td>';
            $html .= '</tr>';
            $html .= '</table>';
            $html .= '</div>';

            // Customer Info
            $html .= '<div style="margin-bottom: 15px;">';
            $html .= '<strong style="font-size: 12px;">Bill To:</strong>';
            $html .= '<p style="margin: 5px 0; font-size: 11px;">' . htmlspecialchars($creditnote->customer) . '</p>';
            if($creditnote->address_line1) $html .= '<p style="margin: 5px 0; font-size: 11px;">' . htmlspecialchars($creditnote->address_line1) . '</p>';
            if($creditnote->address_line2) $html .= '<p style="margin: 5px 0; font-size: 11px;">' . htmlspecialchars($creditnote->address_line2) . '</p>';
            if($creditnote->city) $html .= '<p style="margin: 5px 0; font-size: 11px;">' . htmlspecialchars($creditnote->city);
            if($creditnote->state) $html .= ', ' . htmlspecialchars($creditnote->state);
            $html .= '</p>';
            if($creditnote->telephone_no) $html .= '<p style="margin: 5px 0; font-size: 11px;">Tel: ' . htmlspecialchars($creditnote->telephone_no) . '</p>';
            if($creditnote->svat_no) $html .= '<p style="margin: 5px 0; font-size: 11px;">Tax ID: ' . htmlspecialchars($creditnote->svat_no) . '</p>';
            $html .= '</div>';

            // Items Table
            $html .= '<table style="width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 11px;">';
            $html .= '<thead>';
            $html .= '<tr style="background-color: #f0f0f0; border: 1px solid #ddd;">';
            $html .= '<th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Job / Description</th>';
            $html .= '<th style="border: 1px solid #ddd; padding: 8px; text-align: center; width: 60px;">Qty</th>';
            $html .= '<th style="border: 1px solid #ddd; padding: 8px; text-align: right; width: 80px;">Unit Price</th>';
            $html .= '<th style="border: 1px solid #ddd; padding: 8px; text-align: right; width: 80px;">Amount</th>';
            $html .= '</tr>';
            $html .= '</thead>';
            $html .= '<tbody>';

            $this->db->select('cnd.*, pid.job');
            $this->db->from('tbl_credit_note_detail cnd');
            $this->db->join('tbl_print_invoicedetail pid', 'pid.tbl_print_dispatch_idtbl_print_dispatch = cnd.dispatch_id', 'left');
            $this->db->where('cnd.tbl_credit_note_idtbl_credit_note', $recordID);
            $details = $this->db->get()->result();

            foreach($details as $detail){
                $html .= '<tr style="border: 1px solid #ddd;">';
                $html .= '<td style="border: 1px solid #ddd; padding: 8px;">' . htmlspecialchars($detail->job) . '</td>';
                $html .= '<td style="border: 1px solid #ddd; padding: 8px; text-align: center;">' . htmlspecialchars($detail->qty) . '</td>';
                $html .= '<td style="border: 1px solid #ddd; padding: 8px; text-align: right;">Rs. ' . number_format($detail->unitprice, 2) . '</td>';
                $html .= '<td style="border: 1px solid #ddd; padding: 8px; text-align: right;">Rs. ' . number_format($detail->total, 2) . '</td>';
                $html .= '</tr>';
            }

            $html .= '</tbody>';
            $html .= '</table>';

            // Summary Section
            $html .= '<div style="margin-top: 20px;">';
            $html .= '<div style="float: right; width: 200px; font-size: 11px;">';
            $html .= '<table style="width: 100%; border-collapse: collapse;">';
            $html .= '<tr>';
            $html .= '<td style="text-align: right; padding: 5px;"><strong>Subtotal:</strong></td>';
            $html .= '<td style="text-align: right; padding: 5px; width: 100px;">Rs. ' . number_format($creditnote->subtotal, 2) . '</td>';
            $html .= '</tr>';
            $html .= '<tr>';
            $html .= '<td style="text-align: right; padding: 5px;"><strong>VAT:</strong></td>';
            $html .= '<td style="text-align: right; padding: 5px;">Rs. ' . number_format($creditnote->vat_amount, 2) . '</td>';
            $html .= '</tr>';
            $html .= '<tr style="border-top: 2px solid #333;">';
            $html .= '<td style="text-align: right; padding: 5px;"><strong>Total:</strong></td>';
            $html .= '<td style="text-align: right; padding: 5px;"><strong>Rs. ' . number_format($creditnote->nettotal, 2) . '</strong></td>';
            $html .= '</tr>';
            $html .= '</table>';
            $html .= '</div>';

            if($creditnote->remark){
                $html .= '<p style="margin: 0; font-size: 11px;"><strong>Remark:</strong> ' . htmlspecialchars($creditnote->remark) . '</p>';
            }

            $html .= '</div>';

            // Signature Section
            $html .= '<div style="clear: both; margin-top: 40px; padding-top: 20px; border-top: 1px solid #ccc;">';
            $html .= '<table style="width: 100%; font-size: 10px;">';
            $html .= '<tr>';
            $html .= '<td style="text-align: center; width: 33%; padding: 20px 0 0 0;">_________________<br>Prepared By</td>';
            $html .= '<td style="text-align: center; width: 33%; padding: 20px 0 0 0;">_________________<br>Authorized By</td>';
            $html .= '<td style="text-align: center; width: 33%; padding: 20px 0 0 0;">_________________<br>Received By</td>';
            $html .= '</tr>';
            $html .= '</table>';
            $html .= '</div>';

            $html .= '</div>';

            echo $html;
        }
    }
}