<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Welcome extends CI_Controller {

	/**
	 * Index Page for this controller.
	 *
	 * Maps to the following URL
	 * 		http://example.com/index.php/welcome
	 *	- or -
	 * 		http://example.com/index.php/welcome/index
	 *	- or -
	 * Since this controller is set as the default controller in
	 * config/routes.php, it's displayed at http://example.com/
	 *
	 * So any other public methods not prefixed with an underscore will
	 * map to /index.php/welcome/<method_name>
	 * @see https://codeigniter.com/userguide3/general/urls.html
	 */
	public function index()
	{
		$this->load->view('login');
	}
	public function LoginUser(){
		$this->load->model('Userinfo');
        $result=$this->Userinfo->LoginUser();
		//  print_r($result['user_data']);
		$AccountAPIURL='http://localhost/accountscode/';

        if($result['user_data']!=false){
            $user_data=array(
                'userid'=>$result['user_data']->idtbl_user,
                'name'=>$result['user_data']->name,
                'type'=>$result['user_data']->idtbl_user_type,
                'typename'=>$result['user_data']->type,
				'company_id'=>$result['company_id'],
				'companyname'=>$result['company_name'],
				'branch_id'=>$result['branch_id'],
				'branchname'=>$result['branch_name'],
				'branchname'=>$result['branch_name'],
				'accountapiurl'=>$AccountAPIURL,
                'loggedin'=>true
            );

			$this->session->set_userdata($user_data);
			
			redirect('Welcome/Dashboard');            
        }
        else{
            $this->session->set_flashdata('msg', 'Invalid Username or password');
            redirect();
        }
	}
	public function Logout(){
        $this->session->unset_userdata('userid');
        $this->session->unset_userdata('name');
        $this->session->unset_userdata('type');
        $this->session->unset_userdata('typename');
		$this->session->unset_userdata('company_id');
		$this->session->unset_userdata('companyname');
		$this->session->unset_userdata('branch_id');
		$this->session->unset_userdata('branchname');
		$this->session->unset_userdata('accountapiurl');
        $this->session->unset_userdata('loggedin');
        $this->cart->destroy();

		
        redirect(base_url());
    }
	public function Dashboard(){
		$this->load->model('Commeninfo');
		$this->load->model('DashboardInfo');
		$result['menuaccess']=$this->Commeninfo->Getmenuprivilege();

		// Card counts are PRODUCT counts so they match the modal lists
		$result['materialinfo']  = $this->ProductStockCount('all');
		$result['zerostockinfo'] = $this->ProductStockCount('zero');
		$result['lowstockinfo']  = $this->ProductStockCount('low');

		$result['todaysales']=$this->DashboardInfo->DashTodaySalesTotal();
		$result['monthsales']=$this->DashboardInfo->DashMonthSalesTotal();
		$result['resultdate'] = $this->PurchaseFive('date');
		$result['resultqty']  = $this->PurchaseFive('qty');
		$result['resultnonmove']=$this->DashboardInfo->DashNonMoveInfo();

		// Chart data: daily/monthly sales (json-encoded for Chart.js)
		$result['dailysales']   = json_encode($this->DashboardInfo->DashDailySales(7));
		$result['monthlysales'] = json_encode($this->DashboardInfo->DashMonthlySales(12));

		$this->load->view('dashboard', $result);
	}
	public function Getbranchaccocompany(){
		$recordID=$this->input->post('company_id');
        $result=CompanyBranchList($recordID);
	}

	// AJAX: returns 7-day sales total ending on the posted date
	// POST: enddate = 'YYYY-MM-DD'
	public function DailyChartData(){
		$this->load->model('DashboardInfo');
		$endDate = $this->input->post('enddate');

		$data = array(
			'sales' => $this->DashboardInfo->DashDailySales(7, $endDate),
		);

		header('Content-Type: application/json');
		echo json_encode($data);
	}

	// AJAX: returns 12-month sales total ending on the posted month
	// POST: endmonth = 'YYYY-MM'
	public function MonthlyChartData(){
		$this->load->model('DashboardInfo');
		$endMonth = $this->input->post('endmonth');

		$data = array(
			'sales' => $this->DashboardInfo->DashMonthlySales(12, $endMonth),
		);

		header('Content-Type: application/json');
		echo json_encode($data);
	}

	// Counts PRODUCTS (not stock rows) so the dashboard cards match the modal lists
	// $type: 'all' | 'zero' | 'low'. Returns a query result with a `stockcount` column.
	private function ProductStockCount($type){
		$company = $this->session->userdata('company_id');

		$having = '';
		if ($type == 'zero'){
			$having = 'HAVING SUM(s.`qty`) = 0';
		} elseif ($type == 'low'){
			$having = 'HAVING SUM(s.`qty`) < m.`reorderlevel`';
		}

		$sql = "SELECT COUNT(*) AS stockcount FROM (
					SELECT m.`idtbl_print_material_info`
					FROM `tbl_print_stock` s
					INNER JOIN `tbl_print_material_info` m
						ON m.`idtbl_print_material_info` = s.`tbl_print_material_info_idtbl_print_material_info`
					WHERE s.`status` = 1
					AND s.`tbl_company_idtbl_company` = ?
					GROUP BY m.`idtbl_print_material_info`, m.`reorderlevel`
					$having
				) t";
		return $this->db->query($sql, array($company));
	}

	// Product-wise stock list (summed across GRNs) - Print Materials modal
	public function TotalMaterialList(){
		$company = $this->session->userdata('company_id');

		$sql = "SELECT m.`materialname`,
					ROUND(SUM(s.`qty`), 2) AS qty,
					SUM(s.`total`) AS total,
					IFNULL(SUM(s.`total`) / NULLIF(SUM(s.`qty`), 0), 0) AS unitprice
				FROM `tbl_print_stock` s
				INNER JOIN `tbl_print_material_info` m
					ON m.`idtbl_print_material_info` = s.`tbl_print_material_info_idtbl_print_material_info`
				WHERE s.`status` = 1
				AND s.`tbl_company_idtbl_company` = ?
				GROUP BY m.`idtbl_print_material_info`, m.`materialname`
				ORDER BY m.`materialname` ASC";
		$rows = $this->db->query($sql, array($company))->result();

		$data = array();
		foreach ($rows as $r){
			$data[] = array(
				'materialname' => $r->materialname,
				'qty'          => (float) $r->qty,
				'unitprice'    => number_format($r->unitprice, 2),
				'total'        => number_format($r->total, 2)
			);
		}

		header('Content-Type: application/json');
		echo json_encode(array('data' => $data));
	}

	// Products whose summed stock is zero - Zero Stock modal
	public function TotalZeroProductList(){
		$company = $this->session->userdata('company_id');

		$sql = "SELECT m.`materialname`, ROUND(SUM(s.`qty`), 2) AS qty
				FROM `tbl_print_stock` s
				INNER JOIN `tbl_print_material_info` m
					ON m.`idtbl_print_material_info` = s.`tbl_print_material_info_idtbl_print_material_info`
				WHERE s.`status` = 1
				AND s.`tbl_company_idtbl_company` = ?
				GROUP BY m.`idtbl_print_material_info`, m.`materialname`
				HAVING SUM(s.`qty`) = 0
				ORDER BY m.`materialname` ASC";
		$rows = $this->db->query($sql, array($company))->result();

		$data = array();
		foreach ($rows as $r){
			$data[] = array(
				'materialname' => $r->materialname,
				'qty'          => (float) $r->qty
			);
		}

		header('Content-Type: application/json');
		echo json_encode(array('data' => $data));
	}

	// Products whose summed stock is below reorder level - Low Stock modal
	public function TotalLowProductList(){
		$company = $this->session->userdata('company_id');

		$sql = "SELECT m.`materialname`, m.`reorderlevel`, ROUND(SUM(s.`qty`), 2) AS qty
				FROM `tbl_print_stock` s
				INNER JOIN `tbl_print_material_info` m
					ON m.`idtbl_print_material_info` = s.`tbl_print_material_info_idtbl_print_material_info`
				WHERE s.`status` = 1
				AND s.`tbl_company_idtbl_company` = ?
				GROUP BY m.`idtbl_print_material_info`, m.`materialname`, m.`reorderlevel`
				HAVING SUM(s.`qty`) < m.`reorderlevel`
				ORDER BY m.`materialname` ASC";
		$rows = $this->db->query($sql, array($company))->result();

		$data = array();
		foreach ($rows as $r){
			$data[] = array(
				'materialname' => $r->materialname,
				'qty'          => (float) $r->qty,
				'reorderlevel' => (float) $r->reorderlevel
			);
		}

		header('Content-Type: application/json');
		echo json_encode(array('data' => $data));
	}

	// Last five / top five purchases for the dashboard.
	// - Material group 4 (services): shows the GRN comment instead of the material name
	// - Excludes GRNs from suppliers 64 and 81
	// $orderby: 'date' = last five, 'qty' = top five. Returns a query result.
	private function PurchaseFive($orderby){
		$company = $this->session->userdata('company_id');

		$order = ($orderby == 'qty') ? 'g.`qty` DESC' : 'g.`date` DESC';

		$sql = "SELECT CASE WHEN m.`tbl_material_group_idtbl_material_group` = 4
							THEN COALESCE(NULLIF(g.`comment`, ''), m.`materialname`)
							ELSE m.`materialname`
					END AS materialname,
					g.`date`, g.`qty`, g.`unitprice`, g.`total`
				FROM `tbl_print_grndetail` g
				LEFT JOIN `tbl_print_grn` gd
					ON gd.`idtbl_print_grn` = g.`tbl_print_grn_idtbl_print_grn`
				INNER JOIN `tbl_print_material_info` m
					ON m.`idtbl_print_material_info` = g.`tbl_print_material_info_idtbl_print_material_info`
				WHERE g.`status` = 1
				AND gd.`approvestatus` = 1
				AND gd.`tbl_company_idtbl_company` = ?
				AND g.`tbl_print_material_info_idtbl_print_material_info` <> 0
				AND gd.`tbl_supplier_idtbl_supplier` NOT IN (64, 81)
				ORDER BY $order
				LIMIT 5";
		return $this->db->query($sql, array($company));
	}
}