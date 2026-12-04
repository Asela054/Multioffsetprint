<?php
defined('BASEPATH') OR exit('No direct script access allowed');
date_default_timezone_set('Asia/Colombo');

class Materialreturnreport extends CI_Controller {

	public function index(){
		$this->load->model('Materialreturnreportinfo');
		$this->load->model('Commeninfo');
		$result['menuaccess']=$this->Commeninfo->Getmenuprivilege();
		$result['getcustomer']=$this->Materialreturnreportinfo->Customerget();
		$this->load->view('materialreturnreport', $result);
	}
}