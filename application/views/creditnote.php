<?php 
	include "include/header.php"; 
	include "include/topnavbar.php"; 
?>
<div id="layoutSidenav">
	<div id="layoutSidenav_nav">
		<?php include "include/menubar.php"; ?>
	</div>
	<div id="layoutSidenav_content">
		<main>
			<div class="page-header page-header-light bg-white shadow">
				<div class="container-fluid">
					<div class="page-header-content py-3">
						<h1 class="page-header-title">
							<div class="page-header-icon"><i class="fas fa-clipboard"></i></div>
							<span>Credit Note</span>
						</h1>
					</div>
				</div>
			</div>
			<div class="container-fluid mt-2 p-0 p-2">
				<div class="card">
					<div class="card-body p-0 p-2">
						<div class="row">
							<div class="col-12 text-right">
								<button type="button" class="btn btn-primary btn-sm" data-toggle="modal"
									data-target="#modalReturninvoice"
									<?php if($addcheck==0){echo 'disabled';} ?>><i class="fas fa-plus mr-2"></i>Create
									Credit Note</button>
								<hr>
							</div>
						</div>
						<div class="row">
							<div class="col-12">
								<div class="scrollbar pb-3" id="style-2">
									<table class="table table-bordered table-striped table-sm nowrap w-100" id="dataTable">
										<thead>
											<tr>
												<th>Credit Note No</th>
												<th>Date</th>
												<th>Invoice No</th>
												<th>Customer</th>
												<th class="text-right">Sub Total</th>
												<th class="text-right">VAT Amount</th>
												<th class="text-right">Net Total</th>
												<th>Approved Status</th>
												<th>Approved By</th>
												<th>Checked By</th>
												<th class="text-right">Actions</th>
											</tr>
										</thead>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</main>
		<?php include "include/footerbar.php"; ?>
	</div>
</div>

