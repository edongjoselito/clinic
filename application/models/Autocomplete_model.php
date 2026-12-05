<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Autocomplete_model extends CI_Model
{
 function fetch_data($query)
 {
  if (table_has_clinic_id('patients') && !is_superadmin()) {
   $this->db->where('clinic_id', current_clinic_id());
  }
  $this->db->like('fullname', $query);
  $this->db->limit(10);
  $query = $this->db->get('patients');
  $output = array();
  if($query->num_rows() > 0)
  {
   foreach($query->result_array() as $row)
   {
    $output[] = array(
     'name'  => $row["fullname"]
    );
   }
  }
  return json_encode($output);
 }
}
