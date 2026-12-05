<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pages extends CI_Controller{

    /**
     * Methods accessible without authentication.
     * All other methods require a valid logged-in session.
     */
    private $public_methods = array(
        'log_in',
        'logout',
    );

    /**
     * Only allow POST through to destructive endpoints. Anything else is a
     * 405 — this keeps delete actions from being triggered by links/images.
     */
    private function require_post(){
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Method Not Allowed', 405);
        }
    }

    public function __construct(){
        parent::__construct();

        // Determine the requested method (router segment 2 falls back to 'index')
        $method = $this->router->fetch_method();

        if (!in_array($method, $this->public_methods, true)) {
            if (!$this->session->userdata('logged_in')) {
                // Preserve flash message for UX
                $this->session->set_flashdata('failed', 'Please log in to continue.');

                // For AJAX/JSON requests, return 401 instead of redirect
                if ($this->input->is_ajax_request()) {
                    $this->output
                        ->set_status_header(401)
                        ->set_content_type('application/json')
                        ->set_output(json_encode(array('error' => 'Unauthorized')));
                    return;
                }

                redirect(base_url().'Pages/log_in');
                exit;
            }
        }
    }

    public function view(){

             date_default_timezone_set('Asia/Manila');
             $page = "dashboard";
             $today = date('Y-m-d');

             $data['app'] = $this->Page_model->count_with_cond('appointment','visible',0);
             $data['user'] = $this->Page_model->count_all('users');
             $data['item'] = $this->Page_model->count_all('items');
             $data['ref'] = $this->Page_model->count_all('referrals');

             // Logged-in user record (for greeting)
             $data['current_user'] = $this->db->get_where('users', array('id' => $this->session->userdata('id')))->row();

             // KPIs
             if (table_has_clinic_id('diagnose')) {
                 $this->db->where('clinic_id', current_clinic_id());
             }
             $this->db->where('date', $today);
             $data['seen_today'] = $this->db->count_all_results('diagnose');

             $data['pending_bills']  = $this->Page_model->count_with_cond('diagnose','payment_status',0)->num_rows();
             $data['total_patients'] = $this->Page_model->count_all('patients')->num_rows();

             $this->db->select_sum('amount_due');
             $this->db->where('date', $today);
             if (table_has_clinic_id('sales_summary')) {
                 $this->db->where('clinic_id', current_clinic_id());
             }
             $rev = $this->db->get('sales_summary')->row();
             $data['revenue_today'] = $rev && $rev->amount_due ? (float) $rev->amount_due : 0;

             // Waiting queue (same semantics as the queue page) with patient details
             $this->db->select('appointment.id, appointment.patient_id, appointment.visit_date, appointment.transaction, appointment.age, appointment.bp, appointment.weight');
             $this->db->select('patients.first_name, patients.middle_name, patients.last_name, patients.gender');
             $this->db->from('appointment');
             $this->db->join('patients', 'patients.id = appointment.patient_id', 'left');
             $this->db->where('appointment.visible', 0);
             if (table_has_clinic_id('appointment')) {
                 $this->db->where('appointment.clinic_id', current_clinic_id());
             }
             $this->db->order_by('appointment.id', 'ASC');
             $this->db->limit(7);
             $data['queue_list'] = $this->db->get()->result();

             // Recently diagnosed patients
             $this->db->select('diagnose.id, diagnose.date, diagnose.diagnosis, diagnose.payment_status, diagnose.patient_id');
             $this->db->select('patients.first_name, patients.middle_name, patients.last_name');
             $this->db->select('users.first_name AS doc_first, users.last_name AS doc_last');
             $this->db->from('diagnose');
             $this->db->join('patients', 'patients.id = diagnose.patient_id', 'left');
             $this->db->join('users', 'users.id = diagnose.user_id', 'left');
             if (table_has_clinic_id('diagnose')) {
                 $this->db->where('diagnose.clinic_id', current_clinic_id());
             }
             $this->db->order_by('diagnose.id', 'DESC');
             $this->db->limit(6);
             $data['recent_diagnoses'] = $this->db->get()->result();

             // Calendar month/year (from URL or current)
             $cal_month = (int) ($this->input->get('m') ?: date('n'));
             $cal_year  = (int) ($this->input->get('y') ?: date('Y'));
             if($cal_month < 1 || $cal_month > 12){ $cal_month = (int) date('n'); }

             // Appointment counts for this month grouped by visit_date
             $start = sprintf('%04d-%02d-01', $cal_year, $cal_month);
             $end   = date('Y-m-t', strtotime($start));
             $this->db->select("DATE(visit_date) AS d, COUNT(*) AS c", false);
             if (table_has_clinic_id('appointment')) {
                 $this->db->where('clinic_id', current_clinic_id());
             }
             $this->db->where('DATE(visit_date) >=', $start);
             $this->db->where('DATE(visit_date) <=', $end);
             $this->db->group_by('DATE(visit_date)');
             $rows = $this->db->get('appointment')->result();
             $counts = array();
             foreach($rows as $r){ $counts[$r->d] = (int) $r->c; }
             $data['appointment_counts'] = $counts;
             $data['cal_month'] = $cal_month;
             $data['cal_year']  = $cal_year;

            $this->load->view('templates/header');
            $this->load->view('templates/menu');
            $this->load->view('Pages/'.$page,$data);
            $this->load->view('templates/footer');

    } 

    public function users_list(){
        require_admin();

        $page = "users_list";

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        if($this->input->post('edit')){
            $this->Page_model->change_pass();
            $this->session->set_flashdata('save', 'Successfully Saved');
            redirect(base_url().'Pages/users_list');
        }

        $this->db->select('users.*, s.name AS specialty_name');
        $this->db->from('users');
        $this->db->join('specialties s', 's.id = users.specialty_id', 'left');

        // Superadmin sees every user across clinics, with the clinic name
        if (is_superadmin()) {
            $this->db->select('clinics.name AS clinic_name');
            $this->db->join('clinics', 'users.clinic_id = clinics.id', 'left');
            $data['is_superadmin'] = true;
        } else {
            $this->db->where('users.clinic_id', current_clinic_id());
            $data['is_superadmin'] = false;
        }

        $this->db->order_by('users.id', 'ASC');
        $data['data'] = $this->db->get()->result();

       $this->load->view('templates/header');
       $this->load->view('templates/menu');
       $this->load->view('Pages/'.$page,$data);
       $this->load->view('templates/footer');

    } 
    public function patient_list(){

        $page = "patient_list";
        $data['data'] = $this->Page_model->get_all_patients_optimized();
        $data['total_patients'] = $this->Page_model->count_patients();

    $this->load->view('templates/header');
    $this->load->view('templates/menu');
    $this->load->view('Pages/'.$page,$data);
    $this->load->view('templates/footer');

    } 
    public function patient_add(){

        $this->form_validation->set_error_delimiters('<div class="alert alert-danger alert-dismissible fade show" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        ','</div>');
        $this->form_validation->set_rules('first_name', 'First Name', 'required');
        $this->form_validation->set_rules('email', 'Email Address', 'required|valid_email|is_unique[patients.email]');
        //$this->form_validation->set_rules('termPeriodto', 'Term Period To', 'required');

        $page = "patient_new";

        if($this->form_validation->run() == FALSE){

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Add New Patient"; 
        
        // Get provinces for cascading dropdown from settings_address
        $this->db->select('province');
        $this->db->distinct();
        $this->db->order_by('province', 'ASC');
        $data['provinces'] = $this->db->get('settings_address')->result();

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');

        }else{

            // Generate random password if portal access is enabled
            $plain_password = null;
            if($this->input->post('portal_access') == 1){
                $plain_password = $this->generate_random_password(10);
                $this->session->set_flashdata('plain_password', $plain_password);
            }

            $this->Page_model->insert_patient($plain_password);

            // Send email notification if portal access is enabled
            if($this->input->post('portal_access') == 1 && $plain_password !== null){
                $this->send_patient_portal_email(
                    $this->input->post('email'),
                    $this->input->post('first_name'),
                    $this->input->post('last_name'),
                    $plain_password
                );
            }

            $this->session->set_flashdata('success', ' Successfully saved.' . ($this->input->post('portal_access') == 1 ? ' Portal access credentials sent to patient email.' : ''));
            redirect(base_url().'Pages/patient_list');
        
            
        } 
    }

    private function generate_random_password($length = 10){
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $password = '';
        $char_length = strlen($characters);
        for($i = 0; $i < $length; $i++){
            $password .= $characters[random_int(0, $char_length - 1)];
        }
        return $password;
    }

    private function send_patient_portal_email($email, $first_name, $last_name, $password){
        $this->load->library('email');

        $subject = 'Your Patient Portal Access - Clinic Management System';
        $message = '
            <html>
            <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
                <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
                    <h2 style="color: #1e88e5;">Welcome to Our Clinic Portal</h2>
                    <p>Hello <strong>' . htmlspecialchars($first_name . ' ' . $last_name) . '</strong>,</p>
                    <p>Your patient portal account has been created. You can now access your medical records and appointments online.</p>
                    <div style="background: #f5f5f5; padding: 15px; border-radius: 8px; margin: 20px 0;">
                        <p style="margin: 0;"><strong>Portal Login Credentials:</strong></p>
                        <p style="margin: 5px 0;"><strong>Username:</strong> ' . htmlspecialchars($email) . '</p>
                        <p style="margin: 5px 0;"><strong>Password:</strong> ' . htmlspecialchars($password) . '</p>
                    </div>
                    <p>Please log in at: <a href="' . base_url() . '">' . base_url() . '</a></p>
                    <p style="color: #e53935;"><strong>For security reasons, please change your password after your first login.</strong></p>
                    <p>Thank you,<br>Clinic Management Team</p>
                </div>
            </body>
            </html>
        ';

        $this->email->from('no-reply@depeddavor.com', 'Clinic Management System');
        $this->email->to($email);
        $this->email->subject($subject);
        $this->email->message($message);

        $this->email->send();
    }
    
    public function patient_profile($param){

        

        $page = "patient_profile";

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['p'] = $this->Page_model->one_cond_get_single_row('patients','id',$param);
        if (!$data['p']) {
            show_404();
        }

        // Visit history: diagnose + appointment vitals + attending user + specialty in one query
        $this->db->select('diagnose.*');
        $this->db->select('appointment.visit_date, appointment.age AS visit_age, appointment.bp, appointment.weight, appointment.lmp, appointment.date_of_delivery, appointment.gravida, appointment.abortion, appointment.parity, appointment.living, appointment.transaction');
        $this->db->select('users.first_name AS doc_first, users.middle_name AS doc_middle, users.last_name AS doc_last');
        $this->db->select('specialties.name AS specialty_name');
        $this->db->from('diagnose');
        $this->db->join('appointment', 'appointment.id = diagnose.appointment_id', 'left');
        $this->db->join('users', 'users.id = diagnose.user_id', 'left');
        $this->db->join('specialties', 'specialties.id = diagnose.specialty_id', 'left');
        $this->db->where('diagnose.patient_id', $param);
        if (table_has_clinic_id('diagnose')) {
            $this->db->where('diagnose.clinic_id', current_clinic_id());
        }
        $this->db->order_by('diagnose.id', 'DESC');
        $data['diag'] = $this->db->get()->result();

        // Appointments with no diagnosis yet: still waiting, or cancelled.
        // Without these the profile claims "no medical history" for a patient
        // who has actually been checked in.
        $data['pending'] = $this->Page_model->get_open_appointments($param);

        // Last visit + unpaid count for the hero summary
        $data['visit_count'] = count($data['diag']);
        $data['unpaid_count'] = 0;
        foreach ($data['diag'] as $v) { if ((int) $v->payment_status === 0) { $data['unpaid_count']++; } }
        $data['last_visit'] = $data['diag'] ? ($data['diag'][0]->date ?: $data['diag'][0]->visit_date) : null;

       $this->load->view('templates/header');
       $this->load->view('templates/menu');
       $this->load->view('Pages/'.$page,$data);
       $this->load->view('templates/footer');

    } 

    public function patient_edit($param){

        $this->form_validation->set_error_delimiters('<div class="alert alert-danger alert-dismissible fade show" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        ','</div>');
        $this->form_validation->set_rules('first_name', 'First Name', 'required');
        $this->form_validation->set_rules('email', 'Email Address', 'required|valid_email');
        //$this->form_validation->set_rules('termPeriodto', 'Term Period To', 'required');

        $page = "patient_update";

        if($this->form_validation->run() == FALSE){

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Edit Patient";
        $data['p'] = $this->Page_model->one_cond_get_single_row('patients','id',$param);

        if(empty($data['p'])){
            show_404();
        }

        // Provinces for the cascading address dropdowns
        $this->db->select('province');
        $this->db->distinct();
        $this->db->order_by('province', 'ASC');
        $data['provinces'] = $this->db->get('settings_address')->result();

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');

        }else{

            $this->Page_model->update_patient();
            $this->session->set_flashdata('success', ' Successfully Update.');
            redirect(base_url().'Pages/patient_list');
        
            
        } 
    }

    public function patient_queue(){
        date_default_timezone_set('Asia/Manila'); # add your city to set local time zone

        $page = "patient_queue";

        // Optional date filter: ?date=YYYY-MM-DD
        $filter_date = $this->input->get('date');
        $is_filtered = $filter_date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_date);
        if ($is_filtered) { $data['filter_date'] = $filter_date; }

        // Waiting list: appointments + patient in one query
        $this->db->select('appointment.id, appointment.patient_id, appointment.visit_date, appointment.age, appointment.bp, appointment.weight, appointment.transaction, appointment.referral_status');
        $this->db->select('patients.first_name, patients.middle_name, patients.last_name, patients.gender');
        $this->db->from('appointment');
        $this->db->join('patients', 'patients.id = appointment.patient_id', 'left');
        if (table_has_clinic_id('appointment')) {
            $this->db->where('appointment.clinic_id', current_clinic_id());
        }
        if ($is_filtered) {
            $this->db->where('DATE(appointment.visit_date)', $filter_date);
        } else {
            $this->db->where('appointment.visible', 0);
        }
        $this->db->order_by('appointment.id', 'ASC');
        $data['data'] = $this->db->get()->result();

        // Diagnosed: diagnose + appointment vitals + patient + attending user in one query
        $this->db->select('diagnose.id, diagnose.appointment_id, diagnose.patient_id, diagnose.lab, diagnose.diagnosis, diagnose.treatment, diagnose.remarks, diagnose.payment_status, diagnose.date');
        $this->db->select('appointment.visit_date, appointment.age AS visit_age, appointment.bp, appointment.weight, appointment.transaction');
        $this->db->select('patients.first_name, patients.middle_name, patients.last_name, patients.gender');
        $this->db->select('users.first_name AS doc_first, users.middle_name AS doc_middle, users.last_name AS doc_last');
        $this->db->from('diagnose');
        $this->db->join('appointment', 'appointment.id = diagnose.appointment_id', 'left');
        $this->db->join('patients', 'patients.id = diagnose.patient_id', 'left');
        $this->db->join('users', 'users.id = diagnose.user_id', 'left');
        if (table_has_clinic_id('diagnose')) {
            $this->db->where('diagnose.clinic_id', current_clinic_id());
        }
        $this->db->where('diagnose.date', $is_filtered ? $filter_date : date('Y-m-d'));
        $this->db->order_by('diagnose.id', 'DESC');
        $data['dp'] = $this->db->get()->result();

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page,$data);
        $this->load->view('templates/footer_pq');

    } 
    function fetch(){
    $this->load->model('autocomplete_model');
    $this->output
        ->set_content_type('application/json')
        ->set_output($this->autocomplete_model->fetch_data($this->uri->segment(3)));
    }
    public function appointment(){

        $page = "appointments";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "New Appointment"; 
        $id = $this->input->post('name');

        $data['data'] = $this->Page_model->one_cond_get_single_row('patients','fullname',$id);
        $data['patient'] = $this->Page_model->no_cond_loop('referrals');
      


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer_ap');

    }
    public function appointment_edit($param){

        $page = "appointment_update";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Update Appointment"; 
        $app_id = $this->uri->segment('4');
        $user_id = $this->uri->segment('3');

       

        $data['data'] = $this->Page_model->one_cond_get_single_row('patients','id',$user_id);
        $data['edit_app'] = $this->Page_model->one_cond_get_single_row('appointment','id',$app_id);

        if(empty($data['data']) || empty($data['edit_app'])){
            show_404();
        }

        $data['patient'] = $this->Page_model->no_cond_loop('referrals');

        // Diagnosis history with visit details and clinician in one query
        $this->db->select('d.*, a.visit_date, a.age AS visit_age, a.bp, a.weight, a.lmp, a.date_of_delivery,
            a.gravida, a.parity, a.term, a.preterm, a.abortion, a.living, a.transaction,
            u.first_name AS doc_first, u.last_name AS doc_last');
        $this->db->from('diagnose d');
        $this->db->join('appointment a', 'a.id = d.appointment_id', 'left');
        $this->db->join('users u', 'u.id = d.user_id', 'left');
        $this->db->where('d.patient_id', $data['data']->id);
        if (table_has_clinic_id('diagnose')) {
            $this->db->where('d.clinic_id', current_clinic_id());
        }
        $this->db->order_by('d.date DESC, d.id DESC');
        $this->db->limit(10);
        $data['history'] = $this->db->get()->result();
        

        if($this->input->post('submit')){

            $p_id = $this->input->post('patient_id');
            $this->Page_model->update_appointment();
            $this->session->set_flashdata('success', ' Successfully saved.');
            redirect(base_url().'Pages/patient_queue');

        }


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer_ap');

    }
    
    public function app_delete($param){
        $this->require_post();
        $this->Page_model->delete('appointment','id',$param);
        $this->Page_model->update_ap_vstat();
        $this->session->set_flashdata('danger', 'deleted Successfully');
        redirect(base_url().'Pages/patient_queue');
    }

    /**
     * Take a no-show or mistaken check-in out of the waiting list without
     * destroying the record, so the visit still shows on the patient's profile.
     */
    public function app_cancel(){
        $id = (int) $this->input->post('appointment_id');
        if (!$id) {
            show_404();
        }

        $reason = trim((string) $this->input->post('reason'));
        if ($reason === 'Other') {
            $reason = trim((string) $this->input->post('reason_other'));
        }
        if ($reason === '') {
            $reason = 'Cancelled';
        }

        $this->Page_model->cancel_appointment($id, $reason);
        $this->session->set_flashdata('success', ' Appointment cancelled and removed from the queue.');
        redirect(base_url().'Pages/patient_queue');
    }

    public function diagnosed_patient(){

        $page = "dp";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "New Appointment"; 
        $id = $this->input->post('name');

        $data['data'] = $this->Page_model->one_cond_get_single_row('patients','fullname',$id);
        $data['patient'] = $this->Page_model->no_cond_loop('referrals');
      


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');

    }

    public function patient_delete($param){
        $this->require_post();
        $this->Page_model->delete('patients','id',$param);
        $this->Page_model->update_ap_vstat();
        $this->session->set_flashdata('danger', 'deleted Successfully');
        redirect(base_url().'Pages/patient_list');
    }

    public function saveimage(){
        $id = (int) $this->uri->segment(3);

        // Patient must exist inside this clinic (one_cond_get_single_row is
        // already clinic-scoped for non-superadmins)
        $patient = $this->Page_model->one_cond_get_single_row('patients', 'id', $id);
        if (!$id || !$patient || empty($_FILES['webcam']['tmp_name'])) {
            show_404();
        }

        // Only accept real image content; the file is stored under a fixed
        // server-generated name so nothing user-supplied reaches the path.
        $img = @getimagesize($_FILES['webcam']['tmp_name']);
        if ($img === false || !in_array($img[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG), true)) {
            show_error('Invalid image upload', 400);
        }

        $filename='profile'.$id.'.jpg';
        $filepath=FCPATH.'uploads/profile/'.$filename;
        $result=move_uploaded_file($_FILES['webcam']['tmp_name'], $filepath);
        $data = array(
            'image_path' => $filename
            );

        $this->db->where('id', $id);
        if (!is_superadmin() && table_has_clinic_id('patients')) {
            $this->db->where('clinic_id', current_clinic_id());
        }
        $result = $this->db->update('patients', $data);

    }

    public function capture(){

        $page = "capture";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Change Profile"; 


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        //$this->load->view('templates/footer');

    }

    public function patient_search(){

        $page = "patient_list";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Search Patient";
        $search = $this->input->post('search');
        $data['search_term'] = $search;
        $data['data'] =  $this->Page_model->search_patients($search);
        $data['total_patients'] = $this->Page_model->count_patients();


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');

    }

    public function ap($id){

        $page = "appointments";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "New Appointment"; 

        $data['data'] = $this->Page_model->one_cond_get_single_row('patients','id',$id);
        if (!$data['data']) {
            show_404();
        }
        $data['patient'] = $this->Page_model->no_cond_loop('referrals');

        // Visit history in one joined query (was 3 queries per row in the view)
        $this->db->select('diagnose.id, diagnose.date, diagnose.lab, diagnose.diagnosis, diagnose.treatment, diagnose.remarks, diagnose.payment_status');
        $this->db->select('appointment.id AS appointment_id, appointment.visit_date, appointment.age AS visit_age, appointment.bp, appointment.weight, appointment.lmp, appointment.date_of_delivery, appointment.gravida, appointment.parity, appointment.term, appointment.preterm, appointment.abortion, appointment.living, appointment.transaction');
        $this->db->select('users.first_name AS doc_first, users.middle_name AS doc_middle, users.last_name AS doc_last');
        $this->db->from('diagnose');
        $this->db->join('appointment', 'appointment.id = diagnose.appointment_id', 'left');
        $this->db->join('users', 'users.id = diagnose.user_id', 'left');
        $this->db->where('diagnose.patient_id', $id);
        if (table_has_clinic_id('diagnose')) {
            $this->db->where('diagnose.clinic_id', current_clinic_id());
        }
        $this->db->order_by('diagnose.id', 'DESC');
        $this->db->limit(10);
        $data['history'] = $this->db->get()->result();

        // Appointments still awaiting a diagnosis, or cancelled
        $data['pending'] = $this->Page_model->get_open_appointments($id, 10);

        // Pre-fill the latest vitals so staff can compare quickly
        $data['last_visit'] = $data['history'] ? $data['history'][0] : null;

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer_ap');

    }

    public function appointment_add(){
            $this->Page_model->insert_appointment();
            $this->session->set_flashdata('success', ' Successfully saved.');
            redirect(base_url().'Pages/patient_queue');
        
    }

    public function app_add(){
        $this->form_validation->set_error_delimiters('<div class="alert alert-danger alert-dismissible fade show" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        ','</div>');
        $this->form_validation->set_rules('bp', 'Blood Pressure', 'required');
        $this->form_validation->set_rules('weight', 'Weight', 'required');

        if($this->form_validation->run() == FALSE){
            $this->session->set_flashdata('danger', validation_errors());
            redirect(base_url().'Pages/ap/'.$this->input->post('p_id'));
        } else {
            $this->Page_model->insert_appointment();
            $this->session->set_flashdata('success', ' Appointment successfully saved.');
            redirect(base_url().'Pages/patient_queue');
        }
    }

    public function diagnose($param){

        $page = "diagnose_new";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "New Diagnose";


        $data['a'] = $this->Page_model->one_cond_get_single_row('appointment','id',$param);

        if(empty($data['a'])){
            show_404();
        }

        $data['p'] = $this->Page_model->one_cond_get_single_row('patients','id',$data['a']->patient_id);

        // Get all specialties for selection
        $this->db->order_by('category, name');
        $data['specialties'] = $this->db->get('specialties')->result();

        // Diagnosis history with visit details and clinician in one query
        $this->db->select('d.*, a.visit_date, a.age AS visit_age, a.bp, a.weight, a.lmp, a.date_of_delivery,
            a.gravida, a.parity, a.term, a.preterm, a.abortion, a.living, a.transaction,
            u.first_name AS doc_first, u.last_name AS doc_last, s.name AS specialty_name');
        $this->db->from('diagnose d');
        $this->db->join('appointment a', 'a.id = d.appointment_id', 'left');
        $this->db->join('users u', 'u.id = d.user_id', 'left');
        $this->db->join('specialties s', 's.id = d.specialty_id', 'left');
        $this->db->where('d.patient_id', $data['a']->patient_id);
        if (table_has_clinic_id('diagnose')) {
            $this->db->where('d.clinic_id', current_clinic_id());
        }
        $this->db->order_by('d.date DESC, d.id DESC');
        $data['history'] = $this->db->get()->result();


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }

    public function diagnose_add(){
            $this->Page_model->insert_diagnose();
            $this->Page_model->update_ap_stat();
            $this->session->set_flashdata('success', ' Successfully saved.');
            redirect(base_url().'Pages/patient_queue');
    }
    public function diagnose_edit(){

        $page = "diagnose_update";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Edit Diagnose";

        $this->db->select('d.*, u.first_name AS doc_first, u.middle_name AS doc_mid, u.last_name AS doc_last');
        $this->db->from('diagnose d');
        $this->db->join('users u', 'u.id = d.user_id', 'left');
        $this->db->where('d.id', $this->uri->segment(3));
        if (table_has_clinic_id('diagnose')) {
            $this->db->where('d.clinic_id', current_clinic_id());
        }
        $data['d'] = $this->db->get()->row();

        // Check if diagnose record exists
        if(empty($data['d'])){
            $this->session->set_flashdata('danger', 'Diagnosis record not found.');
            redirect(base_url().'Pages/patient_queue');
        }

        // Get patient and appointment data
        $data['p'] = $this->Page_model->one_cond_get_single_row('patients','id',$data['d']->patient_id ?? 0);
        $data['a'] = $this->Page_model->one_cond_get_single_row('appointment','id',$data['d']->appointment_id ?? 0);

        // Get appointment history for the patient
        $data['data'] = $this->Page_model->one_cond_loop('appointment','patient_id',$data['d']->patient_id ?? 0);

        // Get all specialties for selection
        $this->db->order_by('category, name');
        $data['specialties'] = $this->db->get('specialties')->result();

        if($this->input->post('submit')){

            $p_id = $this->input->post('patient_id');
            $this->Page_model->update_diagnose();
            $this->session->set_flashdata('success', ' Successfully saved.');
            redirect(base_url().'Pages/patient_profile/'.$p_id);

        }


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }

    /**
     * Standalone printable prescription for a diagnosis record.
     * Opened in a new tab; the view auto-invokes window.print().
     */
    public function prescription($id){

        $this->db->select('d.*, u.first_name AS doc_first, u.middle_name AS doc_mid, u.last_name AS doc_last,
            u.position AS doc_position, s.name AS doc_specialty, c.name AS clinic_name, c.address AS clinic_address,
            c.contact_number AS clinic_contact, c.email AS clinic_email');
        $this->db->from('diagnose d');
        $this->db->join('users u', 'u.id = d.user_id', 'left');
        $this->db->join('specialties s', 's.id = u.specialty_id', 'left');
        $this->db->join('clinics c', 'c.id = d.clinic_id', 'left');
        $this->db->where('d.id', $id);
        if (table_has_clinic_id('diagnose') && !is_superadmin()) {
            $this->db->where('d.clinic_id', current_clinic_id());
        }
        $data['d'] = $this->db->get()->row();

        if(empty($data['d'])){
            show_404();
        }

        $data['p'] = $this->Page_model->one_cond_get_single_row('patients','id',$data['d']->patient_id);
        $data['a'] = $this->Page_model->one_cond_get_single_row('appointment','id',$data['d']->appointment_id);

        $this->load->view('Pages/prescription_print', $data);
    }
    public function diagnose_delete($param){
        $this->require_post();
        $this->Page_model->delete('diagnose','id',$param);
        $this->Page_model->update_ap_vstat();
        $this->session->set_flashdata('danger', 'deleted Successfully');
        redirect(base_url().'Pages/item_list');
    }

    public function diagnose_del(){
        $this->require_post();
        $id = $this->uri->segment(3);
        $app_id = $this->uri->segment(4);

        $this->Page_model->delete('diagnose','id',$id);
        $this->Page_model->delete('appointment','id',$app_id);
        $this->session->set_flashdata('danger', 'deleted Successfully');
        redirect(base_url().'Pages/patient_queue');
    }

    public function item_list(){

        $page = "item_list";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Item List"; 

        $data['data'] = $this->Page_model->no_cond_loop('items');


        if($this->input->post('add')){
            $this->Page_model->insert_items();
            $this->session->set_flashdata('success', 'Successfully Saved');
            redirect(base_url().'Pages/item_list');
        }

        if($this->input->post('edit')){
            $this->Page_model->update_items();
            $this->session->set_flashdata('success', 'Successfully Saved');
            redirect(base_url().'Pages/item_list');
        }
        


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }
    public function item_delete($param){
        $this->require_post();
        $this->Page_model->delete('items','id',$param);
        $this->session->set_flashdata('danger', 'deleted Successfully');
        redirect(base_url().'Pages/item_list');
    }


    public function referral_list(){

        $page = "referrals_list";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Referral List"; 

        $data['data'] = $this->Page_model->no_cond_loop('referrals');


        if($this->input->post('add')){
            $this->Page_model->insert_referral();
            $this->session->set_flashdata('success', 'Successfully Saved');
            redirect(base_url().'Pages/referral_list');
        }

        if($this->input->post('edit')){
            $this->Page_model->update_referral();
            $this->session->set_flashdata('success', 'Successfully Saved');
            redirect(base_url().'Pages/referral_list');
        }


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }

    public function referral_delete($param){
        $this->require_post();
        $this->Page_model->delete('referrals','id',$param);
        $this->session->set_flashdata('danger', 'deleted Successfully');
        redirect(base_url().'Pages/referral_list');
    }

    public function purchases_list(){

        $page = "purchases_list";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Item List"; 

        $data['data'] = $this->Page_model->no_cond_loop('stock_summary');
        


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }

    public function expenses_list(){

        $page = "expenses_list";


        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Expenses List"; 

        $data['data'] = $this->Page_model->no_cond_loop('expenses');

        if($this->input->post('add')){
            $this->Page_model->insert_expenses();
            $this->session->set_flashdata('success', 'Successfully Saved');
            redirect(base_url().'Pages/expenses_list');
        }

        if($this->input->post('edit')){
            $this->Page_model->update_expenses();
            $this->session->set_flashdata('success', 'Successfully Saved');
            redirect(base_url().'Pages/expenses_list');
        }
        


        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }
    public function expenses_delete($param){
        $this->require_post();
        $this->Page_model->delete('expenses','id',$param);
        $this->session->set_flashdata('danger', 'deleted Successfully');
        redirect(base_url().'Pages/expenses_list');
    }

    public function pay(){

    $page = "pay_bill";

    // Unpaid diagnoses with patient, visit and attending doctor in one query
    $this->db->select('diagnose.id, diagnose.date, diagnose.diagnosis, diagnose.treatment, diagnose.remarks, diagnose.lab, diagnose.patient_id');
    $this->db->select('patients.first_name, patients.middle_name, patients.last_name, patients.gender, patients.contact');
    $this->db->select('appointment.visit_date, appointment.transaction, appointment.age AS visit_age');
    $this->db->select('users.first_name AS doc_first, users.last_name AS doc_last');
    $this->db->from('diagnose');
    $this->db->join('patients', 'patients.id = diagnose.patient_id', 'left');
    $this->db->join('appointment', 'appointment.id = diagnose.appointment_id', 'left');
    $this->db->join('users', 'users.id = diagnose.user_id', 'left');
    $this->db->where('diagnose.payment_status', 0);
    if (table_has_clinic_id('diagnose')) {
        $this->db->where('diagnose.clinic_id', current_clinic_id());
    }
    $this->db->order_by('diagnose.id', 'DESC');
    $data['data'] = $this->db->get()->result();

    $this->load->view('templates/header');
    $this->load->view('templates/menu');
    $this->load->view('Pages/'.$page,$data);
    $this->load->view('templates/footer');

    }

    public function sale($param){

        $page = "sales";
        $data['data'] = $this->Page_model->one_cond_get_single_row('diagnose','id',$param);
        
        // Check if diagnosis record exists
        if($data['data'] === null){
            $this->session->set_flashdata('danger', 'Diagnosis record not found. Please ensure you have a valid diagnosis ID.');
            redirect(base_url().'Pages/patient_queue');
            return;
        }

        // Items offered by this clinic, plus the charges already on this receipt
        if (table_has_clinic_id('items')) {
            $this->db->where('clinic_id', current_clinic_id());
        }
        $this->db->order_by('description', 'ASC');
        $data['item'] = $this->db->get('items')->result();

        $this->db->select('s.*, i.description');
        $this->db->from('sales s');
        $this->db->join('items i', 'i.id = s.item_id', 'left');
        $this->db->where('s.reciept_code', $_SESSION['sc']);
        $this->db->order_by('s.id', 'ASC');
        $data['sales'] = $this->db->get()->result();

        $data['p'] = $this->Page_model->one_cond_get_single_row('patients','id',$data['data']->patient_id);
        $data['a'] = $this->Page_model->one_cond_get_single_row('appointment','id',$data['data']->appointment_id);
        $data['i'] = $this->Page_model->one_cond_get_single_row('items','id',$this->uri->segment(4));

        if($this->input->post('item')){
            $item = $this->input->post('item_id');
            $a_id = $this->input->post('a_id');
            redirect(base_url().'Pages/sale/'.$a_id.'/'.$item);
        }

        if($this->input->post('submit')){
            $this->Page_model->insert_sales();
            $this->session->set_flashdata('save', 'Successfully Saved');
            redirect(base_url().'Pages/sale/'.$param);
        }

        if($this->input->post('pay')){
            $this->Page_model->insert_sales_summary();
            $this->Page_model->update_diagnose_ps();
            $this->session->set_flashdata('save', 'Successfully Saved');
            redirect(base_url().'Pages/pay');
        }
    
        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page,$data);
        $this->load->view('templates/footer');
    
    }

    public function sale_code(){
        $d = $this->uri->segment(3);
        $code = $this->Page_model->one_cond_get_single_row('code','id',1);
        $a = $code->sales_code;
        $b = $a+1;
        $this->Page_model->sales_code($b);
        $c='000'.$b;
        $finalcode=date("Y-m-$c").'-STO';

			session_regenerate_id();
            $_SESSION['sc'] = $finalcode;
			session_write_close();
            redirect(base_url().'Pages/sale/'.$d);
    
    }

    /**
     * Remove a single charge line from the pending receipt, then back to billing.
     */
    public function sale_item_delete(){
        $this->require_post();
        $sales_id = (int) $this->uri->segment(3);
        $diag_id  = (int) $this->uri->segment(4);
        if ($sales_id) {
            $this->Page_model->delete('sales', 'id', $sales_id);
            $this->session->set_flashdata('danger', 'Charge removed.');
        }
        redirect(base_url().'Pages/sale/'.$diag_id);
    }

    /**
     * Standalone printable receipt/statement for a diagnosis's charges.
     * Opened in a new tab; the view auto-invokes window.print().
     */
    public function receipt($id){

        $this->db->select('d.*, u.first_name AS doc_first, u.middle_name AS doc_mid, u.last_name AS doc_last,
            c.name AS clinic_name, c.address AS clinic_address, c.contact_number AS clinic_contact, c.email AS clinic_email');
        $this->db->from('diagnose d');
        $this->db->join('users u', 'u.id = d.user_id', 'left');
        $this->db->join('clinics c', 'c.id = d.clinic_id', 'left');
        $this->db->where('d.id', $id);
        if (table_has_clinic_id('diagnose') && !is_superadmin()) {
            $this->db->where('d.clinic_id', current_clinic_id());
        }
        $data['d'] = $this->db->get()->row();

        if(empty($data['d'])){
            show_404();
        }

        $data['p'] = $this->Page_model->one_cond_get_single_row('patients','id',$data['d']->patient_id);
        $data['a'] = $this->Page_model->one_cond_get_single_row('appointment','id',$data['d']->appointment_id);

        // Charge lines for this diagnosis
        $this->db->select('s.*, i.description');
        $this->db->from('sales s');
        $this->db->join('items i', 'i.id = s.item_id', 'left');
        $this->db->where('s.diagnose_id', $data['d']->id);
        $this->db->order_by('s.id', 'ASC');
        $data['sales'] = $this->db->get()->result();

        // Settlement record, if the bill has been paid
        $data['summary'] = null;
        if (!empty($data['sales'])) {
            $data['summary'] = $this->Page_model->one_cond_get_single_row('sales_summary','reciept_code',$data['sales'][0]->reciept_code);
        }

        // Cashier currently logged in
        $data['cashier'] = $this->Page_model->one_cond_get_single_row('users','id',$this->session->id);

        $this->load->view('Pages/receipt_print', $data);
    }

    public function stock_code(){
        $code = $this->Page_model->one_cond_get_single_row('code','id',1);
        $a = $code->stock_code;
        $b = $a+1;
        $this->Page_model->stock_code($b);
        $c='000'.$b;
        $finalcode=date("Y-m-$c").'-STO';

			session_regenerate_id();
            $_SESSION['sc'] = $finalcode;
			session_write_close();
            redirect(base_url().'Pages/stocks');
    
    }
    public function stocks(){

        $page = "stocks";
        $data['item'] = $this->Page_model->no_cond_loop('items');

        if($this->input->post('item')){
            $item = $this->input->post('item_id');
            redirect(base_url().'Pages/stocks/'.$item);
        }

        if($this->input->post('submit')){
            $this->Page_model->insert_stocks();
            $this->Page_model->update_item_stock();
            $this->session->set_flashdata('success', 'Stock recorded.');
            redirect(base_url().'Pages/stocks/');
        }

        // Recent stock-in records for this clinic
        $this->db->select('s.*, i.description');
        $this->db->from('stocks s');
        $this->db->join('items i', 'i.id = s.item_id', 'left');
        if (table_has_clinic_id('stocks')) {
            $this->db->where('s.clinic_id', current_clinic_id());
        }
        $this->db->order_by('s.id', 'DESC');
        $this->db->limit(25);
        $data['recent'] = $this->db->get()->result();

    
        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page,$data);
        $this->load->view('templates/footer');
    
    } 

        
    public function patient_update($param){
        require_admin();
        $this->form_validation->set_error_delimiters('<div class="error">','</div>');
        $this->form_validation->set_rules('username', 'Username', 'required');

        if($this->form_validation->run() == FALSE){

            $page = "user_edit";

            if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
                show_404();
            }

            $data['title'] = "Update User";
            $data['data'] = $this->Page_model->one_cond_get_single_row('users','id',$param);


            $this->load->view('templates/header');
            $this->load->view('templates/menu');
            $this->load->view('Pages/'.$page, $data);
            $this->load->view('templates/footer');

            }else{

                $this->Page_model->update_user();
                $this->session->set_flashdata('save', 'Successfully Updated');
                redirect(base_url().'Pages/users_list');

            }
    }

    public function user_delete($param){
        require_admin();
        $this->require_post();
        $this->Page_model->delete('users','id',$param);
        $this->session->set_flashdata('danger', ' User was deleted');
        redirect(base_url().'Pages/users_list');
    }


    public function user_profile($param){

        $page = "user";

            if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
                show_404();
            }
            
            $data['title'] = "Users"; 
            $data['page'] = $this->Page_model->get_single_table_by_id('id', 'users', $param);
            $data['id'] = $data['page']['id'];
            $data['username'] = $data['page']['username'];
            $data['position'] = $data['page']['position'];
            $data['office'] = $data['page']['office'];
            $data['fname'] = $data['page']['fname'];
            $data['mname'] = $data['page']['mname'];
            $data['lname'] = $data['page']['lname'];
            $data['age'] = $data['page']['age'];
            $data['address'] = $data['page']['address'];
            $data['sex'] = $data['page']['sex'];
            $data['image'] = $data['page']['image'];
            $data['bday'] = $data['page']['bday'];

            $data['dept'] = $this->Page_model->one_cond_row('dept','id',$data['office']);
            

            $this->load->view('templates/header');
            $this->load->view('Pages/'.$page, $data);
            $this->load->view('templates/modal_username');
            $this->load->view('templates/modal_password');
            $this->load->view('templates/modal_profile_image');
            $this->load->view('templates/footer');
    } 
    public function user_add(){
        require_admin();

        $this->form_validation->set_error_delimiters('<div class="alert alert-danger alert-dismissible fade show" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        ','</div>');
        $this->form_validation->set_rules('username', 'Username', 'required');
        //$this->form_validation->set_rules('termPeriodto', 'Term Period To', 'required');

        $page = "user_new";

        if($this->form_validation->run() == FALSE){

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Add New User";
        
        // Get all specialties for selection
        $this->db->order_by('category, name');
        $data['specialties'] = $this->db->get('specialties')->result();
        
        // If superadmin, get all clinics for selection
        if (is_superadmin()) {
            $data['is_superadmin'] = true;
            $data['clinics'] = $this->db->get('clinics')->result();
        } else {
            $data['is_superadmin'] = false;
        }

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');

        }else{

            // If superadmin and clinic_id is selected, use it
            if (is_superadmin() && $this->input->post('clinic_id')) {
                $clinic_id = $this->input->post('clinic_id');
                $this->Page_model->insert_user($clinic_id);
            } else {
                $this->Page_model->insert_user();
            }
            $this->session->set_flashdata('success', ' Successfully saved.');
            redirect(base_url().'Pages/users_list');
        
            
        } 
    }

    public function user_update($param){
        require_admin();
        $this->form_validation->set_error_delimiters('<div class="error">','</div>');
        $this->form_validation->set_rules('username', 'Username', 'required');

        if($this->form_validation->run() == FALSE){

            $page = "user_edit";

            if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
                show_404();
            }

            $data['title'] = "Update User";
            $data['data'] = $this->Page_model->one_cond_get_single_row('users','id',$param);

            // Get all specialties for selection
            $this->db->order_by('category, name');
            $data['specialties'] = $this->db->get('specialties')->result();

            // If superadmin, get all clinics for selection
            if (is_superadmin()) {
                $data['is_superadmin'] = true;
                $data['clinics'] = $this->db->get('clinics')->result();
            } else {
                $data['is_superadmin'] = false;
            }

            $this->load->view('templates/header');
            $this->load->view('templates/menu');
            $this->load->view('Pages/'.$page, $data);
            $this->load->view('templates/footer');

            }else{

                $this->Page_model->update_user();
                
                // If superadmin and clinic_id is posted, update user's clinic
                if (is_superadmin() && $this->input->post('clinic_id') !== null) {
                    $this->db->where('id', $this->input->post('id'));
                    $this->db->update('users', array('clinic_id' => $this->input->post('clinic_id')));
                }
                
                $this->session->set_flashdata('save', 'Successfully Updated');
                redirect(base_url().'Pages/users_list');

            }
    }

    // summary report
    public function sales_summary(){

        $page = "sales_summary";

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Sales Summary";   

        if($this->input->post('submit')){
            $df = $this->input->post('df');
            $dt = $this->input->post('dt');
            $data['df'] = $df;
            $data['dt'] = $dt;

            $this->db->select('ss.*, p.first_name, p.middle_name, p.last_name');
            $this->db->from('sales_summary ss');
            $this->db->join('patients p', 'p.id = ss.patient_id', 'left');
            if (table_has_clinic_id('sales_summary')) {
                $this->db->where('ss.clinic_id', current_clinic_id());
            }
            $this->db->where('ss.date >=', $df);
            $this->db->where('ss.date <=', $dt);
            $this->db->order_by('ss.date', 'DESC');
            $data['data'] = $this->db->get()->result();
        }

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }

    public function purchases_summary(){

        $page = "purchases_summary";

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Purchases Summary";

        if($this->input->post('submit')){
            $df = $this->input->post('df');
            $dt = $this->input->post('dt');
            $data['df'] = $df;
            $data['dt'] = $dt;

            $this->db->select('s.*, i.description AS item_name');
            $this->db->from('stocks s');
            $this->db->join('items i', 'i.id = s.item_id', 'left');
            if (table_has_clinic_id('stocks')) {
                $this->db->where('s.clinic_id', current_clinic_id());
            }
            $this->db->where('s.date >=', $df);
            $this->db->where('s.date <=', $dt);
            $this->db->order_by('s.date', 'DESC');
            $data['data'] = $this->db->get()->result();
        }

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }
    public function expenses_summary(){

        $page = "expenses_summary";

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Expenses Summary";   

        if($this->input->post('submit')){
            $df = $this->input->post('df');
            $dt = $this->input->post('dt');
            $data['df'] = $df;
            $data['dt'] = $dt;
            $data['data'] = $this->Page_model->summary_loop('expenses',$df,$dt);
        }

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }
    public function patient_summary(){

        $page = "patient_summary";

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Patient Summary";

        if($this->input->post('submit')){
            $df = $this->input->post('df');
            $dt = $this->input->post('dt');
            $data['df'] = $df;
            $data['dt'] = $dt;

            $this->db->select('a.*, p.first_name, p.middle_name, p.last_name, p.sitio, p.barangay, p.city_mun, p.province, r.company AS referred_by');
            $this->db->from('appointment a');
            $this->db->join('patients p', 'p.id = a.patient_id', 'left');
            $this->db->join('referrals r', 'r.id = a.referral_id', 'left');
            if (table_has_clinic_id('appointment')) {
                $this->db->where('a.clinic_id', current_clinic_id());
            }
            $this->db->where('a.visit_date >=', $df);
            $this->db->where('a.visit_date <=', $dt);
            if ($this->db->field_exists('cancelled_at', 'appointment')) {
                $this->db->where('a.cancelled_at IS NULL');
            }
            $this->db->order_by('a.visit_date', 'DESC');
            $data['data'] = $this->db->get()->result();
        }

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }
    public function income_statement(){

        $page = "income_statement";

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['title'] = "Income Statement Summary";   

        if($this->input->post('submit')){
            $df = $this->input->post('df');
            $dt = $this->input->post('dt');
            $data['df'] = $df;
            $data['dt'] = $dt;
            $data['ex'] = $this->Page_model->get_sum('expenses',$df,$dt,'amount');
            $data['exp'] = $data['ex']['total'];

            $data['sales'] = $this->Page_model->get_sum('sales_summary',$df,$dt,'amount_due');
            $data['sale'] = $data['sales']['total'];
        }

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }




    public function change_username(){
        require_admin();
        $this->require_post();
        $id = $this->input->post('id');
        $this->Page_model->username();
        $this->Page_model->insert_at('Change Username id number '.$id);
        $this->session->set_flashdata('success', ' Username Successfuly Changed.');
        redirect(base_url().'user_profile/'.$id);
    
    }

    public function change_password(){
        require_admin();
        $this->require_post();
        $id = $this->input->post('id');
        $pass = $this->input->post('password');
        $cp = $this->input->post('cp');
        if($pass == $cp){
            $this->Page_model->password();
            $this->Page_model->insert_at('Change Password id number '.$id);
            $this->session->set_flashdata('success', ' Password Successfuly Changed.');
            redirect(base_url().'user_profile/'.$id);
        }else{
            $this->session->set_flashdata('danger', ' Confirm Password not Match.');
            redirect(base_url().'user_profile/'.$id);

        }

        
    
    }
    
    // ==================== DATABASE FIX ====================

    public function fix_database(){
        // Schema changes must never be available to ordinary staff accounts
        require_superadmin();

        echo "<h2>Adding clinic_id columns...</h2>";

        // SQL statements to add columns (ignore errors if columns already exist)
        $tables = ['appointment', 'users', 'patients', 'items', 'referrals', 'expenses', 'diagnose', 'sales', 'stocks'];

        foreach ($tables as $table) {
            // Try to add clinic_id column
            $sql = "ALTER TABLE `$table` ADD COLUMN `clinic_id` INT(11) UNSIGNED NULL AFTER `id`";
            $this->db->query($sql);
        }

        // Add is_superadmin to users
        $this->db->query("ALTER TABLE `users` ADD COLUMN `is_superadmin` TINYINT(1) DEFAULT 0 AFTER `clinic_id`");

        // Create clinics table
        $this->db->query("CREATE TABLE IF NOT EXISTS `clinics` (
          `id` INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          `name` VARCHAR(255) NOT NULL,
          `code` VARCHAR(50) NOT NULL UNIQUE,
          `address` TEXT NULL,
          `contact_number` VARCHAR(50) NULL,
          `email` VARCHAR(100) NULL,
          `status` TINYINT(1) DEFAULT 1,
          `created_at` DATETIME NULL,
          `updated_at` DATETIME NULL
        )");

        echo "✓ Columns added (if not existed)<br>";

        // Check if default clinic exists
        $clinic = $this->db->get_where('clinics', array('code' => 'DEFAULT'))->row();
        if (!$clinic) {
            $this->db->insert('clinics', array(
                'name' => 'Default Clinic',
                'code' => 'DEFAULT',
                'address' => 'Default Address',
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s')
            ));
            $default_clinic_id = $this->db->insert_id();
            echo "✓ Default clinic created with ID: $default_clinic_id<br>";
        } else {
            $default_clinic_id = $clinic->id;
            echo "✓ Default clinic exists with ID: $default_clinic_id<br>";
        }

        // Update existing records
        echo "<h2>Updating existing records...</h2>";

        $this->db->query("UPDATE `users` SET `clinic_id` = $default_clinic_id, `is_superadmin` = 1 WHERE `clinic_id` IS NULL OR `clinic_id` = 0");
        $this->db->query("UPDATE `patients` SET `clinic_id` = $default_clinic_id WHERE `clinic_id` IS NULL OR `clinic_id` = 0");
        $this->db->query("UPDATE `appointment` SET `clinic_id` = $default_clinic_id WHERE `clinic_id` IS NULL OR `clinic_id` = 0");
        $this->db->query("UPDATE `items` SET `clinic_id` = $default_clinic_id WHERE `clinic_id` IS NULL OR `clinic_id` = 0");
        $this->db->query("UPDATE `referrals` SET `clinic_id` = $default_clinic_id WHERE `clinic_id` IS NULL OR `clinic_id` = 0");
        $this->db->query("UPDATE `expenses` SET `clinic_id` = $default_clinic_id WHERE `clinic_id` IS NULL OR `clinic_id` = 0");
        $this->db->query("UPDATE `diagnose` SET `clinic_id` = $default_clinic_id WHERE `clinic_id` IS NULL OR `clinic_id` = 0");
        $this->db->query("UPDATE `sales` SET `clinic_id` = $default_clinic_id WHERE `clinic_id` IS NULL OR `clinic_id` = 0");
        $this->db->query("UPDATE `stocks` SET `clinic_id` = $default_clinic_id WHERE `clinic_id` IS NULL OR `clinic_id` = 0");

        echo "✓ All records updated<br>";
        echo "<h2 style='color: green;'>✓ Database fix completed!</h2>";
        echo "<p>You can now <a href='".base_url()."Pages/log_in'>login to the system</a>.</p>";
        echo "<p><strong>Run this only once. Refreshing will re-run the fix (safe to do).</strong></p>";
    }

    // ==================== SUPERADMIN CLINIC MANAGEMENT ====================

    public function clinic_list(){
        // Only superadmin can access
        require_superadmin();

        $page = "clinic_list";

        if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
            show_404();
        }

        $data['clinics'] = $this->db->get('clinics')->result();

        $this->load->view('templates/header');
        $this->load->view('templates/menu');
        $this->load->view('Pages/'.$page, $data);
        $this->load->view('templates/footer');
    }

    public function clinic_new(){
        // Only superadmin can access
        require_superadmin();

        $this->form_validation->set_error_delimiters('<div class="alert alert-danger alert-dismissible fade show" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        ','</div>');
        $this->form_validation->set_rules('name', 'Clinic Name', 'required');
        $this->form_validation->set_rules('code', 'Clinic Code', 'required|is_unique[clinics.code]');

        $page = "clinic_new";

        if($this->form_validation->run() == FALSE){
            if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
                show_404();
            }

            $this->load->view('templates/header');
            $this->load->view('templates/menu');
            $this->load->view('Pages/'.$page);
            $this->load->view('templates/footer');
        } else {
            $data = array(
                'name' => $this->input->post('name'),
                'code' => $this->input->post('code'),
                'address' => $this->input->post('address'),
                'contact_number' => $this->input->post('contact_number'),
                'email' => $this->input->post('email'),
                'status' => 1,
                'created_at' => date('Y-m-d H:i:s')
            );

            $this->db->insert('clinics', $data);
            $this->session->set_flashdata('success', 'Clinic created successfully.');
            redirect(base_url().'Pages/clinic_list');
        }
    }

    public function clinic_edit($id){
        // Only superadmin can access
        require_superadmin();

        $this->form_validation->set_error_delimiters('<div class="alert alert-danger alert-dismissible fade show" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        ','</div>');
        $this->form_validation->set_rules('name', 'Clinic Name', 'required');

        $page = "clinic_edit";

        if($this->form_validation->run() == FALSE){
            if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
                show_404();
            }

            $data['clinic'] = $this->db->get_where('clinics', array('id' => $id))->row();

            $this->load->view('templates/header');
            $this->load->view('templates/menu');
            $this->load->view('Pages/'.$page, $data);
            $this->load->view('templates/footer');
        } else {
            $data = array(
                'name' => $this->input->post('name'),
                'code' => $this->input->post('code'),
                'address' => $this->input->post('address'),
                'contact_number' => $this->input->post('contact_number'),
                'email' => $this->input->post('email'),
                'status' => $this->input->post('status'),
                'updated_at' => date('Y-m-d H:i:s')
            );

            $this->db->where('id', $id);
            $this->db->update('clinics', $data);
            $this->session->set_flashdata('success', 'Clinic updated successfully.');
            redirect(base_url().'Pages/clinic_list');
        }
    }

    public function clinic_delete($id){
        // Only superadmin can access
        require_superadmin();
        $this->require_post();

        // Soft delete - just set status to inactive
        $this->db->where('id', $id);
        $this->db->update('clinics', array('status' => 0));

        $this->session->set_flashdata('success', 'Clinic deactivated successfully.');
        redirect(base_url().'Pages/clinic_list');
    }

    // ==================== LOGIN ====================

    public function log_in(){

        $this->form_validation->set_error_delimiters('<div class="error">','</div>');
        $this->form_validation->set_rules('username', 'username', 'required');
        $this->form_validation->set_rules('password', 'uassword', 'required');

        if($this->form_validation->run() == FALSE){

            $page = "login";

            if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
                show_404();
            }
            
            $this->load->view('Pages/'.$page);

            }else{

                $user_id = $this->Page_model->login(); 

                if($user_id){
                    // Check if user has clinic assigned or is superadmin
                    if (empty($user_id['clinic_id']) && empty($user_id['is_superadmin'])) {
                        $this->session->set_flashdata('failed', 'Your account is not assigned to any clinic. Please contact administrator.');
                        redirect(base_url().'Pages/log_in');
                    }

                    $user_data = array(
                        'username' => $user_id['username'],
                        'position' => $user_id['position'],
                        'id' => $user_id['id'],
                        'clinic_id' => $user_id['clinic_id'],
                        'is_superadmin' => $user_id['is_superadmin'],
                        'logged_in' => true

                    );
                
                    $this->session->sess_regenerate(TRUE);
                    $this->session->set_userdata($user_data);
                    $this->session->set_flashdata('user_log', 'You are now loged in as '
                    .$this->session->position . ' at ' . clinic_name());
                    redirect(base_url());
                }else{
                    $this->session->set_flashdata('failed', 'Username/Password not match');
                    redirect(base_url().'Pages/log_in');

                }
  

            }
    } 
    public function lock_user_screen(){

        $this->form_validation->set_error_delimiters('<div class="error">','</div>');
        $this->form_validation->set_rules('password', 'password', 'required');

        if($this->form_validation->run() == FALSE){

            $page = "lock_screen";

            if(!file_exists(APPPATH.'views/Pages/'.$page.'.php')){
                show_404();
            }
            
            $this->load->view('Pages/'.$page);

            }else{

                $user_id = $this->Page_model->lock_screen();

                if($user_id){

                    $user_data = array(
                        'username' => $user_id['username'],
                        'user' => $user_id['fname'].' '.$user_id['mname'].' '.$user_id['lname'],
                        'position' => $user_id['position'],
                        'office' => $user_id['office'],
                        'image' => $user_id['image'],
                        'id' => $user_id['id'],
                        'com_id' => $user_id['company_id'],
                        'clinic_id' => isset($user_id['clinic_id']) ? $user_id['clinic_id'] : null,
                        'is_superadmin' => isset($user_id['is_superadmin']) ? $user_id['is_superadmin'] : null,
                        'logged_in' => true

                    );
                
                    $this->session->set_userdata($user_data);
                    $this->session->set_flashdata('user_log', 'You are now loged in as '
                    .$this->session->position);
                    redirect(base_url());
                }else{
                    $this->session->set_flashdata('failed', 'Password not match');
                    redirect(base_url().'lock_user_screen');

                }
  

            }
    } 
    public function logout(){

        $this->session->unset_userdata('id');
        $this->session->unset_userdata('username');
        $this->session->unset_userdata('position');
        $this->session->unset_userdata('clinic_id');
        $this->session->unset_userdata('is_superadmin');
        $this->session->unset_userdata('logged_in');
        $this->session->sess_destroy();
        redirect(base_url().'Pages/log_in');
    }

    public function db_migrate_add_specialty(){
        // Only superadmin can run migrations
        require_superadmin();

        // Check if column exists
        $result = $this->db->query("SHOW COLUMNS FROM diagnose LIKE 'specialty_id'")->result();
        if(count($result) == 0){
            $this->db->query("ALTER TABLE diagnose ADD COLUMN specialty_id INT NULL AFTER user_id");
            echo "Migration complete: specialty_id column added to diagnose table";
        } else {
            echo "Column specialty_id already exists in diagnose table";
        }
    }

    public function get_cities(){
        $province = $this->input->get('province');
        
        if($province){
            $this->db->where('province', $province);
        }
        
        $this->db->select('city_mun');
        $this->db->distinct();
        $this->db->order_by('city_mun', 'ASC');
        $query = $this->db->get('settings_address');
        
        if($query){
            $cities = $query->result();
            echo json_encode($cities);
        } else {
            echo json_encode(array('error' => 'Unable to load cities.'));
        }
    }

    public function get_barangays(){
        $province = $this->input->get('province');
        $city_mun = $this->input->get('city_mun');
        
        if($province){
            $this->db->where('province', $province);
        }
        
        if($city_mun){
            $this->db->where('city_mun', $city_mun);
        }
        
        $this->db->select('barangay');
        $this->db->distinct();
        $this->db->order_by('barangay', 'ASC');
        $query = $this->db->get('settings_address');
        
        if($query){
            $barangays = $query->result();
            echo json_encode($barangays);
        } else {
            echo json_encode(array('error' => 'Unable to load barangays.'));
        }
    }

}

?>