<!-- Modal Create Credit Note -->
<div class="modal fade" id="modalReturninvoice" data-backdrop="static" data-keyboard="false" tabindex="-1"
	aria-labelledby="modalReturninvoiceLabel" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered modal-xl">
		<div class="modal-content">
			<div class="modal-header">
				<h5 class="modal-title" id="modalReturninvoiceLabel">Create Credit Note</h5>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div class="row">
					<div class="col-sm-12 col-md-12 col-lg-4 col-xl-4">
						<form id="createorderform" autocomplete="off">
							<input type="hidden" name="f_company_id" id="f_company_id">
							<input type="hidden" name="f_branch_id" id="f_branch_id">

							<div class="form-row mb-1">
								<div class="col">
									<label class="small font-weight-bold text-dark">Date*</label>
									<input type="date" id="cndate" name="cndate" class="form-control form-control-sm"
										value="<?php echo date('Y-m-d') ?>" required>
								</div>
							</div>
							<div class="form-group mb-1">
								<label class="small font-weight-bold text-dark">Customer</label>
								<select class="form-control form-control-sm px-0" name="customer" id="customer">
									<option value="">All Customers</option>
									<?php foreach ($getcustomer->result() as $rowgetcustomer) { ?>
									<option value="<?php echo $rowgetcustomer->idtbl_customer ?>">
										<?php echo $rowgetcustomer->customer ?></option>
									<?php } ?>
								</select>
							</div>
							<div class="form-group mb-1">
								<label class="small font-weight-bold text-dark">Invoice*</label>
								<select class="form-control form-control-sm px-0" name="invoice" id="invoice" required>
									<option value="">Select</option>
								</select>
							</div>
							<div class="form-row mb-1">
								<div class="col">
									<label class="small font-weight-bold text-dark">Dispatch No.*</label>
									<select class="form-control form-control-sm" id="dispatchno" name="dispatchno" required>
										<option value="">Select</option>
									</select>
								</div>
								<div class="col">
									<label class="small font-weight-bold text-dark">Job No.</label>
									<input type="hidden" name="jobid" id="jobid" class="form-control form-control-sm" readonly>
									<input type="text" name="jobno" id="jobno" class="form-control form-control-sm" readonly>
								</div>
							</div>
							<div class="form-row mb-1">
								<div class="col">
									<label class="small font-weight-bold text-dark">Qty</label>
									<input type="number" name="qty" id="qty" class="form-control form-control-sm">
								</div>
								<div class="col">
									<label class="small font-weight-bold text-dark">Unit Price</label>
									<input type="text" name="unitprice" id="unitprice" class="form-control form-control-sm">
								</div>
							</div>
							<div class="form-group mb-1">
								<label class="small font-weight-bold text-dark">Job</label>
								<input type="text" name="job" id="job" class="form-control form-control-sm" readonly>
							</div>
							<div class="form-group mb-1">
								<label class="small font-weight-bold text-dark">Return Type*</label>
								<select class="form-control form-control-sm" style="width: 100%;" name="returntype" id="returntype" required>
									<option value="">Select</option>
									<option value="1">Create New Job Card</option>
									<option value="2">Edit Previous Job</option>
								</select>
							</div>
							<div class="form-group mb-1">
								<label class="small font-weight-bold text-dark">Comment</label>
								<textarea name="comment" id="comment" class="form-control form-control-sm"></textarea>
							</div>
							<div class="form-group mt-3 text-right">
								<button type="button" id="formsubmit" class="btn btn-warning btn-sm font-weight-bold px-4"
									<?php if($addcheck==0){echo 'disabled';} ?>><i class="fas fa-plus"></i>&nbsp;Add to list</button>
								<input name="submitBtn" type="submit" value="Save" id="submitBtn" class="d-none">
							</div>
						</form>
					</div>
					<div class="col-sm-12 col-md-12 col-lg-8 col-xl-8">
						<div class="scrollbar pb-3" id="style-3">
							<table class="table table-striped table-bordered table-sm small" id="tableorder">
								<thead>
									<tr>
										<th>Job</th>
										<th>Dispatch No</th>
										<th>Return Type</th>
										<th>Comment</th>
										<th class="d-none">JobID</th>
										<th class="d-none">DispatchID</th>
										<th class="d-none">ReturntypeID</th>
										<th class="d-none">Saleprice</th>
										<th>Unitprice</th>
										<th class="text-center">Return Qty</th>
										<th class="d-none">HideTotal</th>
										<th class="text-right">Total</th>
										<th class="text-right">Action</th>
									</tr>
								</thead>
								<tbody></tbody>
							</table>
						</div>

						<div class="row">
							<div class="col-sm-12 col-md-9 col-lg-9 col-xl-9 text-right">
								<h4>Total : </h4>
							</div>
							<div class="col-sm-12 col-md-3 col-lg-3 col-xl-3 text-right">
								<h3 class="text-dark" id="divtotal">0.00</h3>
							</div>
							<div class="col-sm-12 col-md-9 col-lg-9 col-xl-9 text-right">
								<h4>Vat (%) : </h4>
							</div>
							<div class="col-sm-12 col-md-3 col-lg-3 col-xl-3 text-right">
								<h3 class="text-dark" id="showVathtml">%</h3>
							</div>
							<div class="col-sm-12 col-md-9 col-lg-9 col-xl-9 text-right">
								<h4>Vat Amount : </h4>
							</div>
							<div class="col-sm-12 col-md-3 col-lg-3 col-xl-3 text-right">
								<h3 class="text-dark" id="showtaxAmount">0.00</h3>
							</div>
							<div class="col-sm-12 col-md-9 col-lg-9 col-xl-9 text-right">
								<h4>Total + (VAT) : </h4>
							</div>
							<div class="col-sm-12 col-md-3 col-lg-3 col-xl-3 text-right">
								<h3 class="text-dark" id="showPrice">0.00</h3>
							</div>
							<input type="hidden" id="hidetotalorder" value="">
							<input type="hidden" id="showVat" value="">
							<input type="hidden" id="txtShowtaxAmount" value="">
							<input type="hidden" id="txtShowPrice" value="">
						</div>
						<hr>
						<div class="form-group">
							<label class="small font-weight-bold text-dark">Remark</label>
							<textarea name="remark" id="remark" class="form-control form-control-sm"></textarea>
						</div>
						<div class="form-group mt-2">
							<button type="button" id="btncreateorder" class="btn btn-primary btn-sm fa-pull-right"><i
									class="fas fa-save"></i>&nbsp;Create Credit Note</button>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Modal Print Credit Note -->
