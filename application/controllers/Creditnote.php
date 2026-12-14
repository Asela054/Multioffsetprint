<?php
defined('BASEPATH') OR exit('No direct script access allowed');
date_default_timezone_set('Asia/Colombo');

class Creditnote extends CI_Controller {

	public function index(){
		$this->load->model('Creditnoteinfo');
		$this->load->model('Commeninfo');
		$result['menuaccess']=$this->Commeninfo->Getmenuprivilege();
        $result['getcustomer']=$this->Creditnoteinfo->Customerget();
		$this->load->view('creditnote', $result);
	}

	public function fetchDispatchList(){
		$this->load->model('Creditnoteinfo');
        $result=$this->Creditnoteinfo->fetchDispatchList();
	}

	public function getInvoiceList(){
		$this->load->model('Creditnoteinfo');

		$searchTerm = $this->input->post('searchTerm');
		$customerID = $this->input->post('customer');
		$result = $this->Creditnoteinfo->Getinvoicelist($searchTerm, $customerID);

		$data = array();
		foreach ($result->result() as $row) {
			$data[] = array(
				"id" => $row->idtbl_print_invoice,
				"text" => $row->inv_no . ' - ' . $row->customer . ' (' . $row->date . ')'
			);
		}
		echo json_encode($data);
	}

    public function Getjobdetails(){
		$this->load->model('Creditnoteinfo');
        $result=$this->Creditnoteinfo->Getjobdetails();
	}

    public function Returninvoiceinsertupdate(){
		$this->load->model('Creditnoteinfo');
        $result=$this->Creditnoteinfo->Returninvoiceinsertupdate();
	}
	public function Getretruninvoicedetails(){
		$this->load->model('Creditnoteinfo');
        $result=$this->Creditnoteinfo->Getretruninvoicedetails();
	}

	public function GetCreditNoteDetails(){
		$this->load->model('Creditnoteinfo');
        $result=$this->Creditnoteinfo->GetCreditNoteDetails();
	}

	public function Creditnotestatus(){
		$this->load->model('Creditnoteinfo');
        $result=$this->Creditnoteinfo->Creditnotestatus();
	}

	public function Creditnotecheckstatus(){
		$this->load->model('Creditnoteinfo');
        $result=$this->Creditnoteinfo->Creditnotecheckstatus();
	}

	public function Getinvoiceprint(){
		$this->load->model('Creditnoteinfo');
		$result=$this->Creditnoteinfo->Getinvoiceprintdetail();
	}

    public function Creditnoteapprove(){
		$this->load->model('Creditnoteinfo');
        $result=$this->Creditnoteinfo->Creditnoteapprove();
	}
}