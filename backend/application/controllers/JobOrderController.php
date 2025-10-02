<?php defined('BASEPATH') OR exit('No direct script access allowed');

class JobOrderController extends CI_Controller {

    public $input;
    public $hooks;
    public $config;
    public $uri;
    public $router;
    public $output;
    public $lang;
    public $security;
    public $session;
    public $form_validation;
    public $db;
    public $load;
    public $log;
    public $utf8;

    public function __construct() {
        parent::__construct();
    }

    public function index() {
        $file_path = FCPATH . 'job_orders.json';
    
        if (file_exists($file_path)) {
            $json_data = file_get_contents($file_path);
            header('Content-Type: application/json');
            echo $json_data;
        } else {
            show_404();
        }
    }

    public function create() {
        $input = json_decode(file_get_contents('php://input'), true);
        $vehicleType = $input['vehicle_type'];
        $problemDetails = $input['problem_details'];
        $materialsRequired = $input['materials_required'];

        // Basic validation
        if (empty($vehicleType) || empty($problemDetails) || empty($materialsRequired)) {
            echo json_encode(['error' => 'Missing required fields']);
            return;
        }

        // File path
        $filePath = FCPATH . 'job_orders.json';

        // Read existing data
        $data = [];
        if (file_exists($filePath)) {
            $json = file_get_contents($filePath);
            $data = json_decode($json, true) ?: [];
        }

        // New entry
        $newEntry = [
            'id' => uniqid('REQ'),
            'status' => 'Pending',
            'vehicle' => $vehicleType,
            'problem_details' => $problemDetails,
            'materials_required' => $materialsRequired,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        // Add new item (prepend)
        array_unshift($data, $newEntry);

        // Save back to JSON
        file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT));

        echo json_encode(['message' => 'Job order saved', 'data' => $newEntry]);
    }
}