<div class="modal fade" id="modalprintinvoice" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle"
	aria-hidden="true" data-backdrop="static">
	<div class="modal-dialog modal-dialog-centered modal-xl" role="document">
		<div class="modal-content">
			<div class="modal-header">
				<h6 class="modal-title" id="dailycompletemodaldropLabel">Print Credit Note</h6>
				<button type="button" class="close" data-dismiss="modal" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="modal-body">
				<div id="viewreceiptprint"></div>
			</div>
			<div class="modal-footer">
				<button class="btn btn-danger btn-sm fa-pull-right" id="btnreceiptprint"><i class="fas fa-print"></i>&nbsp;Print Receipt</button>
			</div>
		</div>
	</div>
</div>

<!-- Modal View Credit Note -->
<div id="creditnoteview">
	<div class="modal fade" id="creditnoteviewmodal" data-backdrop="static" data-keyboard="false" tabindex="-1"
		aria-labelledby="staticBackdropLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="staticBackdropLabel">View Credit Note</h5>
					<button type="button" class="close" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<div class="row">
						<div class="col-12">
							<p style="margin-bottom: 2px;" class="text-left"><span id="creditnotecustomername"></span></p>
							<p style="margin-bottom: 2px;" class="text-left"><span id="creditnotecustomercontact"></span></p>
							<p style="margin-bottom: 2px;" class="text-left"><span id="creditnoteaddress1"></span></p>
							<p style="margin-bottom: 2px;" class="text-left"><span id="creditnoteaddress2"></span></p>
							<p style="margin-bottom: 2px;" class="text-left"><span id="creditnotecity"></span></p>
							<p style="margin-bottom: 2px;" class="text-left"><span id="creditnotestate"></span></p>
						</div>
					</div>
					<div id="creditnoteviewhtml"></div>
					<div class="col-12 text-right">
						<hr>
						<?php if($approvecheck==1){ ?>
						<button id="btncreditnoteapprovereject" class="btn btn-primary btn-sm px-3 mb-2"><i class="fas fa-check mr-2"></i>Approve or Reject</button>
						<?php } ?>
						<input type="hidden" name="creditnoteid" id="creditnoteid">
						<?php if($checkstatus==1){ ?>
						<button id="btncreditnotecheck" class="btn btn-success btn-sm px-3 mb-2"><i class="fas fa-user-check mr-2"></i>Check By</button>
						<?php } ?>
					</div>
					<div class="col-12 text-center">
						<div id="creditnotealertdiv"></div>
					</div>
					<div class="col-12 text-center">
						<div id="creditnotecheckalertdiv"></div>
					</div>
				</div>
			</div>
			<input type="hidden" class="form-control form-control-sm" name="tableId" id="tableId" required readonly>
		</div>
	</div>
</div>

<?php include "include/footerscripts.php"; ?>

