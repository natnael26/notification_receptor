<?php
defined('BASEPATH') or exit('No direct script access allowed');

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Notifications_api extends CI_Controller
{
    public $hooks;
    public $session;
    public $output;
    public $config;
    public $log;
    public $utf8;
    public $uri;
    public $router;
    public $security;
    public $input;
    public $lang;
    public $loader;
    public $db;

    private $key = 'securedSecretKeyHere';

    public function __construct()
    {
        parent::__construct();
        $this->load->helper('url');
        $this->load->library('session');
        $this->load->database();
        // $this->check_auth();

        $method = $this->router->fetch_method();
        if ($method !== 'login' && $method !== 'logout' && $method !== 'sendNotification' && $method !== 'getNotification') {
            $this->check_auth();
        }
    }

    private function check_auth()
    {
        $headers = apache_request_headers();
        log_message('info', 'auth headers: ' . json_encode($headers));

        // Check for lowercase 'authorization'
        if (isset($headers['authorization'])) {
            $auth_header = $headers['authorization'];
            $token = str_replace('Bearer ', '', $auth_header);
            try {
                // Updated JWT decoding logic
                $decoded = JWT::decode($token, new Key($this->key, 'HS256'));
                $this->session->set_userdata('user_id', $decoded->user_id);
            } catch (Exception $e) {
                header("HTTP/1.1 401 Unauthorized");
                echo json_encode(['message' => 'Invalid or expired token']);
                exit();
            }
        } else {
            header("HTTP/1.1 401 Unauthorized");
            echo json_encode(['message' => 'Token not provided']);
            exit();
        }
    }


    public function generate_token($user_id)
    {
        $issued_at = time();
        $expiration_time = $issued_at + 3600;
        $payload = array(
            "user_id" => $user_id,
            "iat" => $issued_at,
            "exp" => $expiration_time
        );

        $jwt = JWT::encode($payload, $this->key, 'HS256');
        return $jwt;
    }

    // i add this method here for login which should be placed in the  login controller
    public function login()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $username = $input['username'] ?? '';
        $password = $input['password'] ?? '';

        // this is sample username and password for testing
        if ($username == 'test' && $password == 'password') {
            $user_id = 1;  // Set a valid user ID after authentication
            $token = $this->generate_token($user_id);
            echo json_encode(['token' => $token]);
        } else {
            header("HTTP/1.1 401 Unauthorized");
            echo json_encode(['message' => 'Invalid credentials']);
        }
    }

    public function logout()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        log_message('info', 'Logout input: ' . json_encode($input));
        $token = $input['token'] ?? '';

        if (empty($token)) {
            header("HTTP/1.1 400 Bad Request");
            echo json_encode(['message' => 'Token is required']);
            return;
        }

        // include('conn_f.php');
        // $blacklisted_at = date('Y-m-d H:i:s');
        // $query = "INSERT INTO blacklisted_tokens (token, blacklisted_at) VALUES ('$token', '$blacklisted_at')";

        // if (mysqli_query($link, $query)) {
        echo json_encode(['message' => 'Logged out successfully']);
        // } else {
        //     header("HTTP/1.1 500 Internal Server Error");
        //     echo json_encode(['message' => 'Failed to log out']);
        // }
    }


    // GET /api/notifications/count
    public function count()
    {
        $username = $this->session->userdata['logged_in']['username'];
        $role = $this->session->userdata['logged_in']['role'];

        $total = $this->calculate_notifications($username, $role);

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['total_notifications' => $total]));
    }

    // GET /api/notifications
    public function index()
    {
        // $username = $this->session->userdata['logged_in']['username'];
        // $role = $this->session->userdata['logged_in']['role'];

        //commented this out for the sample json to be returned
        // $notifications = $this->get_notifications_list($username, $role);

        // Sample notification data (replace this with actual data you want to send)
        $notifications = [
            [
                'id' => 'notif_001',
                'type' => 'payment_check_request',
                'count' => 2,
                'title' => 'Payment Check Requests',
                'url' => base_url('BMS/payment_check_requests')
            ],
            [
                'id' => 'notif_002',
                'type' => 'driver_update',
                'count' => 1,
                'title' => 'Driver Updates Needed',
                'url' => base_url('BMS/driver_updates')
            ],
            [
                'id' => 'notif_003',
                'type' => 'driver_update',
                'count' => 3,
                'title' => 'Driver Updates Needed',
                'url' => base_url('BMS/driver_updates')
            ],
            [
                'id' => 'notif_004',
                'type' => 'driver_update',
                'count' => 4,
                'title' => 'Driver Updates Needed',
                'url' => base_url('BMS/driver_updates')
            ]
        ];

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($notifications));
    }

    private function calculate_notifications($username, $role)
    {
        include('conn_f.php');
        $total_notice = 0;

        // Implement all your notification counting logic here
        // Similar to your existing code but return counts

        // Payment check requests
        $query_payment = mysqli_query($link, "SELECT * FROM sam_payment WHERE status='Requested'");
        while ($row_payment = mysqli_fetch_array($query_payment)) {
            $el_date = strtotime("+" . ($row_payment['period'] + 0) . " days", strtotime($row_payment['created_at']));
            $el_date_new = date("Y-m-d", $el_date);
            $diff = $this->dateDiff($db_date, $el_date_new);

            if ($diff < 3) {
                $total_notice++;
            }
        }

        // Driver updates
        $query_driver = mysqli_query($link, "SELECT * FROM sam_delivery WHERE d_name_val='need_just'");
        $driver_name = mysqli_num_rows($query_driver);
        if ($driver_name > 0) {
            $total_notice += $driver_name;
        }

        // Payment approvals
        $query_p_approve = mysqli_query($link, "SELECT * FROM sam_payment WHERE status='Checked'");
        $approve_payment = mysqli_num_rows($query_p_approve);
        if ($approve_payment > 0) {
            $total_notice += $approve_payment;
        }

        // Sales order document
        $query_sales_order = mysqli_query($link, "SELECT * FROM sam_sales_order WHERE status='Approved' AND p_doc=''");
        $sales_order = mysqli_num_rows($query_sales_order);
        if ($sales_order > 0) {
            $total_notice += $sales_order;
        }

        // Sales order check
        $query_sales_order_check = mysqli_query($link, "SELECT * FROM sam_sales_order WHERE status='Done' AND p_doc=''");
        $sales_order_check = mysqli_num_rows($query_sales_order_check);
        if ($sales_order_check > 0) {
            $total_notice += $sales_order_check;
        }

        // Sales order approval
        $query_sales_order_approve = mysqli_query($link, "SELECT * FROM sam_sales_order WHERE status='Checked' AND p_doc=''");
        $sales_order_approve = mysqli_num_rows($query_sales_order_approve);
        if ($sales_order_approve > 0) {
            $total_notice += $sales_order_approve;
        }

        // Discount approval
        $query_discount = mysqli_query($link, "SELECT * FROM sam_sales_order WHERE d_status='requested'");
        $discount_approve = mysqli_num_rows($query_discount);
        if ($discount_approve > 0) {
            $total_notice += $discount_approve;
        }

        // GIT price update
        $query_g_update = mysqli_query($link, "SELECT * FROM sam_git WHERE r_status='requested'");
        $g_update = mysqli_num_rows($query_g_update);
        if ($g_update > 0) {
            $total_notice += $g_update;
        }

        // Transporter agreement
        $query_trans = mysqli_query($link, "SELECT * FROM sam_transporter_agg WHERE status='Done' OR status='updated'");
        $transporter = mysqli_num_rows($query_trans);
        if ($transporter > 0) {
            $total_notice += $transporter;
        }

        // Sales order payment request (Checked)
        $query_r = mysqli_query($link, "SELECT * FROM sam_sales_order_c WHERE status='Checked'");
        $payment_request = mysqli_num_rows($query_r);
        if ($payment_request > 0) {
            $total_notice += $payment_request;
        }

        // Sales order payment request (Done)
        $query_r2 = mysqli_query($link, "SELECT * FROM sam_sales_order_c WHERE status='Done'");
        $payment_request2 = mysqli_num_rows($query_r2);
        if ($payment_request2 > 0) {
            $total_notice += $payment_request2;
        }

        // Transporter payment (Checked)
        $query_t = mysqli_query($link, "SELECT * FROM sam_transporter_payment_net WHERE status='Checked' GROUP BY tp_no");
        $transporter_payment = mysqli_num_rows($query_t);
        if ($transporter_payment > 0) {
            $total_notice += $transporter_payment;
        }

        // Transporter payment (Done)
        $query_t2 = mysqli_query($link, "SELECT * FROM sam_transporter_payment_net WHERE status='Done' GROUP BY tp_no");
        $transporter_payment2 = mysqli_num_rows($query_t2);
        if ($transporter_payment2 > 0) {
            $total_notice += $transporter_payment2;
        }

        // GIT notifications
        $query_g = mysqli_query($link, "SELECT * FROM sam_git WHERE d_id='' AND d_balance > 0");
        $git_notify = mysqli_num_rows($query_g);
        if ($git_notify > 0) {
            $total_notice += $git_notify;
        }

        // Advance COB notifications
        $to_day = date('Y-m-d');
        $cob_count = 0;
        $query_date = mysqli_query($link, "SELECT * FROM sam_date_range WHERE ('$to_day' BETWEEN from_date AND to_date)");

        if (mysqli_num_rows($query_date) > 0) {
            $row_date = mysqli_fetch_array($query_date);
            $from_date = $row_date['from_date'];
            $to_date = $row_date['to_date'];
            $month = $row_date['month'];
            $add = 5; // Days before expiration
            $el_date = strtotime("-" . $add . " days", strtotime($to_date));
            $el_date_new = date("Y-m-d", $el_date);

            $query_p = mysqli_query($link, "SELECT * FROM sam_payment WHERE p_type='advance' AND advance_status='' AND status='Approved'");

            while ($row_p = mysqli_fetch_array($query_p)) {
                $p_id = $row_p['id'];

                $query_un = mysqli_query($link, "SELECT * FROM sam_iho WHERE p_id='$p_id' AND status='pending'");
                $query_cob = mysqli_query($link, "SELECT * FROM sam_advance_cob WHERE p_id='$p_id' AND month='$month'");

                if (mysqli_num_rows($query_cob) == 0 && $to_day > $el_date_new && $el_date_new != '' && mysqli_num_rows($query_un) > 0) {
                    $cob_count++;
                }
            }
        }

        if ($cob_count > 0) {
            $total_notice += $cob_count;
        }

        // Purchase requisition approvals
        $query_pr = mysqli_query($link, "SELECT * FROM sam_purchase_requisition WHERE status='Done'");
        $pr_approve = mysqli_num_rows($query_pr);
        if ($pr_approve > 0) {
            $total_notice += $pr_approve;
        }

        // Store requisition approvals
        $query_sr = mysqli_query($link, "SELECT * FROM sam_store_requisition WHERE status='Checked'");
        $sr_approve = mysqli_num_rows($query_sr);
        if ($sr_approve > 0) {
            $total_notice += $sr_approve;
        }

        // Store requisition document notifications
        $query_sr_doc = mysqli_query($link, "SELECT * FROM sam_store_requisition WHERE status='Approved' AND sr_doc=''");
        $sr_doc = mysqli_num_rows($query_sr_doc);
        if ($sr_doc > 0) {
            $total_notice += $sr_doc;
        }

        // Stock balance notifications
        $query_sr_stock = mysqli_query($link, "SELECT * FROM sam_store_requisition WHERE status='Approved' AND sr_doc='Yes' AND stock_status=''");
        $stock_balance = mysqli_num_rows($query_sr_stock);
        if ($stock_balance > 0) {
            $total_notice += $stock_balance;
        }

        // Daily COB notifications
        $query_cob_daily = mysqli_query($link, "SELECT * FROM sam_daily_cob_balance WHERE status='pending'");
        $cob_daily = mysqli_num_rows($query_cob_daily);
        if ($cob_daily > 0) {
            $total_notice += $cob_daily;
        }

        // Transport COB notifications
        $query_trans_cob = mysqli_query($link, "SELECT * FROM sam_trans_cob WHERE status='pending'");
        $trans_daily = mysqli_num_rows($query_trans_cob);
        if ($trans_daily > 0) {
            $total_notice += $trans_daily;
        }

        // Supplier maintenance
        $supplier = mysqli_query($link, "SELECT * FROM sam_supplier WHERE status='InActive'");
        $maintain_supplier = mysqli_num_rows($supplier);

        // Customer maintenance
        $customer = mysqli_query($link, "SELECT * FROM sam_customer WHERE status='InActive'");
        $maintain_customer = mysqli_num_rows($customer);

        // Item maintenance
        $item = mysqli_query($link, "SELECT * FROM sam_item WHERE status='InActive'");
        $maintain_item = mysqli_num_rows($item);

        // Transporter association maintenance
        $trans_assoc = mysqli_query($link, "SELECT * FROM sam_transporter WHERE status='InActive'");
        $maintain_trans_assoc = mysqli_num_rows($trans_assoc);

        // Transporter owner maintenance
        $trans_owner = mysqli_query($link, "SELECT * FROM sam_transporter_truck_owners WHERE status='InActive'");
        $maintain_trans_owner = mysqli_num_rows($trans_owner);

        // Purchaser maintenance
        $purchaser = mysqli_query($link, "SELECT * FROM sam_purchaser WHERE purchaser_status='InActive'");
        $maintain_purchaser = mysqli_num_rows($purchaser);

        // Bank maintenance
        $bank = mysqli_query($link, "SELECT * FROM sam_bank WHERE bank_status='InActive'");
        $maintain_bank = mysqli_num_rows($bank);

        // Add to total notice count
        if ($maintain_supplier > 0) $total_notice++;
        if ($maintain_customer > 0) $total_notice++;
        if ($maintain_item > 0) $total_notice++;
        if ($maintain_trans_assoc > 0) $total_notice++;
        if ($maintain_trans_owner > 0) $total_notice++;
        if ($maintain_purchaser > 0) $total_notice++;
        if ($maintain_bank > 0) $total_notice++;

        // Income approvals (Checked)
        $query_income = mysqli_query($link, "SELECT * FROM sam_income WHERE status='Checked'");
        $income = mysqli_num_rows($query_income);
        if ($income > 0) {
            $total_notice += $income;
        }

        // Income checks (Done)
        $query_income2 = mysqli_query($link, "SELECT * FROM sam_income WHERE status='Done'");
        $income2 = mysqli_num_rows($query_income2);
        if ($income2 > 0) {
            $total_notice += $income2;
        }

        // Income DC approvals (Checked, p_no='')
        $query_income_dc = mysqli_query($link, "SELECT * FROM sam_income_dc WHERE status='Checked' AND p_no=''");
        $approve_dc = mysqli_num_rows($query_income_dc);
        if ($approve_dc > 0) {
            $total_notice += $approve_dc;
        }

        // Income DC approvals (Done, p_no!='')
        $query_income_dc2 = mysqli_query($link, "SELECT * FROM sam_income_dc WHERE status='Done' AND p_no!=''");
        $approve_dc2 = mysqli_num_rows($query_income_dc2);
        if ($approve_dc2 > 0) {
            $total_notice += $approve_dc2;
        }

        // Income DC checks (Done, p_no='')
        $query_income_dc23 = mysqli_query($link, "SELECT * FROM sam_income_dc WHERE status='Done' AND p_no=''");
        $check_dc = mysqli_num_rows($query_income_dc23);
        if ($check_dc > 0) {
            $total_notice += $check_dc;
        }

        // Supplier agreement
        $query_s_agg = mysqli_query($link, "SELECT * FROM sam_supplier_agg WHERE status='Done'");
        $supplier_agg = mysqli_num_rows($query_s_agg);
        if ($supplier_agg > 0) {
            $total_notice += $supplier_agg;
        }

        // Customer agreement
        $query_c_agg = mysqli_query($link, "SELECT * FROM sam_customer_agg WHERE status='Done'");
        $customer_agg = mysqli_num_rows($query_c_agg);
        if ($customer_agg > 0) {
            $total_notice += $customer_agg;
        }

        // Petty cash requests (PCP)
        $query_petty = mysqli_query($link, "SELECT * FROM sam_petty_cash_request WHERE status='Checked' AND type='pcp'");
        $petty_cash = mysqli_num_rows($query_petty);
        if ($petty_cash > 0) {
            $total_notice += $petty_cash;
        }

        // Petty cash requests (Admin)
        $query_petty2 = mysqli_query($link, "SELECT * FROM sam_petty_cash_request WHERE status='Checked' AND type='admin'");
        $petty_cash2 = mysqli_num_rows($query_petty2);
        if ($petty_cash2 > 0) {
            $total_notice += $petty_cash2;
        }

        // External payment approvals (Checked)
        $s_query11 = mysqli_query($link, "SELECT *, SUM(total) FROM sam_ext_payment WHERE status='Checked' GROUP BY p_no");
        $ex_payment = mysqli_num_rows($s_query11);
        if ($ex_payment > 0) {
            $total_notice += $ex_payment;
        }

        // External payment checks (Done)
        $s_query111 = mysqli_query($link, "SELECT *, SUM(total) FROM sam_ext_payment WHERE status='Done' GROUP BY p_no");
        $ex_payment_check = mysqli_num_rows($s_query111);
        if ($ex_payment_check > 0) {
            $total_notice += $ex_payment_check;
        }

        // Bank reconciliation approvals
        $query_recon = mysqli_query($link, "SELECT * FROM sam_bank_reconcilation WHERE status='Checked'");
        $bank_recon_approve = mysqli_num_rows($query_recon);
        if ($bank_recon_approve > 0) {
            $total_notice += $bank_recon_approve;
        }

        // Proforma approvals
        $query_proforma = mysqli_query($link, "SELECT * FROM sam_proforma WHERE status='Checked' GROUP BY pi_no");
        $proforma = mysqli_num_rows($query_proforma);
        if ($proforma > 0) {
            $total_notice += $proforma;
        }

        // Bank transfer approvals
        $query_bt = mysqli_query($link, "SELECT * FROM sam_bank_transfer WHERE status='Checked'");
        $bank_transfer = mysqli_num_rows($query_bt);
        if ($bank_transfer > 0) {
            $total_notice += $bank_transfer;
        }

        // PDC (Post-Dated Cheques)
        $query_pdc = mysqli_query($link, "SELECT * FROM sam_payment WHERE balance_type='Credit' AND payment_status='NotPaid' AND status='Approved'");
        $pdc = mysqli_num_rows($query_pdc);
        if ($pdc > 0) {
            $total_notice += $pdc;
        }

        // DIT (Direct Income Transactions)
        $query_dit = mysqli_query($link, "SELECT * FROM sam_income WHERE income_status='NotPaid' AND status='Approved'");
        $dit = mysqli_num_rows($query_dit);

        $query_dit2 = mysqli_query($link, "SELECT * FROM sam_income_dc WHERE income_status='NotPaid' AND status='Approved'");
        $dit += mysqli_num_rows($query_dit2);

        if ($dit > 0) {
            $total_notice += $dit;
        }

        // PO merge approvals
        $query_po_merge = mysqli_query($link, "SELECT * FROM sam_purchase_order WHERE mr_status='requested' GROUP BY mr_no");
        $po_merge = mysqli_num_rows($query_po_merge);
        if ($po_merge > 0) {
            $total_notice += $po_merge;
        }

        // PO Doc notifications
        $query_po_doc = mysqli_query($link, "SELECT * FROM sam_purchase_order WHERE d_r='' AND status='Done'");
        $po_doc = mysqli_num_rows($query_po_doc);
        if ($po_doc > 0) {
            $total_notice += $po_doc;
        }

        return $total_notice;
    }

    private function get_notifications_list($username, $role)
    {
        include('conn_f.php');
        $notifications = [];



        // Insurance renewals
        $query_policy = mysqli_query($link, "SELECT * FROM sam_insurance_policy WHERE status='Approved'");
        $insurance_count = 0;
        $db_date = date('Y-m-d');

        while ($row_policy = mysqli_fetch_array($query_policy)) {
            $el_date = strtotime("+" . ($row_policy['period'] + 0) . " days", strtotime($row_policy['issued_date']));
            $el_date_new = date("Y-m-d", $el_date);
            $diff = $this->dateDiff($db_date, $el_date_new);

            if ($diff < $row_policy['notification']) {
                $insurance_count++;
            }
        }

        if ($insurance_count > 0) {
            $notifications[] = [
                'type' => 'insurance_renewal',
                'count' => $insurance_count,
                'title' => 'Insurance renewal',
                'url' => base_url('BMS/insurance_policy_list')
            ];
        }

        // Add all other notification types similarly...

        // Payment Check Requests
        $query_payment = mysqli_query($link, "SELECT * FROM sam_payment WHERE status='Requested'");
        $payment_count = 0;
        while ($row_payment = mysqli_fetch_array($query_payment)) {
            $el_date = strtotime("+" . ($row_payment['period'] + 0) . " days", strtotime($row_payment['created_at']));
            $el_date_new = date("Y-m-d", $el_date);
            $diff = $this->dateDiff($db_date, $el_date_new);

            if ($diff < 3) {
                $payment_count++;
            }
        }
        if ($payment_count > 0) {
            $notifications[] = [
                'type' => 'payment_check_request',
                'count' => $payment_count,
                'title' => 'Payment Check Requests',
                'url' => base_url('BMS/payment_check_requests')
            ];
        }

        // Driver updates
        $query_driver = mysqli_query($link, "SELECT * FROM sam_delivery WHERE d_name_val='need_just'");
        $driver_count = mysqli_num_rows($query_driver);

        if ($driver_count > 0) {
            $notifications[] = [
                'type' => 'driver_update',
                'count' => $driver_count,
                'title' => 'Driver Updates Needed',
                'url' => base_url('BMS/driver_updates')
            ];
        }

        // Payment approvals
        $query_payment_approve = mysqli_query($link, "SELECT * FROM sam_payment WHERE status='Checked'");
        $approve_payment = mysqli_num_rows($query_payment_approve);

        if ($driver_count > 0) {
            $notifications[] = [
                'type' => 'payment_approval',
                'count' => $approve_payment,
                'title' => 'Payment Approvals Needed',
                'url' => base_url('BMS/payment_approvals')
            ];
        }

        // Sales order document
        $query_sales_order = mysqli_query($link, "SELECT * FROM sam_sales_order WHERE status='Approved' AND p_doc=''");
        $sales_order = mysqli_num_rows($query_sales_order);

        if ($sales_order > 0) {
            $notifications[] = [
                'type' => 'sales_order_document',
                'count' => $sales_order,
                'title' => 'Sales Order Documents Missing',
                'url' => base_url('BMS/sales_order_documents')
            ];
        }

        // Sales order check
        $query_sales_order_check = mysqli_query($link, "SELECT * FROM sam_sales_order WHERE status='Done' AND p_doc=''");
        $sales_order_check = mysqli_num_rows($query_sales_order_check);

        if ($sales_order_check > 0) {
            $notifications[] = [
                'type' => 'sales_order_check',
                'count' => $sales_order_check,
                'title' => 'Sales Order Checks Needed',
                'url' => base_url('BMS/sales_order_checks')
            ];
        }

        // Sales order approval
        $query_sales_order_approve = mysqli_query($link, "SELECT * FROM sam_sales_order WHERE status='Checked' AND p_doc=''");
        $sales_order_approve = mysqli_num_rows($query_sales_order_approve);

        if ($sales_order_approve > 0) {
            $notifications[] = [
                'type' => 'sales_order_approval',
                'count' => $sales_order_approve,
                'title' => 'Sales Order Approvals Needed',
                'url' => base_url('BMS/sales_order_approvals')
            ];
        }

        // Discount approval
        $query_discount = mysqli_query($link, "SELECT * FROM sam_sales_order WHERE d_status='requested'");
        $discount_approve = mysqli_num_rows($query_discount);

        if ($discount_approve > 0) {
            $notifications[] = [
                'type' => 'discount_approval',
                'count' => $discount_approve,
                'title' => 'Discount Approvals Needed',
                'url' => base_url('BMS/discount_approvals')
            ];
        }

        // GIT price update
        $query_g_update = mysqli_query($link, "SELECT * FROM sam_git WHERE r_status='requested'");
        $g_update = mysqli_num_rows($query_g_update);

        if ($g_update > 0) {
            $notifications[] = [
                'type' => 'git_price_update',
                'count' => $g_update,
                'title' => 'GIT Price Updates Needed',
                'url' => base_url('BMS/git_price_updates')
            ];
        }

        // Transporter agreement
        $query_trans = mysqli_query($link, "SELECT * FROM sam_transporter_agg WHERE status='Done' OR status='updated'");
        $transporter = mysqli_num_rows($query_trans);

        if ($transporter > 0) {
            $notifications[] = [
                'type' => 'transporter_agreement',
                'count' => $transporter,
                'title' => 'Transporter Agreements Pending',
                'url' => base_url('BMS/transporter_agreements')
            ];
        }

        // Sales order payment request (Checked)
        $query_r = mysqli_query($link, "SELECT * FROM sam_sales_order_c WHERE status='Checked'");
        $payment_request = mysqli_num_rows($query_r);

        if ($payment_request > 0) {
            $notifications[] = [
                'type' => 'sales_order_payment_approve',
                'count' => $payment_request,
                'title' => 'Sales Order Payment Approvals Needed',
                'url' => base_url('BMS/sales_order_payment_approvals')
            ];
        }

        // Sales order payment request (Done)
        $query_r2 = mysqli_query($link, "SELECT * FROM sam_sales_order_c WHERE status='Done'");
        $payment_request2 = mysqli_num_rows($query_r2);

        if ($payment_request2 > 0) {
            $notifications[] = [
                'type' => 'sales_order_payment_check',
                'count' => $payment_request2,
                'title' => 'Sales Order Payment Checks Needed',
                'url' => base_url('BMS/sales_order_payment_checks')
            ];
        }

        // Transporter payment (Checked)
        $query_t = mysqli_query($link, "SELECT * FROM sam_transporter_payment_net WHERE status='Checked' GROUP BY tp_no");
        $transporter_payment = mysqli_num_rows($query_t);

        if ($transporter_payment > 0) {
            $notifications[] = [
                'type' => 'transporter_payment_approve',
                'count' => $transporter_payment,
                'title' => 'Transporter Payment Approvals Needed',
                'url' => base_url('BMS/transporter_payment_approvals')
            ];
        }

        // Transporter payment (Done)
        $query_t2 = mysqli_query($link, "SELECT * FROM sam_transporter_payment_net WHERE status='Done' GROUP BY tp_no");
        $transporter_payment2 = mysqli_num_rows($query_t2);

        if ($transporter_payment2 > 0) {
            $notifications[] = [
                'type' => 'transporter_payment_check',
                'count' => $transporter_payment2,
                'title' => 'Transporter Payment Checks Needed',
                'url' => base_url('BMS/transporter_payment_checks')
            ];
        }

        // GIT notifications
        $query_g = mysqli_query($link, "SELECT * FROM sam_git WHERE d_id='' AND d_balance > 0");
        $git_notify = mysqli_num_rows($query_g);

        if ($git_notify > 0) {
            $notifications[] = [
                'type' => 'git_notification',
                'count' => $git_notify,
                'title' => 'GIT Notifications',
                'url' => base_url('BMS/git_notifications')
            ];
        }

        // Advance COB notifications
        $to_day = date('Y-m-d');
        $cob_count = 0;
        $query_date = mysqli_query($link, "SELECT * FROM sam_date_range WHERE ('$to_day' BETWEEN from_date AND to_date)");

        if (mysqli_num_rows($query_date) > 0) {
            $row_date = mysqli_fetch_array($query_date);
            $from_date = $row_date['from_date'];
            $to_date = $row_date['to_date'];
            $month = $row_date['month'];
            $add = 5; // Days before expiration
            $el_date = strtotime("-" . $add . " days", strtotime($to_date));
            $el_date_new = date("Y-m-d", $el_date);

            $query_p = mysqli_query($link, "SELECT * FROM sam_payment WHERE p_type='advance' AND advance_status='' AND status='Approved'");

            while ($row_p = mysqli_fetch_array($query_p)) {
                $p_id = $row_p['id'];

                $query_un = mysqli_query($link, "SELECT * FROM sam_iho WHERE p_id='$p_id' AND status='pending'");
                $query_cob = mysqli_query($link, "SELECT * FROM sam_advance_cob WHERE p_id='$p_id' AND month='$month'");

                if (mysqli_num_rows($query_cob) == 0 && $to_day > $el_date_new && $el_date_new != '' && mysqli_num_rows($query_un) > 0) {
                    $cob_count++;
                }
            }
        }

        if ($cob_count > 0) {
            $notifications[] = [
                'type' => 'advance_cob',
                'count' => $cob_count,
                'title' => 'Advance COB Notifications',
                'url' => base_url('BMS/advance_cob_notifications')
            ];
        }

        // Purchase requisition approvals
        $query_pr = mysqli_query($link, "SELECT * FROM sam_purchase_requisition WHERE status='Done'");
        $pr_approve = mysqli_num_rows($query_pr);

        if ($pr_approve > 0) {
            $notifications[] = [
                'type' => 'purchase_requisition_approval',
                'count' => $pr_approve,
                'title' => 'Purchase Requisition Approvals Needed',
                'url' => base_url('BMS/purchase_requisition_approvals')
            ];
        }

        // Store requisition approvals
        $query_sr = mysqli_query($link, "SELECT * FROM sam_store_requisition WHERE status='Checked'");
        $sr_approve = mysqli_num_rows($query_sr);

        if ($sr_approve > 0) {
            $notifications[] = [
                'type' => 'store_requisition_approval',
                'count' => $sr_approve,
                'title' => 'Store Requisition Approvals Needed',
                'url' => base_url('BMS/store_requisition_approvals')
            ];
        }

        // Store requisition document notifications
        $query_sr_doc = mysqli_query($link, "SELECT * FROM sam_store_requisition WHERE status='Approved' AND sr_doc=''");
        $sr_doc = mysqli_num_rows($query_sr_doc);

        if ($sr_doc > 0) {
            $notifications[] = [
                'type' => 'store_requisition_document',
                'count' => $sr_doc,
                'title' => 'Store Requisition Documents Missing',
                'url' => base_url('BMS/store_requisition_documents')
            ];
        }

        // Stock balance notifications
        $query_sr_stock = mysqli_query($link, "SELECT * FROM sam_store_requisition WHERE status='Approved' AND sr_doc='Yes' AND stock_status=''");
        $stock_balance = mysqli_num_rows($query_sr_stock);

        if ($stock_balance > 0) {
            $notifications[] = [
                'type' => 'stock_balance',
                'count' => $stock_balance,
                'title' => 'Stock Balance Updates Needed',
                'url' => base_url('BMS/stock_balance_updates')
            ];
        }

        // Daily COB notifications
        $query_cob_daily = mysqli_query($link, "SELECT * FROM sam_daily_cob_balance WHERE status='pending'");
        $cob_daily = mysqli_num_rows($query_cob_daily);

        if ($cob_daily > 0) {
            $notifications[] = [
                'type' => 'daily_cob',
                'count' => $cob_daily,
                'title' => 'Daily COB Approvals Needed',
                'url' => base_url('BMS/daily_cob_approvals')
            ];
        }

        // Transport COB notifications
        $query_trans_cob = mysqli_query($link, "SELECT * FROM sam_trans_cob WHERE status='pending'");
        $trans_daily = mysqli_num_rows($query_trans_cob);

        if ($trans_daily > 0) {
            $notifications[] = [
                'type' => 'transport_cob',
                'count' => $trans_daily,
                'title' => 'Transport COB Approvals Needed',
                'url' => base_url('BMS/transport_cob_approvals')
            ];
        }

        // Supplier maintenance
        $supplier = mysqli_query($link, "SELECT * FROM sam_supplier WHERE status='InActive'");
        $maintain_supplier = mysqli_num_rows($supplier);

        if ($maintain_supplier > 0) {
            $notifications[] = [
                'type' => 'supplier_maintenance',
                'count' => $maintain_supplier,
                'title' => 'Supplier Maintenance Needed',
                'url' => base_url('BMS/supplier_maintenance')
            ];
        }

        // Customer maintenance
        $customer = mysqli_query($link, "SELECT * FROM sam_customer WHERE status='InActive'");
        $maintain_customer = mysqli_num_rows($customer);

        if ($maintain_customer > 0) {
            $notifications[] = [
                'type' => 'customer_maintenance',
                'count' => $maintain_customer,
                'title' => 'Customer Maintenance Needed',
                'url' => base_url('BMS/customer_maintenance')
            ];
        }

        // Item maintenance
        $item = mysqli_query($link, "SELECT * FROM sam_item WHERE status='InActive'");
        $maintain_item = mysqli_num_rows($item);

        if ($maintain_item > 0) {
            $notifications[] = [
                'type' => 'item_maintenance',
                'count' => $maintain_item,
                'title' => 'Item Maintenance Needed',
                'url' => base_url('BMS/item_maintenance')
            ];
        }

        // Transporter association maintenance
        $trans_assoc = mysqli_query($link, "SELECT * FROM sam_transporter WHERE status='InActive'");
        $maintain_trans_assoc = mysqli_num_rows($trans_assoc);

        if ($maintain_trans_assoc > 0) {
            $notifications[] = [
                'type' => 'transporter_association_maintenance',
                'count' => $maintain_trans_assoc,
                'title' => 'Transporter Association Maintenance Needed',
                'url' => base_url('BMS/transporter_association_maintenance')
            ];
        }

        // Transporter owner maintenance
        $trans_owner = mysqli_query($link, "SELECT * FROM sam_transporter_truck_owners WHERE status='InActive'");
        $maintain_trans_owner = mysqli_num_rows($trans_owner);

        if ($maintain_trans_owner > 0) {
            $notifications[] = [
                'type' => 'transporter_owner_maintenance',
                'count' => $maintain_trans_owner,
                'title' => 'Transporter Owner Maintenance Needed',
                'url' => base_url('BMS/transporter_owner_maintenance')
            ];
        }

        // Purchaser maintenance
        $purchaser = mysqli_query($link, "SELECT * FROM sam_purchaser WHERE purchaser_status='InActive'");
        $maintain_purchaser = mysqli_num_rows($purchaser);

        if ($maintain_purchaser > 0) {
            $notifications[] = [
                'type' => 'purchaser_maintenance',
                'count' => $maintain_purchaser,
                'title' => 'Purchaser Maintenance Needed',
                'url' => base_url('BMS/purchaser_maintenance')
            ];
        }

        // Bank maintenance
        $bank = mysqli_query($link, "SELECT * FROM sam_bank WHERE bank_status='InActive'");
        $maintain_bank = mysqli_num_rows($bank);

        if ($maintain_bank > 0) {
            $notifications[] = [
                'type' => 'bank_maintenance',
                'count' => $maintain_bank,
                'title' => 'Bank Maintenance Needed',
                'url' => base_url('BMS/bank_maintenance')
            ];
        }

        // Income approvals (Checked)
        $query_income = mysqli_query($link, "SELECT * FROM sam_income WHERE status='Checked'");
        $income = mysqli_num_rows($query_income);

        if ($income > 0) {
            $notifications[] = [
                'type' => 'income_approval',
                'count' => $income,
                'title' => 'Income Approvals Needed',
                'url' => base_url('BMS/income_approvals')
            ];
        }

        // Income checks (Done)
        $query_income2 = mysqli_query($link, "SELECT * FROM sam_income WHERE status='Done'");
        $income2 = mysqli_num_rows($query_income2);

        if ($income2 > 0) {
            $notifications[] = [
                'type' => 'income_check',
                'count' => $income2,
                'title' => 'Income Checks Needed',
                'url' => base_url('BMS/income_checks')
            ];
        }

        // Income DC approvals (Checked, p_no='')
        $query_income_dc = mysqli_query($link, "SELECT * FROM sam_income_dc WHERE status='Checked' AND p_no=''");
        $approve_dc = mysqli_num_rows($query_income_dc);

        if ($approve_dc > 0) {
            $notifications[] = [
                'type' => 'income_dc_approval',
                'count' => $approve_dc,
                'title' => 'Income DC Approvals Needed',
                'url' => base_url('BMS/income_dc_approvals')
            ];
        }

        // Income DC approvals (Done, p_no!='')
        $query_income_dc2 = mysqli_query($link, "SELECT * FROM sam_income_dc WHERE status='Done' AND p_no!=''");
        $approve_dc2 = mysqli_num_rows($query_income_dc2);

        if ($approve_dc2 > 0) {
            $notifications[] = [
                'type' => 'income_dc_done_approval',
                'count' => $approve_dc2,
                'title' => 'Income DC Done Approvals Needed',
                'url' => base_url('BMS/income_dc_done_approvals')
            ];
        }

        // Income DC checks (Done, p_no='')
        $query_income_dc23 = mysqli_query($link, "SELECT * FROM sam_income_dc WHERE status='Done' AND p_no=''");
        $check_dc = mysqli_num_rows($query_income_dc23);

        if ($check_dc > 0) {
            $notifications[] = [
                'type' => 'income_dc_check',
                'count' => $check_dc,
                'title' => 'Income DC Checks Needed',
                'url' => base_url('BMS/income_dc_checks')
            ];
        }

        // Supplier agreement
        $query_s_agg = mysqli_query($link, "SELECT * FROM sam_supplier_agg WHERE status='Done'");
        $supplier_agg = mysqli_num_rows($query_s_agg);

        if ($supplier_agg > 0) {
            $notifications[] = [
                'type' => 'supplier_agreement',
                'count' => $supplier_agg,
                'title' => 'Supplier Agreements Pending',
                'url' => base_url('BMS/supplier_agreements')
            ];
        }

        // Customer agreement
        $query_c_agg = mysqli_query($link, "SELECT * FROM sam_customer_agg WHERE status='Done'");
        $customer_agg = mysqli_num_rows($query_c_agg);

        if ($customer_agg > 0) {
            $notifications[] = [
                'type' => 'customer_agreement',
                'count' => $customer_agg,
                'title' => 'Customer Agreements Pending',
                'url' => base_url('BMS/customer_agreements')
            ];
        }

        // Petty cash requests (PCP)
        $query_petty = mysqli_query($link, "SELECT * FROM sam_petty_cash_request WHERE status='Checked' AND type='pcp'");
        $petty_cash = mysqli_num_rows($query_petty);

        if ($petty_cash > 0) {
            $notifications[] = [
                'type' => 'petty_cash_pcp',
                'count' => $petty_cash,
                'title' => 'Petty Cash PCP Approvals Needed',
                'url' => base_url('BMS/petty_cash_pcp_approvals')
            ];
        }

        // Petty cash requests (Admin)
        $query_petty2 = mysqli_query($link, "SELECT * FROM sam_petty_cash_request WHERE status='Checked' AND type='admin'");
        $petty_cash2 = mysqli_num_rows($query_petty2);

        if ($petty_cash2 > 0) {
            $notifications[] = [
                'type' => 'petty_cash_admin',
                'count' => $petty_cash2,
                'title' => 'Petty Cash Admin Approvals Needed',
                'url' => base_url('BMS/petty_cash_admin_approvals')
            ];
        }

        // External payment approvals (Checked)
        $s_query11 = mysqli_query($link, "SELECT *, SUM(total) FROM sam_ext_payment WHERE status='Checked' GROUP BY p_no");
        $ex_payment = mysqli_num_rows($s_query11);

        if ($ex_payment > 0) {
            $notifications[] = [
                'type' => 'external_payment_approval',
                'count' => $ex_payment,
                'title' => 'External Payment Approvals Needed',
                'url' => base_url('BMS/external_payment_approvals')
            ];
        }

        // External payment checks (Done)
        $s_query111 = mysqli_query($link, "SELECT *, SUM(total) FROM sam_ext_payment WHERE status='Done' GROUP BY p_no");
        $ex_payment_check = mysqli_num_rows($s_query111);

        if ($ex_payment_check > 0) {
            $notifications[] = [
                'type' => 'external_payment_check',
                'count' => $ex_payment_check,
                'title' => 'External Payment Checks Needed',
                'url' => base_url('BMS/external_payment_checks')
            ];
        }

        // Bank reconciliation approvals
        $query_recon = mysqli_query($link, "SELECT * FROM sam_bank_reconcilation WHERE status='Checked'");
        $bank_recon_approve = mysqli_num_rows($query_recon);

        if ($bank_recon_approve > 0) {
            $notifications[] = [
                'type' => 'bank_reconciliation_approval',
                'count' => $bank_recon_approve,
                'title' => 'Bank Reconciliation Approvals Needed',
                'url' => base_url('BMS/bank_reconciliation_approvals')
            ];
        }

        // Proforma approvals
        $query_proforma = mysqli_query($link, "SELECT * FROM sam_proforma WHERE status='Checked' GROUP BY pi_no");
        $proforma = mysqli_num_rows($query_proforma);

        if ($proforma > 0) {
            $notifications[] = [
                'type' => 'proforma_approval',
                'count' => $proforma,
                'title' => 'Proforma Approvals Needed',
                'url' => base_url('BMS/proforma_approvals')
            ];
        }

        // Bank transfer approvals
        $query_bt = mysqli_query($link, "SELECT * FROM sam_bank_transfer WHERE status='Checked'");
        $bank_transfer = mysqli_num_rows($query_bt);

        if ($bank_transfer > 0) {
            $notifications[] = [
                'type' => 'bank_transfer_approval',
                'count' => $bank_transfer,
                'title' => 'Bank Transfer Approvals Needed',
                'url' => base_url('BMS/bank_transfer_approvals')
            ];
        }

        // PDC (Post-Dated Cheques)
        $query_pdc = mysqli_query($link, "SELECT * FROM sam_payment WHERE balance_type='Credit' AND payment_status='NotPaid' AND status='Approved'");
        $pdc = mysqli_num_rows($query_pdc);

        if ($pdc > 0) {
            $notifications[] = [
                'type' => 'post_dated_cheque',
                'count' => $pdc,
                'title' => 'Post-Dated Cheques Pending',
                'url' => base_url('BMS/post_dated_cheques')
            ];
        }

        // DIT (Direct Income Transactions)
        $query_dit = mysqli_query($link, "SELECT * FROM sam_income WHERE income_status='NotPaid' AND status='Approved'");
        $dit = mysqli_num_rows($query_dit);

        $query_dit2 = mysqli_query($link, "SELECT * FROM sam_income_dc WHERE income_status='NotPaid' AND status='Approved'");
        $dit += mysqli_num_rows($query_dit2);

        if ($dit > 0) {
            $notifications[] = [
                'type' => 'direct_income_transaction',
                'count' => $dit,
                'title' => 'Direct Income Transactions Pending',
                'url' => base_url('BMS/direct_income_transactions')
            ];
        }

        // PO merge approvals
        $query_po_merge = mysqli_query($link, "SELECT * FROM sam_purchase_order WHERE mr_status='requested' GROUP BY mr_no");
        $po_merge = mysqli_num_rows($query_po_merge);

        if ($po_merge > 0) {
            $notifications[] = [
                'type' => 'purchase_order_merge',
                'count' => $po_merge,
                'title' => 'Purchase Order Merge Approvals Needed',
                'url' => base_url('BMS/purchase_order_merge_approvals')
            ];
        }

        // PO Doc notifications
        $query_po_doc = mysqli_query($link, "SELECT * FROM sam_purchase_order WHERE d_r='' AND status='Done'");
        $po_doc = mysqli_num_rows($query_po_doc);

        if ($po_doc > 0) {
            $notifications[] = [
                'type' => 'po_document',
                'count' => $po_doc,
                'title' => 'Purchase Order Documents Missing',
                'url' => base_url('BMS/purchase_order_documents')
            ];
        }

        return $notifications;
    }

    private function dateDiff($start, $end)
    {
        $start_ts = strtotime($start);
        $end_ts = strtotime($end);
        $diff = $end_ts - $start_ts;
        return round($diff / 86400);
    }

    // we can use this if we want to manually send notifications by calling this method
    public function sendNotification()
    {
        $this->load->helper('file');

        $title = $this->input->post('title', TRUE) ?? 'New Alert';
        $message = $this->input->post('message', TRUE) ?? 'You have a new notification.';

        $data = [
            'id' => time(),
            'new_notification' => true,
            'title' => $title,
            'message' => $message
        ];

        $filePath = APPPATH . 'notification.json';

        if (write_file($filePath, json_encode($data))) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => 'Notification stored successfully']));
        } else {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => 'Failed to store notification']));
        }
    }

    public function getNotification()
    {
        // Simulate fetching notifications dynamically (same as index) you can add a new array with a unique id to test
        $notifications = [
            [
                'id' => 'notif_001',
                'type' => 'payment_check_request',
                'count' => 2,
                'title' => 'Payment Check Requests',
                'url' => base_url('BMS/payment_check_requests')
            ],
            [
                'id' => 'notif_002',
                'type' => 'driver_update',
                'count' => 1,
                'title' => 'Driver Updates Needed',
                'url' => base_url('BMS/driver_updates')
            ],
            [
                'id' => 'notif_003',
                'type' => 'driver_update',
                'count' => 3,
                'title' => 'Driver Updates Needed',
                'url' => base_url('BMS/driver_updates')
            ],
            [
                'id' => 'notif_004',
                'type' => 'driver_update',
                'count' => 4,
                'title' => 'Driver Updates Needed',
                'url' => base_url('BMS/driver_updates')
            ],
            [
                'id' => 'notif_005',
                'type' => 'driver_update',
                'count' => 4,
                'title' => 'Driver Updates Needed',
                'url' => base_url('BMS/driver_updates')
            ],
            [
                'id' => 'notif_006',
                'type' => 'driver_update',
                'count' => 4,
                'title' => 'Driver Updates Needed',
                'url' => base_url('BMS/driver_updates')
            ],
            [
                'id' => 'notif_008',
                'type' => 'payment_update',
                'count' => 4,
                'title' => 'Payment Check Update',
                'url' => base_url('BMS/payment_updates')
            ]
        ];

        if (!empty($notifications)) {
            $latest = $notifications[0];

            $response = [
                'new_notification' => true,
                'id' => $latest['id'],
                'title' => $latest['title'],
                'message' => 'You have a new notification.',
                'all_notifications' => $notifications
            ];

            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode($response));
            return;
        }

        // No notifications found
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['new_notification' => false]));
    }
}