<script>
	var addcheck='<?php echo $addcheck; ?>';
	var editcheck='<?php echo $editcheck; ?>';
	var statuscheck='<?php echo $statuscheck; ?>';
	var deletecheck='<?php echo $deletecheck; ?>';

	$(document).ready(function () {
		$('#f_company_id').val('<?php echo ($_SESSION['company_id']); ?>');
		$('#f_company_name').val('<?php echo ($_SESSION['companyname']); ?>');
		$('#f_branch_id').val('<?php echo ($_SESSION['branch_id']); ?>');
		$('#f_branch_name').val('<?php echo ($_SESSION['branchname']); ?>');

		/* ================= credit note list ================= */
		$('#dataTable').DataTable({
			"destroy": true,
			"processing": true,
			"serverSide": true,
			dom: "<'row'<'col-sm-5'B><'col-sm-2'l><'col-sm-5'f>>" + "<'row'<'col-sm-12'tr>>" +
				"<'row'<'col-sm-5'i><'col-sm-7'p>>",
			responsive: true,
			lengthMenu: [
				[10, 25, 50, -1],
				[10, 25, 50, 'All'],
			],
			"buttons": [{
					extend: 'csv',
					className: 'btn btn-success btn-sm',
					title: 'Credit Note Information',
					text: '<i class="fas fa-file-csv mr-2"></i> CSV',
				},
				{
					extend: 'pdf',
					className: 'btn btn-danger btn-sm',
					title: 'Credit Note Information',
					text: '<i class="fas fa-file-pdf mr-2"></i> PDF',
				},
				{
					extend: 'print',
					title: 'Credit Note Information',
					className: 'btn btn-primary btn-sm',
					text: '<i class="fas fa-print mr-2"></i> Print',
					customize: function (win) {
						$(win.document.body).find('table')
							.addClass('compact')
							.css('font-size', 'inherit');
					},
				},
			],
			ajax: {
				url: "<?php echo base_url() ?>scripts/creditnotelist.php",
				type: "POST",
				"data": function (d) {
					return $.extend({}, d, {
						"company_id": '<?php echo ($_SESSION['company_id']); ?>',
					});
				}
			},
			"order": [
				[0, "desc"]
			],
			"columns": [
				{ "data": "creditnoteno" },
				{ "data": "date" },
				{ "data": "inv_no" },
				{ "data": "customer" },
				{
					"className": 'text-right',
					"data": null,
					"render": function (data, type, full) {
						return addCommas(parseFloat(full['subtotal']).toFixed(2));
					}
				},
				{
					"className": 'text-right',
					"data": null,
					"render": function (data, type, full) {
						return addCommas(parseFloat(full['vat_amount']).toFixed(2));
					}
				},
				{
					"className": 'text-right',
					"data": null,
					"render": function (data, type, full) {
						return addCommas(parseFloat(full['nettotal']).toFixed(2));
					}
				},
				{
					"data": "approvestatus_display",
					"render": function (data, type, row) {
						return data;
					}
				},
				{ "data": "approvedby" },
				{ "data": "checkedby" },
				{
					"targets": -1,
					"className": 'text-right',
					"data": null,
					"render": function (data, type, full) {
						var approvestatus = parseInt(full['approvestatus']) || 0;
						var checkstatus = (parseInt(full['checkby']) > 0) ? 1 : 0;
						var button = '';

						// same access rule as before: view / print need the edit permission
						if (editcheck == 1) {
							button += '<button data-toggle="tooltip" data-placement="bottom" title="View Credit Note" ' +
								'class="btn btn-dark btn-sm btnviewCreditNote mr-1" ' +
								'id="' + full['idtbl_credit_note'] + '" ' +
								'data-approvestatus="' + approvestatus + '" ' +
								'data-checkstatus="' + checkstatus + '">' +
								'<i class="fas fa-eye"></i></button>';

							button += '<button data-toggle="tooltip" data-placement="bottom" title="Print Credit Note" ' +
								'class="btn btn-danger btn-sm btnprintReturn mr-1" ' +
								'id="' + full['idtbl_credit_note'] + '">' +
								'<i class="fas fa-file-alt"></i></button>';
						}
						return button;
					}
				}
			],
			drawCallback: function (settings) {
				$('[data-toggle="tooltip"]').tooltip();
			}
		});

		/* ================= create modal: selects ================= */
		$('#customer').select2({
			dropdownParent: $('#modalReturninvoice'),
			width: '100%'
		});

		$('#invoice').select2({
			dropdownParent: $('#modalReturninvoice'),
			placeholder: "Select Invoice",
			width: '100%',
			ajax: {
				url: '<?= base_url("Creditnote/getInvoiceList") ?>',
				type: 'post',
				dataType: 'json',
				delay: 250,
				data: function (params) {
					return {
						searchTerm: params.term,
						customer: $('#customer').val()
					};
				},
				processResults: function (response) {
					return { results: response };
				},
				cache: false
			}
		});

		function resetDispatchFields() {
			$('#dispatchno, #returntype').val('');
			$('#qty, #unitprice, #jobid, #jobno, #job, #comment').val('');
		}

		// customer is only a filter for the invoice list
		$('#customer').on('change', function () {
			$('#invoice').val(null).trigger('change');
		});

		// invoice selected -> load its dispatch numbers and the VAT percentage
		$('#invoice').on('change', function () {
			var id = $(this).val();
			resetDispatchFields();
			$('#dispatchno').html('<option value="">Select</option>');

			if (!id) { return; }

			$.ajax({
				type: "POST",
				url: "<?php echo base_url() ?>Creditnote/fetchDispatchList",
				data: { hideinvoiceid: id },
				dataType: "json",
				success: function (response) {
					var dispatchDropdown = $("#dispatchno");
					dispatchDropdown.empty();
					dispatchDropdown.append('<option value="">Select</option>');

					$.each(response.dispatchList, function (index, item) {
						dispatchDropdown.append('<option value="' + item.id + '">' + item.dispatch_no + '</option>');
					});

					<?php if ($this->session->userdata('company_id') == 3) { ?>
						$("#showVathtml").text("0%");
						$("#showVat").val(0);
					<?php } else { ?>
						$("#showVathtml").text(response.percentage + "%");
						$("#showVat").val(response.percentage);
					<?php } ?>
				},
				error: function () {
					alert("Failed to fetch dispatch numbers!");
				}
			});
		});

		$('#dispatchno').change(function () {
			let dispatchID = $(this).val();

			if (!dispatchID) {
				$('#qty, #unitprice, #jobid, #jobno, #job').val('');
				return;
			}

			$.ajax({
				type: "POST",
				data: { recordID: dispatchID },
				url: '<?php echo base_url() ?>Creditnote/Getjobdetails',
				dataType: 'json',
				success: function (result) {
					$('#qty').val(result.qty);
					$('#unitprice').val(result.unitprice);
					$('#jobid').val(result.job_id);
					$('#jobno').val(result.job_no);
					$('#job').val(result.job);
				}
			});
		});

		/* ================= create modal: add to list ================= */
		function calcTotals() {
			var sum = 0;
			$("#tableorder tbody .total").each(function () {
				sum += parseFloat($(this).text()) || 0;
			});

			var vatPercentage = parseFloat($('#showVat').val()) || 0;
			var vatAmount = (sum * vatPercentage) / 100;
			var totalWithVat = sum + vatAmount;

			$('#divtotal').html('Rs. ' + addCommas(parseFloat(sum).toFixed(2)));
			$('#showtaxAmount').html('Rs. ' + addCommas(parseFloat(vatAmount).toFixed(2)));
			$('#showPrice').html('Rs. ' + addCommas(parseFloat(totalWithVat).toFixed(2)));

			$('#hidetotalorder').val(sum);
			$('#txtShowtaxAmount').val(vatAmount);
			$('#txtShowPrice').val(totalWithVat);

			// the invoice cannot be changed while lines are in the list
			var hasRows = $('#tableorder tbody tr').length > 0;
			$('#invoice, #customer').prop('disabled', hasRows);
		}

		$("#formsubmit").click(function () {
			if (!$("#createorderform")[0].checkValidity()) {
				$("#submitBtn").click();
			} else {
				var unitprice = parseFloat($('#unitprice').val());
				var qty = parseFloat($('#qty').val());
				var comment = $('#comment').val();

				var total = parseFloat(unitprice * qty);
				var showtotal = addCommas(parseFloat(total).toFixed(2));

				$('#tableorder > tbody:last').append('<tr class="pointer"><td>' +
					$('#job').val() + '</td><td>' +
					$("#dispatchno option:selected").text() + '</td><td>' +
					$("#returntype option:selected").text() + '</td><td>' +
					comment + '</td><td class="d-none">' +
					$('#jobid').val() + '</td><td class="d-none">' +
					$('#dispatchno').val() + '</td><td class="d-none">' +
					$('#returntype').val() + '</td><td class="d-none">' +
					unitprice + '</td><td>' + unitprice + '</td><td class="text-center">' +
					qty + '</td><td class="total d-none">' + total + '</td><td class="text-right">' +
					showtotal + '</td><td class="text-right">' +
					'<button type="button" class="btn btn-danger btn-sm btnremoverow"><i class="fas fa-trash-alt"></i></button>' +
					'</td></tr>');

				resetDispatchFields();
				calcTotals();
			}
		});

		$('#tableorder').on('click', '.btnremoverow', function () {
			if (confirm("Are you sure you want to remove this item?")) {
				$(this).closest('tr').remove();
				calcTotals();
			}
		});

		/* ================= create modal: save ================= */
		$('#btncreateorder').click(function () {
			var tbody = $("#tableorder tbody");

			if (tbody.children().length == 0) {
				Swal.fire({ icon: 'warning', title: 'Add at least one item to the list.' });
				return;
			}

			$('#btncreateorder').prop('disabled', true).html('<i class="fas fa-circle-notch fa-spin mr-2"></i> Create Credit Note');

			var jsonObj = [];
			$("#tableorder tbody tr").each(function () {
				var item = {};
				$(this).find('td').each(function (col_idx) {
					item["col_" + (col_idx + 1)] = $(this).text();
				});
				jsonObj.push(item);
			});

			var hideinvoiceID = $('#invoice').val();
			var cndate = $('#cndate').val();
			var remark = $('#remark').val();
			var total = $('#hidetotalorder').val();
			var tax = $('#txtShowtaxAmount').val();
			var totalwithtax = $('#txtShowPrice').val();
			var f_company_id = $('#f_company_id').val();
			var f_branch_id = $('#f_branch_id').val();

			Swal.fire({
				title: "",
				html: '<div class="div-spinner"><div class="custom-loader"></div></div>',
				allowOutsideClick: false,
				showConfirmButton: false,
				backdrop: "rgba(255, 255, 255, 0.5)",
				customClass: {
					popup: "fullscreen-swal"
				},
				didOpen: () => {
					document.body.style.overflow = "hidden";

					$.ajax({
						type: "POST",
						data: {
							tableData: jsonObj,
							hideinvoiceID: hideinvoiceID,
							total: total,
							tax: tax,
							totalwithtax: totalwithtax,
							f_company_id: f_company_id,
							f_branch_id: f_branch_id,
							cndate: cndate,
							remark: remark
						},
						url: 'Creditnote/Returninvoiceinsertupdate',
						success: function (result) {
							Swal.close();
							document.body.style.overflow = "auto";

							var response = JSON.parse(result);
							if (response.status == 1) {
								$('#modalReturninvoice').modal('hide');
								Swal.fire({
									icon: "success",
									title: "Credit Note Created!",
									text: "Credit Note successfully!",
									timer: 2000,
									showConfirmButton: false
								}).then(() => {
									window.location.reload();
								});
							} else {
								$('#btncreateorder').prop('disabled', false).html('<i class="fas fa-save"></i>&nbsp;Create Credit Note');
								Swal.fire({
									icon: "error",
									title: "Error",
									text: "Something went wrong. Please try again later.",
								});
							}
						},
						error: function () {
							Swal.close();
							document.body.style.overflow = "auto";
							$('#btncreateorder').prop('disabled', false).html('<i class="fas fa-save"></i>&nbsp;Create Credit Note');
							Swal.fire({
								icon: "error",
								title: "Error",
								text: "Something went wrong. Please try again later.",
							});
						}
					});
				},
			});
		});

		// clear the create modal when it closes
		$('#modalReturninvoice').on('hidden.bs.modal', function () {
			$('#createorderform')[0].reset();
			$('#customer, #invoice').prop('disabled', false);
			$('#customer').val('').trigger('change.select2');
			$('#invoice').val(null).trigger('change.select2');
			$('#dispatchno').html('<option value="">Select</option>');
			$('#qty, #unitprice, #jobid, #jobno, #job, #comment').val('');
			$('#tableorder tbody').empty();
			$('#remark').val('');
			$('#divtotal, #showtaxAmount, #showPrice').html('0.00');
			$('#showVathtml').text('%');
			$('#hidetotalorder, #showVat, #txtShowtaxAmount, #txtShowPrice').val('');
			$('#btncreateorder').prop('disabled', false).html('<i class="fas fa-save"></i>&nbsp;Create Credit Note');
		});

		/* ================= view / approve / check ================= */
		$(document).on("click", ".btnviewCreditNote", function () {
			var id = $(this).attr('id');
			var approvestatus = $(this).data('approvestatus');
			var checkstatus = $(this).data('checkstatus');
			$('#creditnoteviewmodal').modal('show');
			$('#creditnoteid').val(id);
			$.ajax({
				type: "POST",
				data: {
					recordID: id
				},
				url: '<?php echo base_url() ?>Creditnote/GetCreditNoteDetails',
				success: function (result) {
					$('#creditnoteviewhtml').html(result);

					if (approvestatus > 0) {
						$('#btncreditnoteapprovereject').addClass('d-none').prop('disabled', true);
						if (approvestatus == 1) {
							$('#creditnotealertdiv').html('<div class="alert alert-success" role="alert"><i class="fas fa-check-circle mr-2"></i> Credit Note approved</div>');
						} else if (approvestatus == 2) {
							$('#creditnotealertdiv').html('<div class="alert alert-danger" role="alert"><i class="fas fa-times-circle mr-2"></i> Credit Note rejected</div>');
						}
					} else {
						if (checkstatus == 0) {
							$('#btncreditnoteapprovereject').addClass('d-none').prop('disabled', true);
							$('#btncreditnotecheck').removeClass('d-none').prop('disabled', false);
						} else {
							$('#btncreditnoteapprovereject').removeClass('d-none').prop('disabled', false);
							$('#btncreditnotecheck').addClass('d-none').prop('disabled', true);
						}
					}

					if (checkstatus > 0) {
						$('#btncreditnotecheck').addClass('d-none').prop('disabled', true);
						if (checkstatus == 1) {
							$('#creditnotecheckalertdiv').html('<div class="alert alert-secondary" role="alert"><i class="fas fa-check-circle mr-2"></i> Credit Note checked</div>');
						}
					}
				}
			});
		});

		$(document).on("click", ".btnprintReturn", function () {
			var id = $(this).attr('id');

			$('#modalprintinvoice').modal('show');
			$('#viewreceiptprint').html('<div class="card border-0 shadow-none bg-transparent"><div class="card-body text-center"><img src="images/spinner.gif" alt="" srcset=""></div></div>');

			$.ajax({
				type: "POST",
				data: {
					recordID: id
				},
				url: "<?php echo base_url() ?>Creditnote/Getinvoiceprint",
				success: function (result) {
					$('#viewreceiptprint').html(result);
				}
			});
		});

		$(document).on("click", "#btncreditnoteapprovereject", function () {
			Swal.fire({
				title: "Do you want to approve this Credit Note?",
				showDenyButton: true,
				showCancelButton: true,
				confirmButtonText: "Approve",
				denyButtonText: "Reject"
			}).then((result) => {
				if (result.isConfirmed) {
					var confirmnot = 1;
					approvecreditnote(confirmnot);
				} else if (result.isDenied) {
					var confirmnot = 2;
					approvecreditnote(confirmnot);
				}
			});
		});

		function approvecreditnote(confirmnot) {
			Swal.fire({
				title: '',
				html: '<div class="div-spinner"><div class="custom-loader"></div></div>',
				allowOutsideClick: false,
				showConfirmButton: false,
				backdrop: 'rgba(255, 255, 255, 0.5)',
				customClass: {
					popup: 'fullscreen-swal'
				},
				didOpen: () => {
					document.body.style.overflow = 'hidden';

					$.ajax({
						type: "POST",
						data: {
							recordID: $('#creditnoteid').val(),
							confirmnot: confirmnot
						},
						url: '<?php echo base_url() ?>Creditnote/Creditnoteapprove',
						success: function (result) {
							Swal.close();
							document.body.style.overflow = 'auto';
							var obj = JSON.parse(result);
							if (obj.status == 1) {
								actionreload(obj.action);
							} else {
								action(obj.action);
							}
						},
						error: function () {
							Swal.close();
							document.body.style.overflow = 'auto';
							Swal.fire({
								icon: "error",
								title: "Error",
								text: "Something went wrong. Please try again later.",
							});
						}
					});
				}
			});
		}

		$(document).on("click", "#btncreditnotecheck", function () {
			Swal.fire({
				title: "Do you want to check this Credit Note?",
				showDenyButton: true,
				showCancelButton: false,
				confirmButtonText: "Check"
			}).then((result) => {
				if (result.isConfirmed) {
					var confirmnot = 1;
					checkcreditnote(confirmnot);
				}
			});
		});

		function checkcreditnote(confirmnot) {
			Swal.fire({
				title: '',
				html: '<div class="div-spinner"><div class="custom-loader"></div></div>',
				allowOutsideClick: false,
				showConfirmButton: false,
				backdrop: 'rgba(255, 255, 255, 0.5)',
				customClass: {
					popup: 'fullscreen-swal'
				},
				didOpen: () => {
					document.body.style.overflow = 'hidden';

					$.ajax({
						type: "POST",
						data: {
							creditnoteid: $('#creditnoteid').val()
						},
						url: '<?php echo base_url() ?>Creditnote/Creditnotecheckstatus',
						success: function (result) {
							Swal.close();
							document.body.style.overflow = 'auto';
							var obj = JSON.parse(result);
							if (obj.status == 1) {
								actionreload(obj.action);
							} else {
								action(obj.action);
							}
						},
						error: function () {
							Swal.close();
							document.body.style.overflow = 'auto';
							Swal.fire({
								icon: "error",
								title: "Error",
								text: "Something went wrong. Please try again later.",
							});
						}
					});
				}
			});
		}

		$('#creditnoteviewmodal').on('hidden.bs.modal', function () {
			$('#creditnotealertdiv').html('');
			$('#creditnotecheckalertdiv').html('');
			$('#btncreditnoteapprovereject').removeClass('d-none').prop('disabled', false);
			$('#btncreditnotecheck').removeClass('d-none').prop('disabled', false);
		});

		document.getElementById('btnreceiptprint').addEventListener("click", print);
	});

	function print() {
		printJS({
			printable: 'viewreceiptprint',
			type: 'html',
			style: '@page { size: A4 portrait; margin:0.25cm; }',
			targetStyles: ['*']
		})
	}

	function printJS(config) {
		var printWindow = window.open('', '_blank');
		var printContent = document.getElementById(config.printable).innerHTML;
		printWindow.document.write('<html><head><title>Print Credit Note</title>');
		printWindow.document.write('<style>');
		printWindow.document.write('body { font-family: Arial, sans-serif; font-size: 12px; margin: 0; padding: 10px; }');
		printWindow.document.write('table { width: 100%; border-collapse: collapse; margin: 10px 0; }');
		printWindow.document.write('th, td { border: 1px solid #333; padding: 8px; text-align: left; }');
		printWindow.document.write('th { background-color: #f0f0f0; font-weight: bold; }');
		printWindow.document.write('tr:nth-child(even) { background-color: #fbfbfb; }');
		printWindow.document.write('.text-right { text-align: right; }');
		printWindow.document.write('.text-center { text-align: center; }');
		printWindow.document.write('@media print { body { margin: 0; padding: 5px; } }');
		printWindow.document.write('</style></head><body>');
		printWindow.document.write(printContent);
		printWindow.document.write('</body></html>');
		printWindow.document.close();
		setTimeout(function() { printWindow.print(); }, 100);
	}

	function addCommas(nStr) {
		nStr += '';
		x = nStr.split('.');
		x1 = x[0];
		x2 = x.length > 1 ? '.' + x[1] : '';
		var rgx = /(\d+)(\d{3})/;
		while (rgx.test(x1)) {
			x1 = x1.replace(rgx, '$1' + ',' + '$2');
		}
		return x1 + x2;
	}
</script>

<?php include "include/footer.php"; ?>