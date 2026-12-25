<?php

namespace App\Models;

use CodeIgniter\Model;

class Items_model extends Model
{
    protected $table      = 'sticker_fields'; // DB table
    protected $primaryKey = 'id';

    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'sticker_id',
        'modelname',
        'field_name',
        'field_value',
        'input_type',
        'keyword_type',
        'user_id',
        'created_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = ''; // agar updated_at column nahi hai

    public function __construct()
    {
        
        parent::__construct();
    }


// namespace App\Models;

// class Items_model extends Crud_model {

//     protected $table = null;

//     function __construct() {
//         // Default table efactorproduct
//         $this->table = 'efactorproduct';
//         parent::__construct($this->table);
//     }


/*public function __construct() {
    parent::__construct();
    $this->load->library('input'); // Load the input library
    $this->load->database(); // Load the database library
}*/

   
    function get_details($options = array()) {
        $items_table = $this->db->prefixTable('efactorproduct');
        $order_items_table = $this->db->prefixTable('order_items');
        $item_categories_table = $this->db->prefixTable('item_categories');

        $where = "";

	//$where .= " AND $items_table.id!=$order_items_table.item_id";

        $id = get_array_value($options, "id");
        if ($id) {
            $where .= " AND $items_table.id=$id";
        }

        $search = get_array_value($options, "search");
        if ($search) {
            $search = $this->db->escapeString($search);
            $where .= " AND ($items_table.title LIKE '%$search%' OR $items_table.description LIKE '%$search%')";
        }

        $show_in_client_portal = get_array_value($options, "show_in_client_portal");
        if ($show_in_client_portal) {
            $where .= " AND $items_table.show_in_client_portal=1";
        }

        $category_id = get_array_value($options, "category_id");
        if ($category_id) {
            $where .= " AND $items_table.category_id=$category_id";
        }

        $extra_select = "";
        $login_user_id = get_array_value($options, "user_id");
        if ($login_user_id) {
            $extra_select = ", (SELECT COUNT($order_items_table.id) FROM $order_items_table WHERE $order_items_table.deleted=0 AND $order_items_table.order_id=0 AND $order_items_table.created_by=$login_user_id AND $order_items_table.item_id=$items_table.id) AS added_to_cart";
        }

        $limit_query = "";
        $limit = get_array_value($options, "limit");
        if ($limit) {
            $offset = get_array_value($options, "offset");
            $limit_query = "LIMIT $offset, $limit";
        }

      /*  $sql = "SELECT $items_table.*, $item_categories_table.title as category_title $extra_select
        FROM $items_table
        LEFT JOIN $item_categories_table ON $item_categories_table.id= $items_table.category_id
        WHERE $items_table.deleted=0 $where
        ORDER BY $items_table.title ASC
        $limit_query";
        return $this->db->query($sql);*/


      /*$sql = "SELECT $items_table.*
        FROM $items_table
        $limit_query";
return $this->db->query($sql);*/

$sql = "SELECT * FROM efactorproduct";
return $this->db->query($sql);
    }




/*function get_online_details($options = array()) {
   

    $sql = "SELECT * FROM `efactorproduct` WHERE internet='true'";
    return $this->db->query($sql);
}*/


/*function get_online_details() {
    $builder = $this->db->table('efactorproduct');
    $builder->where('internet', 'true');
    $builder->where('deleted', 0); // optional, if you use soft delete

    return $builder->get()->getResult(); // returns an array of objects
}
*/


function get_online_details() {
    $builder = $this->db->table('efactorproduct');
    $builder->where("internet = 'true'", null, false); // force raw condition
    $builder->where('deleted', 0); // optional if you have this column

    return $builder->get()->getResult();
}



/************************************************/

function default_form_values($itemid) {
    $sql = "SELECT * FROM vendorproducts where id='$itemid'";
    return $this->db->query($sql);    
    }






function get_details_product($node_id) {
       
//$sql = "SELECT * FROM efactorproduct where node_id='$node_id'";

$sql = "SELECT * FROM efactorproduct where node_id='$node_id'";
return $this->db->query($sql);
    }







public function get_brand_products($user_id) {




 $sql5 = "SELECT * FROM users WHERE id = '$user_id'";
        $query = $this->db->query($sql5);
        $fact = $query->getRow(); 

        $vendor_name = $fact->brand_name;
      //  $current_devicetype = $fact->current_devicetype;




//$sql = "SELECT id, node_id, device_type, vendor_name FROM efactorproduct where vendor_name='DHRIO'";

$sql = "SELECT internet, node_id, device_type, model_name, user_id, email, latitude, longitude FROM efactorproduct where vendor_name='$vendor_name'";

//$sql = "SELECT node_id, device_type, model_name, user_id, email FROM efactorproduct where vendor_name='Skytec'";

//$sql = "SELECT * FROM efactorproduct where vendor_name='DHRIO'";


return $this->db->query($sql);
    }



/**************************************************/


function save_selected_values($data) {


 $model_id = $data['model_id'];
        $product_name = $data['model_no'];
        $model_no = $data['product_name'];
     //   $parameter_name = $data['parameter_name'];
       


        if($product_name === 'EFDEFLT V1.0'){
            $sql4 = "UPDATE efactorproduct SET model_number = '$product_name' WHERE node_id = '$model_id'";
            $this->db->query($sql4);
        }else{

            $existing_brand = $this->db->table($product_name)
            ->where('node_id', $model_id)
            ->get()
            ->getRow();

if ($existing_brand) {


    
   /* $sql55 = "INSERT into $product_name SET  selected = 1 WHERE model_number = '$product_name',model_name = '$product_name',device_type = '$model_no',node_id = '$model_id'";
            $this->db->query($sql55);*/


echo '1,,';
  
         $sql56 ="INSERT INTO `$product_name`
SET selected = 1,
    model_number = '$product_name',
    model_name = '$product_name',
    device_type = '$model_no',
    node_id = '$model_id'";

$this->db->query($sql56);

$sql4 = "UPDATE efactorproduct 
    SET model_number = '$product_name', 
        model_name = '$product_name', 
        name = '$model_no', 
        device_type = '$model_no',  
        current_devicetype = CONCAT('$model_no', SUBSTRING(current_devicetype, LOCATE('_', current_devicetype)))   
    WHERE node_id = '$model_id' 
    AND model_number = 'EFDEFLT V1.0' 
    AND device_type = 'input-output'";
$this->db->query($sql4);



} else {

echo 'else';
    $sql4 = "UPDATE efactorproduct 
    SET model_number = '$product_name', 
        model_name = '$product_name', 
        name = '$model_no', 
        device_type = '$model_no',  
        current_devicetype = CONCAT('$model_no', SUBSTRING(current_devicetype, LOCATE('_', current_devicetype)))   
    WHERE node_id = '$model_id' 
    AND model_number = 'EFDEFLT V1.0' 
    AND device_type = 'input-output'";
$this->db->query($sql4);

if ($this->db->affectedRows() > 0) {
        $sql5 = "SELECT * FROM efactorproduct WHERE node_id = '$model_id'";
        $query = $this->db->query($sql5);
        $fact = $query->getRow(); 

        $model_name = $fact->model_name;
        $current_devicetype = $fact->current_devicetype;
 
        $sql6 = "SELECT * FROM product_api WHERE model_name = '$model_name'";
        $query2 = $this->db->query($sql6);
        $initial_values = $query2->getResult(); 
      
        $mapped_values = [];
        foreach ($initial_values as $row) {
            $cmd_defaultvalue = $row->cmd_defaultvalue;
            $cmd_fieldescription = explode(',', $row->cmd_fielddescription);
            $cmd_valueinhexmin = explode(',', $row->cmd_valueinhexmin);
         
            $data_index = array_search('Data', $cmd_fieldescription);
            if ($data_index !== false) {
                $value_for_data = isset($cmd_valueinhexmin[$data_index]) ? $cmd_valueinhexmin[$data_index] : null;
         
                $default_values_array = explode(',', $cmd_defaultvalue);
                if (isset($default_values_array[$data_index])) {
                   
                    $mapped_key = trim($default_values_array[$data_index]); 
                    if ($mapped_key == 'name' || $mapped_key == 'NAME' || $mapped_key == 'Name') {
                        $mapped_values[$mapped_key] = $current_devicetype;
                    }else{
                        $mapped_values[$mapped_key] = $value_for_data;
                    }
                }
            }
        }
        //print_r($mapped_values);
        $default_params = ["
        device_type,
        brandlogo,
        product_image,
        model_name,
        model_number,
        number_of_pages,
        page_names,
        payload,
        node_id,
        module_type,
        client_name,
        client_id,
        user_name,
        user_id,
        access_token,
        request_id,
        mac,
        add_gateway,
        is_added,
        secret_key,
        TZ_properties,
        BR_properties,
        UMI_properties,
        EC_properties,
        CM_properties,
        TU_properties,
        LC_properties,
        display_properties,
        req_status,
        mob_device_token,
        ipaddress,
        current_devicetype,
        ping,
        latitude,
        longitude,
        signin_latitude,
        signin_longitude,
        node_latitude,
        node_longitude,
        phone,
        email,
        app_version,
        fw_version,
        add_node_time,
        ssid,
        wifi_pwd,
        auto_test,
        SUID,
        DUID,
        UDP_CMD,
        UDP_ACK,
        MEDIA,
        Frame,
        FID,
        UserID,
        SDUID_Enable,
        UID_DATA,
        baudrate,
        uartmsgid,
        errorcode" ];
      //  print_r($fact);
       //   print_r($default_params);
      foreach($default_params as $key){
        $dflt22 = $key;
      }
      $dflt23 = explode(',', $dflt22);
      foreach($dflt23 as $key){
        $dflt[] =  array(
            'name' => $key,
        );
      }
 // print_r($dflt);


        $cker = array();

        foreach ($fact as $key => $value) {
            $cker[] = array(
                'name' => $key,
                'value' => $value 
            ); 
        } 
         
       //  print_r($cker);
 
       foreach ($dflt as &$dfltItem) {
        foreach ($cker as $ckerItem) {
            if (trim($dfltItem['name']) === trim($ckerItem['name'])) {
                $dfltItem['value'] = $ckerItem['value'];
            }
        }
    } 
    foreach ($dflt as &$dfltItem) {
        if (trim($dfltItem['name']) === "page_names") {
            $dfltItem['value'] = "Device Communication";
        }elseif (trim($dfltItem['name']) === "baudrate") {
            $dfltItem['value'] = "04";
        }elseif (trim($dfltItem['name']) === "uartmsgid") {
            $dfltItem['value'] = "00";
        }elseif (trim($dfltItem['name']) === "errorcode") {
            $dfltItem['value'] = "00";
        }
    }
   // print_r($dflt);
        
           
          
//$sql3 = "INSERT INTO $product_name WHERE node_id  = '$model_id' AND model_no = '$model_no' ";
//echo $sql3;
 
 
$sql3 = "INSERT INTO `$product_name` (";
$fields = [];
$values = [];
 
foreach ($dflt as $item) {
    $fields[] = $item['name'];
    if (isset($item['value']) && $item['value'] !== '') {
        $values[] = "'" . $item['value'] . "'";
    } else {
        $values[] = "NULL";  
    }
} 
foreach ($mapped_values as $key => $value) {
    $fields[] = "`" . $key . "`";    
    $values[] = "'" . $value . "'";  
} 
$sql3 .= implode(", ", $fields) . ") VALUES (" . implode(", ", $values) . ")";

echo $sql3;  
$this->db->query($sql3);

}else{
    return false;
}
        }
        }
        if($product_name == 'EFDEFLT V1.0'){
            $updateQuery = "UPDATE efactorproduct 
            SET selected = CASE 
                WHEN node_id = ? AND device_type = ? AND model_name = ? THEN '1'
                ELSE '0'
            END
            WHERE device_type = ? AND model_name = ?";
        }else{
                $updateQuery = "UPDATE `$product_name` 
                SET selected = CASE 
                    WHEN node_id = ? AND device_type = ? AND model_name = ? THEN '1'
                    ELSE '0'
                END
                WHERE device_type = ? AND model_name = ?";
        }

return $this->db->query($updateQuery, array($model_id, $model_no, $product_name, $model_no, $product_name));

        
$sql1 = "UPDATE product_api 
         SET selected = '0' 
         WHERE product_name != ?";

$this->db->query($sql1, array($product_name));


$sql2 = "UPDATE product_api 
         SET node_id = ?, 
             selected = '1' 
         WHERE product_name = ? 
         AND model_name = ?";

return $this->db->query($sql2, array($model_id, $model_no, $product_name));


    }
 

    function save_deselected_values($data) {
        $model_id = $data['model_id'];
               $model_no = $data['model_no'];
               $product_name = $data['product_name'];
             //  $parameter_name = $data['parameter_name'];
               
                   $sql4 = "UPDATE efactorproduct SET model_number = 'EFDEFLT V1.0',model_name = 'EFDEFLT V1.0',name = 'input-output',device_type = 'input-output',  current_devicetype = CONCAT('input-output', SUBSTRING(current_devicetype, LOCATE('_', current_devicetype)))   WHERE node_id = '$model_id'";
                   $this->db->query($sql4);
                
      $sql3 = "DELETE FROM `$model_no` WHERE model_number = '$model_no' AND device_type = '$product_name' AND node_id = '$model_id'";
        echo $sql3;
       $this->db->query($sql3);
           }


/******************************************************************************/


public function modal_apisinfo($node_id, $model_number, $user_id)
{ 
if($model_number == "EFDEFLT V1.0"){
$sql = "
            SELECT name,power FROM `efactorproduct`
            WHERE node_id = '$node_id' AND user_id = '$user_id'
        ";
         return $this->db->query($sql)->getResultArray();
}else{
    $check_vendor_product_sql = "
        SELECT COUNT(*) AS count 
        FROM vendorproducts 
        WHERE modelname = '$model_number' 
    ";
     
    $vendor_product_result = $this->db->query($check_vendor_product_sql)->getRowArray();
 
    if ($vendor_product_result['count'] > 0) { 
        $sql = "
            SELECT * FROM `$model_number`
            WHERE node_id = '$node_id' 
        ";
    } else { 
        $sql = "
            SELECT * FROM `efactorproduct`
            WHERE node_id = '$node_id' AND user_id = '$user_id'
        ";
        if($model_number == "EFACT V1.0" || $model_number == "EFACT V1.1" || $model_number == "EFACT V1.2"){
        $sql = "
            SELECT baudrate,uartmsgid,errorcode,name,power,speed,direction,rpm,current,fan_properties,fan_resistance,fan_lmin,fan_lmax,
            fan_frequency,fan_pairs,fan_open_loop_current,fan_power_limit,fan_torque_limit,fan_speed1,fan_speed2,fan_speed3,fan_speed4,
            fan_speed5,fan_speed6,fan_speed7,TZ_properties,BR_properties,UMI_properties,EC_properties,CM_properties,TU_properties,
            LC_properties,display_properties
            FROM `efactorproduct`
            WHERE node_id = '$node_id' AND user_id = '$user_id'
        ";
        }else if($model_number == "EFCKER V1.0"){
        $sql = "
            SELECT baudrate,uartmsgid,errorcode,name,power,cook_time,cookermode,cook_run_temp,cook_max_temp,cooker_properties,recipe,
            pre_time_const,keep_warm_timer,dishes,Pre_timer_constant_mode,Pre_timer,Pre_temperature,Coooker_max_temperature,
            Cooker_constant_mode,Keep_Warm_timer_1,dish,pre_timer_wait_temperature_constant_mode,pre_timer_waiting_time,
            pre_timer_Waiting_temperature,warm_constant_cut_off,cook_wait_temp_constant_mode,cook_waiting_time,cook_Waiting_temperature,
            warm_wait_temp_constant_mode,warm_waiting_time,warm_Waiting_temperature,TZ_properties,BR_properties,UMI_properties,
            EC_properties,CM_properties,TU_properties,LC_properties,display_properties
            FROM `efactorproduct`
            WHERE node_id = '$node_id' AND user_id = '$user_id'
        ";
        }else if($model_number == "EFSWPCP V1.0"){
         $sql = "
            SELECT baudrate,uartmsgid,errorcode,name,power,current,total_watt,swpcp_1ph_properties,high_current_cutoff,
            LOCK_ENABLE_DISABLE,starter_relay_off_timer,start_high_current_cutoff,start_low_current_cutoff,Run_high_current_cutoff,
            Run_low_current_cutoff,high_voltage_cutoff,low_voltage_cutoff,ultra_high_voltage_cutoff,ultra_high_current_cutoff,
            USER_SET_MAX_CURRENT_CUTOFF_LIMIT,USER_AND_DEVICE_MAX_CURRENT_LIMIT,TZ_properties,BR_properties,UMI_properties,
            EC_properties,CM_properties,TU_properties,LC_properties,display_properties
            FROM `efactorproduct`
            WHERE node_id = '$node_id' AND user_id = '$user_id'
        ";
        }else if($model_number == "EFACTOR V1.0"){
        $sql = "
            SELECT baudrate,uartmsgid,errorcode,name,power,bed_number,nurse,personal_assistant,doctor,nurse_resp,
            personal_assistant_resp,doctor_resp
            FROM `efactorproduct`
            WHERE node_id = '$node_id' AND user_id = '$user_id'
        ";
        }else{
        $sql = "
            SELECT name,power FROM `efactorproduct`
            WHERE node_id = '$node_id' AND user_id = '$user_id'
        ";
        }
    } 
    return $this->db->query($sql)->getResultArray();
}

}


public function apisinfo_user_type($current_user_id)
{ 
if($current_user_id == "1"){
$user_type = 'lead';
}else{
       $sql = "
            SELECT * FROM `users`
            WHERE id = '$current_user_id'
        ";
    
    $results = $this->db->query($sql)->getResultArray();

    $user_type = null; 
    if (!empty($results)) {
        $result = $results[0];  
        if (isset($result['user_type'])) {
            $user_type = $result['user_type'];  
        }
    }
}
    return $user_type;   
}






/*****************************************************************************/


    function get_orders($clientid) {

         $order_table = $this->db->prefixTable('orders');

        $sql = "SELECT $order_table.* FROM $order_table
        WHERE $order_table.client_id=$clientid";

         return $this->db->query($sql);

     }

      function get_items($orderid) {

         $order_table = $this->db->prefixTable('order_items');

        $sql = "SELECT $order_table.* FROM $order_table
        WHERE $order_table.order_id=$orderid";

         return $this->db->query($sql);

     }



public function addParamToPage($model_name, $page_no, $param) {
    $builder = $this->db->table('api_page_linking_data');
    $record = $builder->where('model_name', $model_name)->get()->getRowArray();

    if (!$record) return false;

    $pageNames   = json_decode($record['page_names'], true);
    $linkingData = json_decode($record['linking_data'], true);

    $pageName = $pageNames[$page_no] ?? null;
    if (!$pageName) return false;

    if (!isset($linkingData[$pageName])) {
        $linkingData[$pageName] = [];
    }

    
    if (in_array($param, $linkingData[$pageName])) {
        return false; // already exists
    }

    $linkingData[$pageName][] = $param;

    return $builder->where('model_name', $model_name)
                   ->update(['linking_data' => json_encode($linkingData, JSON_UNESCAPED_UNICODE)]);
}







public function updatePageName($model_name, $page_no, $new_page_name)
    {
        // Get the database builder for the table
        $builder = $this->db->table('api_page_linking_data');

        // Fetch the current record for the given model_name
        $record = $builder->where('model_name', $model_name)->get()->getRowArray();

        // If no record is found, log an error and return false
        if (empty($record)) {
            log_message('error', "Model record not found for model_name: {$model_name}");
            return false;
        }

        // Decode the JSON strings into PHP arrays
        $page_names = json_decode($record['page_names'], true);
        $linking_data = json_decode($record['linking_data'], true);

        // Check if the page number exists in the page_names array
        if (!isset($page_names[$page_no])) {
            log_message('error', "Page number {$page_no} not found in page_names for model_name: {$model_name}");
            return false;
        }

        // Store the old page name before updating
        $old_page_name = $page_names[$page_no];

        // Optional: Check if the new page name already exists for another page number
        // This prevents duplicate page names if they are meant to be unique across pages
        foreach ($page_names as $p_num => $p_name) {
            if ($p_num != $page_no && $p_name === $new_page_name) {
                log_message('error', "New page name '{$new_page_name}' already exists for page number {$p_num}.");
                return false; // Return false or throw an exception if duplicates are not allowed
            }
        }

        // Update the page_names array with the new page name
        $page_names[$page_no] = $new_page_name;

        // If the old page name was a key in linking_data, update it to the new page name
        if (isset($linking_data[$old_page_name])) {
            $linking_data[$new_page_name] = $linking_data[$old_page_name]; // Copy data to new key
            unset($linking_data[$old_page_name]); // Remove the old key
            log_message('info', "Updated linking_data key from '{$old_page_name}' to '{$new_page_name}'");
        } else {
            log_message('info', "Old page name '{$old_page_name}' not found as a key in linking_data. No linking_data key update needed.");
        }

        // Encode the updated arrays back into JSON strings
        $updated_page_names_json = json_encode($page_names);
        $updated_linking_data_json = json_encode($linking_data);

        // Prepare the data to be updated in the database
        $data_to_update = [
            'page_names' => $updated_page_names_json,
            'linking_data' => $updated_linking_data_json
        ];

        // Perform the database update
        $result = $builder->where('model_name', $model_name)->update($data_to_update);

        // Log the update operation details for debugging
        log_message('error', 'Update attempt for model: ' . $model_name . ', Data: ' . print_r($data_to_update, true));
        log_message('error', 'Database update result: ' . var_export($result, true));

        return $result; // Returns true on successful update, false otherwise
    }



















public function deleteParamFromPage($model_name, $page_no, $param) {
    $builder = $this->db->table('api_page_linking_data');
    $record = $builder->where('model_name', $model_name)->get()->getRowArray();

    if (!$record) return false;

    $pageNames = json_decode($record['page_names'], true);
    $linkingData = json_decode($record['linking_data'], true);

    $pageName = $pageNames[$page_no] ?? null;
    if (!$pageName || !isset($linkingData[$pageName])) return false;

    $linkingData[$pageName] = array_values(array_diff($linkingData[$pageName], [$param]));

    return $builder->where('model_name', $model_name)
        ->update(['linking_data' => json_encode($linkingData)]);
}







/*
 function save_brand($name, $user_id)
     {

$table = $this->db->prefixTable('brands');

 $sql = "INSERT INTO $table (name, user_id) VALUES ('$name', '$user_id')";

         return $this->db->query($sql);

 }
*/



function save_prod($id,$name,$prodimg,$user_id)
{  
        // Insert new brand
        $data = [
            'id' => $id,
            'name' => $name,        
            'user_id' => $user_id,
             'Product_image' => $prodimg,
        ];
        $this->db->table('productcats')->update($data);
        return true; // Success
   
    print_r($data);
}



function savebrand($data)
     {

$table = $this->db->prefixTable('brands');

 $sql = "INSERT INTO $table (name, user_id) VALUES ('$name', '$user_id')";

         return $this->db->query($sql);

 }


/*
// ✅ Model get function
public function get_model_by_model_name($modelno) {

echo $modelno;
    return $this->db->table('api_page_linking_data')
        ->where('model_name', 'TestModel')
        ->get()
        ->getRowArray();
}
*/

public function get_model_by_model_name($modelno) {
  //  echo "Model Name: " . $modelno . "<br>";

    $result = $this->db->table('api_page_linking_data')
        ->where('model_name', $modelno)
        ->get()
        ->getRowArray();

  /*  echo "<pre>";
    print_r($result);
    echo "</pre>";*/

    return $result;
}









function save_brand($name, $user_id)
{
        $name = $this->db->escape($name);
    $user_id = $this->db->escape($user_id);

        $existing_brand = $this->db->table('brands')
                               ->where('name', $name)
                               ->where('user_id', $user_id)
                               ->get()
                               ->getRow();

    if ($existing_brand) {
        // Brand already exists for the user, return an error
        return "Brand '$name' already exists for this user.";
    } else {
        // Insert new brand
        $data = [
            'name' => $name,
            'user_id' => $user_id
        ];
        $this->db->table('brands')->insert($data);
        return true; // Success
    }
}





public function extract_apis($user_id, $modelno)
{
    $sql = "SELECT parameter_name FROM product_api WHERE model_name = ?";
    $query = $this->db->query($sql, [$modelno]);

    $results = $query->getResultArray();
    $paramNames = [];

    foreach ($results as $row) {
        $paramNames[] = $row['parameter_name'];
    }

    return $paramNames;
}



public function extract_api_default_names($user_id, $modelno)
{
    $sql = "SELECT cmd_defaultvalue, resp_defaultvalue FROM product_api WHERE model_name = ?";
    $query = $this->db->query($sql, [$modelno]);

    $results = $query->getResultArray();
    $paramNames = [];

    foreach ($results as $row) {
        // Explode comma-separated values if needed
        $values = explode(',', $row['cmd_defaultvalue']);
        
        // Clean and filter out empty entries
        foreach ($values as $val) {
            $cleaned = trim($val);
            if ($cleaned !== '' && !in_array($cleaned, $paramNames)) {
                $paramNames[] = $cleaned;
            }
        }
    }

    return $paramNames;
}







/*
function save_brand_edit($id, $name, $user_id)
{


$table = $this->db->prefixTable('brands');

 $sql = "INSERT INTO $table (name, user_id) VALUES ('$name', '$user_id')";

         return $this->db->query($sql);


    
}
*/








public function save_brand_edit($id, $name, $user_id)
    {
                $name = $this->db->escape($name);
        $user_id = $this->db->escape($user_id);

                $existing_brand = $this->db->table($this->table)
                                   ->where('name', $name)
                                   ->where('user_id', $user_id)
                                   ->where('id !=', $id) // Exclude the current brand ID from the check
                                   ->get()
                                   ->getRow();

        if ($existing_brand) {
            
            return "Brand '$name' already exists for this user.";
        } else {
                        $data = [
                'name' => $name
            ];
            $this->db->table($this->table)
                     ->where('id', $id)
                     ->update($data);
            return true; // Success
        }
    }

/*-------------select_app-------------------------*/

public function getUiComponentsByModelNumber($modelNumber)
    {
          return $this->asArray()
                    ->where('model_name', $modelNumber)
                    ->findAll();
    }



public function getModelsByUserId($userId)
{     
      return $this->asArray()
                ->where('user_id', $userId)
		->groupBy('model_name') // Ensures unique model numbers
                ->findAll();
}



/*public function getUiComponentsByModelAndPage($modelNumber, $pageNo)
{
$this->table = 'product_api';
$pageNo = 1;
$result = $this->asArray()
               ->where('model_name', $modelNumber)
               ->where('page_no', $pageNo)
               ->findAll();
//echo $this->getLastQuery();  // This is pseudocode; replace it with the actual method to get the last executed query if available
return $result;
}
*/
/*public function getUiComponentsByModelAndPage($modelNumber, $pageNo)
{
    $this->table = 'product_api';
    
   // CodeIgniter 4 version
$results = $this->db->table($this->table)
                    ->where('model_name', $modelNumber)
                    ->where("FIND_IN_SET(:pageNo:, cmd_uipageno) > 0", ['pageNo' => $pageNo])
                    ->get()
                    ->getResultArray();

//echo $this->getLastQuery();
print_r($results);
    return $results;
}*/


/*public function getUiComponentsByModelAndPage($modelNumber, $pageNo, $user_id)
{
    $this->table = 'product_api';
    
    // CodeIgniter 4 version
    $results = $this->db->table($this->table)
                        ->where('model_name', $modelNumber)
                         ->where("FIND_IN_SET($pageNo, cmd_uipageno) > 0")
                        ->get()
                        ->getResultArray();

//echo $this->db->getLastQuery();
//print_r(['pageNo' => $pageNo]);


//  print_r($results); // Display results for debugging
    return $results;

}*/   //13-06-24


public function getUiComponentsByModelAndPage($modelNumber, $pageNo, $user_id)
{
    $this->table = 'product_api';
    
    // CodeIgniter 4 version
    $query = $this->db->table($this->table)
                      ->where('model_name', $modelNumber)
                      ->where("FIND_IN_SET($pageNo, cmd_uipageno) > 0")
                      ->where('user_id', $user_id); // Adding user_id condition

    $results = $query->get()->getResultArray();

    // Uncomment for debugging
    // echo $this->db->getLastQuery(); // Output the query for debugging
    // print_r(['pageNo' => $pageNo, 'user_id' => $user_id]);

    return $results;
}





/*

public function getModelsWithPagesByUserId($user_id)
{
    $ui_table = $this->db->prefixTable('product_api');

    // Adjusted SQL to fetch the maximum value from `number_of_pages`
    $sql = "SELECT model_name, MAX(number_of_pages) AS total_pages
            FROM $ui_table
            WHERE user_id = $user_id
            GROUP BY model_name
            ORDER BY model_name ASC";

    // Execute the query with parameter binding for security
    $results = $this->db->query($sql, ['userId' => $userId])->getResultArray();

    $organizedModels = [];
    foreach ($results as $result) {
        $totalPages = (int)$result['total_pages']; // Convert the total_pages to integer
        $organizedModels[$result['model_name']] = range(1, $totalPages); // Create an array with pages from 1 to total_pages
    }

    return $organizedModels;
}


*/
/*************************************************/

public function getModelsWithIdsByUserId($userId)
{
  
$sql = "select node_id from efactorproduct where user_id='$userId'";
return $this->db->query($sql);

}

public function getModelnos($userId)
{
  
$sql = "select modelname from vendorproducts where user_id='$userId'";
return $this->db->query($sql);

}


public function getproductname($userId)
{
  
$sql = "select category from vendorproducts where user_id='$userId'";
return $this->db->query($sql);

}




public function getparametername($userId)
{
  
$sql = "select parameter_name from product_api where user_id='$userId'";
return $this->db->query($sql);

}












/*
public function getModelsWithIdsByUserId($user_id)
{
    $sql = "SELECT node_id FROM efactorproduct WHERE user_id=?";
    $query = $this->db->query($sql, array($user_id));
    
    if ($query) {
        return $query->result('array'); // Use result() with 'array' parameter
    } else {
        return false;
    }
}
*/




/*************************************************/

 function get_modeldetails($user_id) {

/*$order_table = $this->db->prefixTable('vendorproducts');
$sql = "SELECT $order_table.* FROM $order_table
        WHERE $order_table.name='$pname'";
return $this->db->query($sql);*/


$sql = "SELECT * FROM vendorproducts where user_id='$user_id'";

return $this->db->query($sql);





     }

     //get_uiddetails

      function get_uiddetails($pname) {

         $order_table = $this->db->prefixTable('items');

        $sql = "SELECT $order_table.* FROM $order_table
        WHERE $order_table.serialno like '$pname%'";

         return $this->db->query($sql);

     }



     //get_itemapis
     function get_itemapis($itemid) {

         $order_table = $this->db->prefixTable('product_api');

        $sql = "SELECT $order_table.* FROM $order_table
        WHERE $order_table.itemid=$itemid";

         return $this->db->query($sql);

     }

     
/*
function get_cats() {

$order_table = $this->db->prefixTable('productcats');
$sql = "SELECT $order_table.* FROM $order_table";
return $this->db->query($sql);

}
function get_brands() {

$order_table = $this->db->prefixTable('brands');
$sql = "SELECT $order_table.* FROM $order_table";
return $this->db->query($sql);

}
*/





function getDataBynodeId($node_id) {

/*$order_table = $this->db->prefixTable('efactor');
$sql = "SELECT $order_table.* FROM $order_table";
return $this->db->query($sql);*/


$sql = "SELECT * FROM efactorproduct where node_id='$node_id'";

return $this->db->query($sql);

}




/*function get_cats($user_id) {

$sql = "SELECT * FROM productcats where user_id='$user_id'";

return $this->db->query($sql);

}*/


public function get_cats($user_id) {
    return $this->db->table('productcats')
        ->select('id, name, Product_image')
        ->where('user_id', $user_id)
        ->get();
}



/*
function get_brands($user_id) {

//$user_id='177';
$sql = "SELECT * FROM brands where user_id='$user_id'";

return $this->db->query($sql);

}

*///24-07-25



function get_brands($user_id) {
    // Use query binding
    return $this->db->query("SELECT * FROM brands WHERE user_id=?", [$user_id]);
}




 function get_details_mapped() {

$order_table = $this->db->prefixTable('mapped_devices');
$sql = "SELECT $order_table.* FROM $order_table";
return $this->db->query($sql);

}




/*
function get_details_api($modelname, $parameter_name) {

$sql = "SELECT * FROM `product_api` WHERE parameter_name = '$parameter_name' and model_name = '$modelname'";
return $this->db->query($sql);

}
*/


function get_details_api($modelname, $parameter_name, $product_name) {



//$sql = "SELECT * FROM `product_api` WHERE parameter_name = '$parameter_name' AND model_name = '$modelname'";

$sql = "SELECT * FROM `product_api` WHERE parameter_name = '$parameter_name' AND model_name = '$modelname' AND product_name = '$product_name'";
return $this->db->query($sql);

}



function get_prods() {

$order_table = $this->db->prefixTable('vendorproducts');
$sql = "SELECT $order_table.* FROM $order_table";
return $this->db->query($sql);

}

     
function get_details_vnsettings($vendor) {

$order_table = $this->db->prefixTable('vnsettings');
$sql = "SELECT $order_table.* FROM $order_table where vendor=$vendor";
return $this->db->query($sql);

}


function get_vendorproducts($user_id) {


$sql = "SELECT * FROM vendorproducts where user_id='$user_id'";

return $this->db->query($sql);




}





public function savePageParameterJsonMapping($modelno, $pageNameMap, $linkingData)
{
    $db = \Config\Database::connect();
    $builder = $db->table('api_page_linking_data');

    $data = [
        'model_name'   => $modelno,
        'page_names'   => json_encode($pageNameMap, JSON_UNESCAPED_UNICODE),
        'linking_data' => json_encode($linkingData, JSON_UNESCAPED_UNICODE),
        'created_at'   => date('Y-m-d H:i:s')
    ];


print_r($data);

    // ❌ No checking, always insert
    $builder->insert($data);

$linking_data_json = $data['linking_data'];
$linking_data = json_decode($linking_data_json, true);




foreach ($linking_data as $page => $params) {
    echo "$page:\n";

    foreach ($params as $param) {
        echo "- $param\n";

        // Escape values to prevent SQL injection
        $escapedPage = addslashes($page);
        $escapedParam = addslashes($param);
        $escapedModel = addslashes($modelno);

        // Page-specific logic
        if ($escapedPage == 'Page 1') {
            $escapedPage = 'Page1.Operation';
        }

        // Update query
        $sql = "UPDATE product_api 
                SET page_names = '$escapedPage' 
                WHERE parameter_name = '$escapedParam' 
                  AND model_name = '$escapedModel'";

        // Execute update
        $this->db->query($sql);
    }

    echo "\n";
}









/*
$productApiBuilder = $db->table('product_api');

foreach ($pageNameMap as $pageName => $paramNames) {
    if (!empty($paramNames)) {
        echo "Updating for Page Name: " . $pageName . "\n";
        echo "Parameter Names: ";
        print_r($paramNames);

        $productApiBuilder->where('model_name', $modelno)
                          ->whereIn('parameter_names', $paramNames)
                          ->update(['page_names' => $pageName]);

        echo "Query Executed: Updated rows with model_name = $modelno and parameter_names in ";
        print_r($paramNames);
        echo " to have page_names = $pageName\n";

        // Reset the query builder for the next iteration
        $productApiBuilder->resetQuery();
    } else {
        echo "Skipped: Empty parameter names for page '$pageName'\n";
    }
}
*/
return true;
}


















/*

function get_vendorproducts() {

$order_table = $this->db->prefixTable('vendorproducts');
$sql = "SELECT $order_table.* FROM $order_table";
return $this->db->query($sql);






}
*/


/**********************************************************************************/

public function getModelsWithPagesByUserId($user_id, $modelno)
{
    $ui_table = $this->db->prefixTable('product_api');

    if($modelno === 'EFDEFLT V1.0'){
        $sql = "SELECT model_name, GROUP_CONCAT(page_names) AS page_names
        FROM $ui_table
        WHERE user_id = 1 AND model_name = ?
        GROUP BY model_name
        ORDER BY model_name ASC";
    
     $results = $this->db->query($sql, [$modelno])->getResultArray();
    
    // Initialize organized models
    $organizedModels = [];
    foreach ($results as $result) {
    $pagesArray = explode(',', $result['page_names']);
    $modelPages = [];
    
    foreach ($pagesArray as $pageName) {
        if (!isset($modelPages[$pageName])) {
            $modelPages[$pageName] = $pageName;
        }
    }
    
    $organizedModels[$result['model_name']] = $modelPages;
    }
    }else{
        // Query for the specified model
        $sql = "SELECT model_name, GROUP_CONCAT(page_names) AS page_names
                FROM $ui_table
                WHERE user_id = ? AND model_name = ?
                GROUP BY model_name
                ORDER BY model_name ASC";
    
        $results = $this->db->query($sql, [$user_id, $modelno])->getResultArray();
    
        // Initialize organized models
        $organizedModels = [];
        foreach ($results as $result) {
            $pagesArray = explode(',', $result['page_names']);
            $modelPages = [];
    
            foreach ($pagesArray as $pageName) {
                if (!isset($modelPages[$pageName])) {
                    $modelPages[$pageName] = $pageName;
                }
            }
    
            $organizedModels[$result['model_name']] = $modelPages;
        }
    }
    // Retrieve pages for the default model
    $defaultModel = 'EFDEFLT V1.1';
    $defaultSql = "SELECT GROUP_CONCAT(page_names) AS page_names
                   FROM $ui_table
                   WHERE model_name = ?";

    $defaultResult = $this->db->query($defaultSql, [$defaultModel])->getRow();

    if ($defaultResult && $defaultResult->page_names) {
        $pagesArray = explode(',', $defaultResult->page_names);
        $defaultModelPages = [];

        foreach ($pagesArray as $pageName) {
            if (!isset($defaultModelPages[$pageName])) {
                $defaultModelPages[$pageName] = $pageName;
            }
        }

        // Merge the default model pages into the relevant model if it exists
        if (isset($organizedModels[$modelno])) {
            $organizedModels[$modelno] = array_merge($organizedModels[$modelno], $defaultModelPages);
        } else {
            // If the specified model doesn't exist, add it
            $organizedModels[$modelno] = $defaultModelPages;
        }
    }

    return $organizedModels;
}

public function controlgetModelsWithPagesByUserId($model_number)
{
    $ui_table = $this->db->prefixTable('product_api');

    // Query for the specified model
    $sql = "SELECT model_name, GROUP_CONCAT(page_names) AS page_names
            FROM $ui_table
            WHERE model_name = ?
            GROUP BY model_name
            ORDER BY model_name ASC";

    $results = $this->db->query($sql, [$model_number])->getResultArray();

    // Initialize organized models
    $organizedModels = [];
    foreach ($results as $result) {
        $pagesArray = explode(',', $result['page_names']);
        $modelPages = [];

        foreach ($pagesArray as $pageName) {
            if (!isset($modelPages[$pageName])) {
                $modelPages[$pageName] = $pageName;
            }
        }

        $organizedModels[$result['model_name']] = $modelPages;
    }

    // Retrieve pages for the default model
    $defaultModel = 'EFDEFLT V1.1';
    $defaultSql = "SELECT GROUP_CONCAT(page_names) AS page_names
                   FROM $ui_table
                   WHERE model_name = ?";

    $defaultResult = $this->db->query($defaultSql, [$defaultModel])->getRow();

    if ($defaultResult && $defaultResult->page_names) {
        $pagesArray = explode(',', $defaultResult->page_names);
        $defaultModelPages = [];

        foreach ($pagesArray as $pageName) {
            if (!isset($defaultModelPages[$pageName])) {
                $defaultModelPages[$pageName] = $pageName;
            }
        }

        // Merge the default model pages into the relevant model if it exists
        if (isset($organizedModels[$model_number])) {
            $organizedModels[$model_number] = array_merge($organizedModels[$model_number], $defaultModelPages);
        } else {
            // If the specified model doesn't exist, add it
            $organizedModels[$model_number] = $defaultModelPages;
        }
    }

    return $organizedModels;
}


public function getConfirmModelsWithPagesByUserId($user_id, $modelno)
{
    $ui_table = $this->db->prefixTable('product_api');

   
    $sql = "SELECT model_name, 
    GROUP_CONCAT(cmd_defaultvalue) AS cmd_defaultvalue, 
    GROUP_CONCAT(resp_defaultvalue) AS resp_defaultvalue
FROM $ui_table
WHERE user_id = ? AND model_name = ?
GROUP BY model_name
ORDER BY model_name ASC";

    
    $results = $this->db->query($sql, [$user_id, $modelno])->getResultArray();
 
    return $results;
}

// public function extract_device_types($user_id, $selectedModelNo)
// {
//     $sql = "SELECT DISTINCT device_type 
//             FROM efactorproduct 
//             WHERE user_id = ? AND model_number = ?";
//     return $this->db->query($sql, [$user_id, $selectedModelNo])->getResultArray();
// }


// public function get_nodeid_by_user_model($user_id, $model_name, $table_name) {
//   /*  $sql = "SELECT node_id 
//             FROM `$table_name` 
//             WHERE user_id = ? AND model_name = ?";*/

// $sql = "SELECT node_id 
//             FROM `EF-001LIGHT01` 
//             WHERE user_id = '177'";

//     return $this->db->query($sql, [$user_id, $model_name])->getResultArray();
// }


public function getConfirmModelsWithPagesByUserId2($user_id, $modelno)
{
    $ui_table = $this->db->prefixTable('product_api');

   
    $sql = "SELECT model_name 
        FROM product_api 
        WHERE user_id = ? AND model_name = ?";
    
    $results = $this->db->query($sql, [$user_id, $modelno])->getResultArray();
 
    return $results;
}



public function Confirm($modelsWithPages,$modelsWithPages2){
   
   // print_r($modelsWithPages2);
   // $params = [];
  //  foreach($modelsWithPages as $param){
//print_r($param['parameter_names']);
//$params = $param['parameter_names'];
    //}
    $default_params = [];
    $default_params = ["  `id` INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `device_type` VARCHAR(25) NOT NULL,
  `brandlogo` VARCHAR(25),
   `auto_testing` VARCHAR(25),
  `product_image` VARCHAR(25),
  `model_name` VARCHAR(25),
  `model_number` VARCHAR(25),
  `number_of_pages` INT,
  `page_names` VARCHAR(25),
  `payload` VARCHAR(150),
  `node_id` VARCHAR(50),
  `module_type` VARCHAR(25),
  `client_name` VARCHAR(25),
  `client_id` VARCHAR(25),
  `developer_name` VARCHAR(25),
  `developer_id` VARCHAR(25),
  `user_name` VARCHAR(25),
  `user_id` VARCHAR(25),
  `access_token` VARCHAR(1024),
  `request_id` VARCHAR(25),
  `mac` VARCHAR(25),
  `add_gateway` VARCHAR(25),
  `is_added` VARCHAR(10),
  `secret_key` VARCHAR(225),
  `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `TZ_properties` VARCHAR(10),
  `BR_properties` VARCHAR(10),
  `UMI_properties` VARCHAR(10),
  `EC_properties` VARCHAR(10),
  `CM_properties` VARCHAR(10),
  `TU_properties` VARCHAR(10),
  `LC_properties` VARCHAR(10),
  `display_properties` VARCHAR(10),
  `req_status` VARCHAR(25),
  `mob_device_token` VARCHAR(1024),
  `ipaddress` VARCHAR(25),
  `current_devicetype` VARCHAR(25),
  `ping` VARCHAR(10),
  `latitude` VARCHAR(50),
  `longitude` VARCHAR(50),
  `signin_latitude` VARCHAR(25),
  `signin_longitude` VARCHAR(25),
  `node_latitude` VARCHAR(25),
  `node_longitude` VARCHAR(25),
  `phone` VARCHAR(25),
  `email` VARCHAR(25),
  `app_version` VARCHAR(25),
  `fw_version` VARCHAR(25),
  `add_node_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `ssid` VARCHAR(25),
  `wifi_pwd` VARCHAR(25),
  `auto_test` VARCHAR(10),
  `selected` INT(10),
  `SUID` VARCHAR(25),
  `DUID` VARCHAR(25),
  `UDP_CMD` VARCHAR(25),
  `UDP_ACK` VARCHAR(25),
  `MEDIA` VARCHAR(25),
  `Frame` VARCHAR(25),
  `FID` VARCHAR(25),
  `UserID` VARCHAR(25),
  `SDUID_Enable` VARCHAR(25),
  `UID_DATA` VARCHAR(25),
    `baudrate` VARCHAR(25),
    `uartmsgid` VARCHAR(25),
    `errorcode` VARCHAR(25)," ];
    //  print_r($default_params);
    //print_r($params);
     $columns = implode(', ', $default_params);
     $individualParams = explode(',', $default_params[0]);
     $individualParams = array_filter(array_map('trim', $individualParams));
     //print_r($individualParams);

     $parameterNames1 = explode(',', $modelsWithPages[0]['cmd_defaultvalue']);
     $parameterNames2 = explode(',', $modelsWithPages[0]['resp_defaultvalue']);
     $productName = $modelsWithPages2[0]['model_name'] ?? null; 
      $parameterNames = array_merge($parameterNames1, $parameterNames2);
     $parameterNames = array_filter(array_unique($parameterNames));
     $parameterNames = array_values($parameterNames);
//echo $productName; 

    $columnDefinitions = array_map(function($col) {
        $col = trim($col);
        $escapedCol = htmlspecialchars($col, ENT_QUOTES, 'UTF-8');
        return "`$escapedCol` VARCHAR(25)";
    }, $parameterNames);
    
    // Combine the column definitions into a single string
    $columnDefinitionsString = implode(', ', $columnDefinitions);
    //echo $columnDefinitionsString;
      $titles22 = array_merge($individualParams, $columnDefinitions);
     $titles11 = array_filter(array_unique($titles22));
     $titles00 = array_values($titles11);
     $titles = implode(', ', $titles00);
  // print_r($titles);
  //  $titles = $columns . ', ' . $columnDefinitionsString;
    // echo $titles;
   // $sql = "CREATE TABLE $productName ($columns $columnDefinitionsString)";
   
   $tableExistsQuery = "SHOW TABLES LIKE '$productName'";
   $tableExists = $this->db->query($tableExistsQuery);
   $tableExistsResult = $tableExists->getRow(); 
   //print_r($tableExistsResult);
   if ($tableExistsResult > 0) {
       
       $existingColumnsQuery = "SHOW COLUMNS FROM $productName";
       $existingColumnsResult = $this->db->query($existingColumnsQuery);
       $tableExistsResult = $existingColumnsResult->getRow(); 
       // print_r($existingColumnsResult);
       $existingColumns = [];
       foreach ($existingColumnsResult->getResultArray() as $row) {
           $existingColumns[] = $row['Field'];
       } 
       //print_r($existingColumns);
       $titlesArray = explode(',', $titles);
       $newColumns = [];
      // print_r($titlesArray);
 
       $columnNames = array_map(function($title) {
        preg_match('/`(.*?)`/', $title, $matches);
        return $matches[1] ?? null;  
    }, $titlesArray);
 //print_r($existingColumns);
 //print_r($columnNames);
   // $newColumns = array_diff($columnNames, $existingColumns);
   $existingColumnsLower = array_map('strtolower', $existingColumns);
$newColumns = array_filter($columnNames, function($column) use ($existingColumnsLower) {
    return !in_array(strtolower($column), $existingColumnsLower);
});
    
     //print_r($newColumns); 
    if (!empty($newColumns)) {
        foreach ($newColumns as $newColumn) {
            $addColumnQuery = "ALTER TABLE `$productName` ADD COLUMN `$newColumn` VARCHAR(25)"; 
            //echo $newColumn;
            $this->db->query($addColumnQuery);
        }
        return "Parameters updated successfully";
    }else{
        return "Parameters already updated";
    }
} else { 
   $sql = "CREATE TABLE `$productName` ($titles)";
       echo $sql;
    $result = $this->db->query($sql);
    if ($result) {
        return true;  
    } else {
        return false;  
    }

 }

}


/*----------------------------------------------------------------------------------*/


public function Confirm_without_pages($modelno)
{
    // Sanitize table name (avoid SQL injection by allowing only alphanumeric + underscore)
  //  $modelno = preg_replace('/[^A-Za-z0-9_]/', '', $modelno);
    $modelno = preg_replace('/[^A-Za-z0-9_ ]/', '', $modelno);

    $sql = "
        CREATE TABLE IF NOT EXISTS `$modelno` (
          `id` INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          `device_type` VARCHAR(25) NOT NULL,
          `brandlogo` VARCHAR(25),
          `auto_testing` VARCHAR(25),
          `product_image` VARCHAR(25),
          `model_name` VARCHAR(25),
          `model_number` VARCHAR(25),
          `number_of_pages` INT,
          `page_names` VARCHAR(25),
          `payload` VARCHAR(150),
          `node_id` VARCHAR(50),
          `module_type` VARCHAR(25),
          `client_name` VARCHAR(25),
          `client_id` VARCHAR(25),
          `developer_name` VARCHAR(25),
          `developer_id` VARCHAR(25),
          `user_name` VARCHAR(25),
          `user_id` VARCHAR(25),
          `access_token` VARCHAR(1024),
          `request_id` VARCHAR(25),
          `mac` VARCHAR(25),
          `add_gateway` VARCHAR(25),
          `is_added` VARCHAR(10),
          `secret_key` VARCHAR(225),
          `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          `TZ_properties` VARCHAR(10),
          `BR_properties` VARCHAR(10),
          `UMI_properties` VARCHAR(10),
          `EC_properties` VARCHAR(10),
          `CM_properties` VARCHAR(10),
          `TU_properties` VARCHAR(10),
          `LC_properties` VARCHAR(10),
          `display_properties` VARCHAR(10),
          `req_status` VARCHAR(25),
          `mob_device_token` VARCHAR(1024),
          `ipaddress` VARCHAR(25),
          `current_devicetype` VARCHAR(25),
          `ping` VARCHAR(10),
          `latitude` VARCHAR(50),
          `longitude` VARCHAR(50),
          `signin_latitude` VARCHAR(25),
          `signin_longitude` VARCHAR(25),
          `node_latitude` VARCHAR(25),
          `node_longitude` VARCHAR(25),
          `phone` VARCHAR(25),
          `email` VARCHAR(25),
          `app_version` VARCHAR(25),
          `fw_version` VARCHAR(25),
          `add_node_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          `ssid` VARCHAR(25),
          `wifi_pwd` VARCHAR(25),
          `auto_test` VARCHAR(10),
          `selected` INT(10),
          `SUID` VARCHAR(25),
          `DUID` VARCHAR(25),
          `UDP_CMD` VARCHAR(25),
          `UDP_ACK` VARCHAR(25),
          `MEDIA` VARCHAR(25),
          `Frame` VARCHAR(25),
          `FID` VARCHAR(25),
          `UserID` VARCHAR(25),
          `SDUID_Enable` VARCHAR(25),
          `UID_DATA` VARCHAR(25)
        )
    ";

    // Execute the SQL
    return $this->db->query($sql);
}









/*************************************************************************************/


public function insert_main_data($data) {
        // Insert main form data into the database
        $this->db->insert('product_api', $data);
        // Return the ID of the inserted row
        return $this->db->insert_id();
    }


public function insert_row_data($main_insert_id, $row_data) {
        // Add main form data ID to the row data
        $row_data['main_form_data_id'] = $main_insert_id;
        // Insert row data into the database
        $this->db->insert('product_api', $row_data);
    }


/*********************************save_api*******************************************/


function saveapi($data, $additional_data, $respframe_data, $errorframe_data, $user_id) {
    $table = $this->db->prefixTable('product_api');
    $results = []; // Array to store query results
 
    $existing_product = $this->db->table('product_api')
                      ->where('parameter_name', $data['cmd_parametername'],)
                      ->where('model_name', $data['modelname'],)
                      ->where('user_id', $user_id)
                      ->get()
                      ->getRow();
  
 if ($existing_product) { 
    return "parameter_name already exists in this model.";
} else { 
$sql = "INSERT INTO $table (brand_name, product_name, model_name, product_description, number_of_pages,sequence_no, page_names, date, itemid, parameter_name, cmd_dataflow, cmd_framesize, cmd_noofrows, cmd_frametrigger, cmd_multipleui, cmd_triggerui,resp_dataflow, resp_framesize, resp_noofrows, resp_frametrigger, resp_multipleui,resp_triggerui, error_dataflow, error_framesize, error_noofrows, error_frametrigger, error_multipleui,error_triggerui, 
cmd_startBytePosition, cmd_endBytePosition, cmd_fieldDescription, cmd_numberOfBytes, cmd_bitSize, cmd_dataType, cmd_valueDefinition, cmd_displayValueMin, cmd_displayValueMax, cmd_valueInHexMin, cmd_valueInHexMax, cmd_uiType, cmd_uiId, cmd_asperui,cmd_sno_asperui,cmd_asperui_values, cmd_uiPageNo, cmd_uiDescriptionInOut, cmd_sliderStepValue, cmd_defaultvalue, cmd_developerNotes, 
resp_startBytePosition,resp_endBytePosition, resp_fieldDescription, resp_numberOfBytes, resp_bitSize, resp_dataType, resp_valueDefinition, resp_displayValueMin, resp_displayValueMax, resp_valueInHexMin, resp_valueInHexMax, resp_uiType, resp_uiId, resp_asperui, resp_sno_asperui, resp_asperui_values, resp_uiPageNo, resp_uiDescriptionInOut, resp_sliderStepValue, resp_defaultvalue, resp_developerNotes, 
error_startBytePosition, error_endBytePosition, error_fieldDescription, error_numberOfBytes, error_bitSize, error_dataType, error_valueDefinition, error_displayValueMin, error_displayValueMax, error_valueInHexMin, error_valueInHexMax, error_uiType, error_uiId, error_asperui, error_sno_asperui, error_asperui_values,error_uiPageNo, error_uiDescriptionInOut, error_sliderStepValue, error_defaultvalue, error_developerNotes, user_id) 
VALUES(?,?,?,?,?,?,?,?,?,?,?, ?,?,?,?,?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
}



/*$sql = "INSERT INTO $table (filename, brand_name, product_name, model_name, product_description, number_of_pages, page_names, date, itemid, cmd_startBytePosition, cmd_endBytePosition, cmd_fieldDescription, cmd_numberOfBytes, cmd_bitSize, cmd_dataType, cmd_valueDefinition, cmd_displayValueMin, cmd_displayValueMax, cmd_valueInHexMin, cmd_valueInHexMax, cmd_uiType, cmd_uiId, cmd_uiPageNo, cmd_uiDescriptionInOut, cmd_sliderStepValue, cmd_developerNotes, resp_startBytePosition, resp_endBytePosition, resp_fieldDescription, resp_numberOfBytes, resp_bitSize, resp_dataType, resp_valueDefinition, resp_displayValueMin, resp_displayValueMax, resp_valueInHexMin, resp_valueInHexMax, resp_uiType, resp_uiId, resp_uiPageNo, resp_uiDescriptionInOut, resp_sliderStepValue, resp_developerNotes, error_startBytePosition, error_endBytePosition, error_fieldDescription, error_numberOfBytes, error_bitSize, error_dataType, error_valueDefinition, error_displayValueMin, error_displayValueMax, error_valueInHexMin, error_valueInHexMax, error_uiType, error_uiId, error_uiPageNo, error_uiDescriptionInOut, error_sliderStepValue, error_developerNotes) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
*/


    $cmd_startBytePosition = [];
    $cmd_endBytePosition = [];
    $cmd_fieldDescription = [];
    $cmd_numberOfBytes = [];
    $cmd_bitSize = [];
    $cmd_dataType = [];
    $cmd_valueDefinition = [];
    $cmd_displayValueMin = [];
    $cmd_displayValueMax = [];
    $cmd_valueInHexMin = [];
    $cmd_valueInHexMax = [];
    $cmd_uiType = [];
    $cmd_uiId = [];
    $cmd_asperui = [];
    $cmd_sno_asperui = [];
    $cmd_asperuivalue = [];
    $cmd_uiPageNo = [];
    $cmd_uiDescriptionInOut = [];
    $cmd_sliderStepValue = [];
    $cmd_defaultvalue = [];
    $cmd_developerNotes = [];

    $resp_startBytePosition = [];
    $resp_endBytePosition = [];
    $resp_fieldDescription = [];
    $resp_numberOfBytes = [];
    $resp_bitSize = [];
    $resp_dataType = [];
    $resp_valueDefinition = [];
    $resp_displayValueMin = [];
    $resp_displayValueMax = [];
    $resp_valueInHexMin = [];
    $resp_valueInHexMax = [];
    $resp_uiType = [];
    $resp_uiId = [];
    $resp_asperui = [];
    $resp_sno_asperui = [];
    $resp_asperuivalue = [];
    $resp_uiPageNo = [];
    $resp_uiDescriptionInOut = [];
    $resp_sliderStepValue = [];
    $resp_defaultvalue = [];
    $resp_developerNotes = [];


    $error_startBytePosition = [];
    $error_endBytePosition = [];
    $error_fieldDescription = [];
    $error_numberOfBytes = [];
    $error_bitSize = [];
    $error_dataType = [];
    $error_valueDefinition = [];
    $error_displayValueMin = [];
    $error_displayValueMax = [];
    $error_valueInHexMin = [];
    $error_valueInHexMax = [];
    $error_uiType = [];
    $error_uiId = [];
    $error_asperui = [];
    $error_sno_asperui = [];
    $error_asperuivalue = [];
    $error_uiPageNo = [];
    $error_uiDescriptionInOut = [];
    $error_sliderStepValue = [];
    $error_defaultvalue = [];
    $error_developerNotes = [];



    // Loop through additional data and extract values
    foreach ($additional_data as $cmd_data) {
        $cmd_startBytePosition[] = $cmd_data['cmd_startBytePosition'];
        $cmd_endBytePosition[] = $cmd_data['cmd_endBytePosition'];
        $cmd_fieldDescription[] = $cmd_data['cmd_fieldDescription'];
        $cmd_numberOfBytes[] = $cmd_data['cmd_numberOfBytes'];
        $cmd_bitSize[] = $cmd_data['cmd_bitSize'];
        $cmd_dataType[] = $cmd_data['cmd_dataType'];
        $cmd_valueDefinition[] = $cmd_data['cmd_valueDefinition'];
        $cmd_displayValueMin[] = $cmd_data['cmd_displayValueMin'];
        $cmd_displayValueMax[] = $cmd_data['cmd_displayValueMax'];
        $cmd_valueInHexMin[] = $cmd_data['cmd_valueInHexMin'];
        $cmd_valueInHexMax[] = $cmd_data['cmd_valueInHexMax'];
        $cmd_uiType[] = $cmd_data['cmd_uiType'];
        $cmd_uiId[] = $cmd_data['cmd_uiId'];
        $cmd_asperui[] = $cmd_data['cmd_asperui'];
        $cmd_sno_asperui[] = $cmd_data['cmd_sno_asperui'];
        $cmd_asperuivalue[] = $cmd_data['cmd_asperuivalue'];
        $cmd_uiPageNo[] = $cmd_data['cmd_uiPageNo'];
        $cmd_uiDescriptionInOut[] = $cmd_data['cmd_uiDescriptionInOut'];
        $cmd_sliderStepValue[] = $cmd_data['cmd_sliderStepValue'];
        $cmd_defaultvalue[] = $cmd_data['cmd_defaultvalue'];
        $cmd_developerNotes[] = $cmd_data['cmd_developerNotes'];
    }

    // Convert arrays to comma-separated strings
    $cmd_startBytePosition = implode(',', $cmd_startBytePosition);
    $cmd_endBytePosition = implode(',', $cmd_endBytePosition);
    $cmd_fieldDescription = implode(',', $cmd_fieldDescription);
    $cmd_numberOfBytes = implode(',', $cmd_numberOfBytes);
    $cmd_bitSize = implode(',', $cmd_bitSize);
    $cmd_dataType = implode(',', $cmd_dataType);
    $cmd_valueDefinition = implode(',', $cmd_valueDefinition);
    $cmd_displayValueMin = implode(',', $cmd_displayValueMin);
    $cmd_displayValueMax = implode(',', $cmd_displayValueMax);
    $cmd_valueInHexMin = implode(',', $cmd_valueInHexMin);
    $cmd_valueInHexMax = implode(',', $cmd_valueInHexMax);
    $cmd_uiType = implode(',', $cmd_uiType);
    $cmd_uiId = implode(',', $cmd_uiId);
    $cmd_asperui = implode(',', $cmd_asperui);
    $cmd_sno_asperui = implode(',', $cmd_sno_asperui);
    $cmd_asperuivalue = implode(',', $cmd_asperuivalue);
    $cmd_uiPageNo = implode(',', $cmd_uiPageNo);
    $cmd_uiDescriptionInOut = implode(',', $cmd_uiDescriptionInOut);
    $cmd_sliderStepValue = implode(',', $cmd_sliderStepValue);
    $cmd_defaultvalue = implode(',', $cmd_defaultvalue);
    $cmd_developerNotes = implode(',', $cmd_developerNotes);



if (is_array($respframe_data) && !empty($respframe_data)) {
    foreach ($respframe_data as $resp_data) {
        $resp_startBytePosition[] = $resp_data['resp_startBytePosition'];
        $resp_endBytePosition[] = $resp_data['resp_endBytePosition'];
        $resp_fieldDescription[] = $resp_data['resp_fieldDescription'];
        $resp_numberOfBytes[] = $resp_data['resp_numberOfBytes'];
        $resp_bitSize[] = $resp_data['resp_bitSize'];
        $resp_dataType[] = $resp_data['resp_dataType'];
        $resp_valueDefinition[] = $resp_data['resp_valueDefinition'];
        $resp_displayValueMin[] = $resp_data['resp_displayValueMin'];
        $resp_displayValueMax[] = $resp_data['resp_displayValueMax'];
        $resp_valueInHexMin[] = $resp_data['resp_valueInHexMin'];
        $resp_valueInHexMax[] = $resp_data['resp_valueInHexMax'];
        $resp_uiType[] = $resp_data['resp_uiType'];
        $resp_uiId[] = $resp_data['resp_uiId'];
        $resp_asperui[] = $resp_data['resp_asperui'];
        $resp_sno_asperui[] = $resp_data['resp_sno_asperui'];
        $resp_asperuivalue[] = $resp_data['resp_asperuivalue'];
        $resp_uiPageNo[] = $resp_data['resp_uiPageNo'];
        $resp_uiDescriptionInOut[] = $resp_data['resp_uiDescriptionInOut'];
        $resp_sliderStepValue[] = $resp_data['resp_sliderStepValue'];
        $resp_defaultvalue[] = $resp_data['resp_defaultvalue'];
        $resp_developerNotes[] = $resp_data['resp_developerNotes'];
    }

    
    $resp_startBytePosition = implode(',', $resp_startBytePosition);
    $resp_endBytePosition = implode(',', $resp_endBytePosition);
    $resp_fieldDescription = implode(',', $resp_fieldDescription);
    $resp_numberOfBytes = implode(',', $resp_numberOfBytes);
    $resp_bitSize = implode(',', $resp_bitSize);
    $resp_dataType = implode(',', $resp_dataType);
    $resp_valueDefinition = implode(',', $resp_valueDefinition);
    $resp_displayValueMin = implode(',', $resp_displayValueMin);
    $resp_displayValueMax = implode(',', $resp_displayValueMax);
    $resp_valueInHexMin = implode(',', $resp_valueInHexMin);
    $resp_valueInHexMax = implode(',', $resp_valueInHexMax);
    $resp_uiType = implode(',', $resp_uiType);
    $resp_uiId = implode(',', $resp_uiId);
    $resp_asperui = implode(',', $resp_asperui);
    $resp_sno_asperui = implode(',', $resp_sno_asperui);
    $resp_asperuivalue = implode(',', $resp_asperuivalue);
    $resp_uiPageNo = implode(',', $resp_uiPageNo);
    $resp_uiDescriptionInOut = implode(',', $resp_uiDescriptionInOut);
    $resp_sliderStepValue = implode(',', $resp_sliderStepValue);
    $resp_defaultvalue = implode(',', $resp_defaultvalue);
    $resp_developerNotes = implode(',', $resp_developerNotes);

} else {
    // Handle the case when $respframe_data is not iterable
   // echo "Response frame data is empty or not an array.";


$resp_startBytePosition = '';
    $resp_endBytePosition = '';
    $resp_fieldDescription = '';
    $resp_numberOfBytes = '';
    $resp_bitSize = '';
    $resp_dataType = '';
    $resp_valueDefinition = '';
    $resp_displayValueMin = '';
    $resp_displayValueMax = '';
    $resp_valueInHexMin = '';
    $resp_valueInHexMax = '';
    $resp_uiType = '';
    $resp_uiId = '';
    $resp_asperui = '';
    $resp_sno_asperui = '';
    $resp_asperuivalue = '';
    $resp_uiPageNo = '';
    $resp_uiDescriptionInOut = '';
    $resp_sliderStepValue = '';
    $resp_defaultvalue = '';
    $resp_developerNotes = '';

}




if (is_array($errorframe_data) && !empty($errorframe_data)) {
    foreach ($errorframe_data as $error_data) {
        $error_startBytePosition[] = $error_data['error_startBytePosition'];
        $error_endBytePosition[] = $error_data['error_endBytePosition'];
        $error_fieldDescription[] = $error_data['error_fieldDescription'];
        $error_numberOfBytes[] = $error_data['error_numberOfBytes'];
        $error_bitSize[] = $error_data['error_bitSize'];
        $error_dataType[] = $error_data['error_dataType'];
        $error_valueDefinition[] = $error_data['error_valueDefinition'];
        $error_displayValueMin[] = $error_data['error_displayValueMin'];
        $error_displayValueMax[] = $error_data['error_displayValueMax'];
        $error_valueInHexMin[] = $error_data['error_valueInHexMin'];
        $error_valueInHexMax[] = $error_data['error_valueInHexMax'];
        $error_uiType[] = $error_data['error_uiType'];
        $error_uiId[] = $error_data['error_uiId'];
        $error_asperui[] = $error_data['error_asperui'];
        $error_sno_asperui[] = $error_data['error_sno_asperui'];
        $error_asperuivalue[] = $error_data['error_asperuivalue'];
        $error_uiPageNo[] = $error_data['error_uiPageNo'];
        $error_uiDescriptionInOut[] = $error_data['error_uiDescriptionInOut'];
        $error_sliderStepValue[] = $error_data['error_sliderStepValue'];
        $error_defaultvalue[] = $error_data['error_defaultvalue'];
        $error_developerNotes[] = $error_data['error_developerNotes'];
    }

    
    $error_startBytePosition = implode(',', $error_startBytePosition);
    $error_endBytePosition = implode(',', $error_endBytePosition);
    $error_fieldDescription = implode(',', $error_fieldDescription);
    $error_numberOfBytes = implode(',', $error_numberOfBytes);
    $error_bitSize = implode(',', $error_bitSize);
    $error_dataType = implode(',', $error_dataType);
    $error_valueDefinition = implode(',', $error_valueDefinition);
    $error_displayValueMin = implode(',', $error_displayValueMin);
    $error_displayValueMax = implode(',', $error_displayValueMax);
    $error_valueInHexMin = implode(',', $error_valueInHexMin);
    $error_valueInHexMax = implode(',', $error_valueInHexMax);
    $error_uiType = implode(',', $error_uiType);
    $error_uiId = implode(',', $error_uiId);
    $error_asperui = implode(',', $error_asperui);
    $error_sno_asperui = implode(',', $error_sno_asperui);
    $error_asperuivalue = implode(',', $error_asperuivalue);
    $error_uiPageNo = implode(',', $error_uiPageNo);
    $error_uiDescriptionInOut = implode(',', $error_uiDescriptionInOut);
    $error_sliderStepValue = implode(',', $error_sliderStepValue);
    $error_defaultvalue = implode(',', $error_defaultvalue);
    $error_developerNotes = implode(',', $error_developerNotes);


} else {
    // Handle the case when $respframe_data is not iterable
   // echo "error frame data is empty or not an array.";

     $error_startBytePosition = '';
    $error_endBytePosition = '';
    $error_fieldDescription = '';
    $error_numberOfBytes = '';
    $error_bitSize = '';
    $error_dataType = '';
    $error_valueDefinition = '';
    $error_displayValueMin = '';
    $error_displayValueMax = '';
    $error_valueInHexMin = '';
    $error_valueInHexMax = '';
    $error_uiType = '';
    $error_uiId = '';
    $error_asperui = '';
    $error_sno_asperui = '';
    $error_asperuivalue = '';
    $error_uiPageNo = '';
    $error_uiDescriptionInOut = '';
    $error_sliderStepValue = '';
    $error_defaultvalue = '';
    $error_developerNotes = '';


}


    // Construct the values array
   $values = [
        
        $data['brandname'],
      //  $data['brandlogo'],
        $data['productname'],
      //  $data['imageDropdown'],
        $data['modelname'],
        $data['productdescription'],
        $data['numberofpages'],
        $data['Sequence'],
        $data['pagenames'],
        $data['date'],
        $data['itemid'], // Add itemid here



        $data['cmd_parametername'],
        $data['cmd_data_flow_direction'],
        $data['cmd_framesizeinbytes'],  
        $data['cmd_noofrows'],
         $data['cmd_frametrigger'],
         $data['cmd_multipleui'],
          $data['cmd_triggerui'],
        $data['resp_data_flow_direction'],
        $data['resp_framesizeinbytes'],
         $data['resp_noofrows'],
        $data['resp_frametrigger'],
        $data['resp_multipleui'],
        $data['resp_triggerui'],
        $data['error_data_flow_direction'],
        $data['error_framesizeinbytes'],
         $data['error_noofrows'],
        $data['error_frametrigger'],
        $data['error_multipleui'],
        $data['error_triggerui'],


     
        $cmd_startBytePosition,
        $cmd_endBytePosition,
        $cmd_fieldDescription,
        $cmd_numberOfBytes,
        $cmd_bitSize,
        $cmd_dataType,
        $cmd_valueDefinition,
        $cmd_displayValueMin,
        $cmd_displayValueMax,
        $cmd_valueInHexMin,
        $cmd_valueInHexMax,
        $cmd_uiType,
        $cmd_uiId,
        $cmd_asperui,
        $cmd_sno_asperui,
        $cmd_asperuivalue,
        $cmd_uiPageNo,     
        $cmd_uiDescriptionInOut,
        $cmd_sliderStepValue,
        $cmd_defaultvalue,
        $cmd_developerNotes,
        $resp_startBytePosition,
        $resp_endBytePosition,
        $resp_fieldDescription,
        $resp_numberOfBytes,
        $resp_bitSize,
        $resp_dataType,
        $resp_valueDefinition,
        $resp_displayValueMin,
        $resp_displayValueMax,
        $resp_valueInHexMin,
        $resp_valueInHexMax,
        $resp_uiType,
        $resp_uiId,
        $resp_asperui,
        $resp_sno_asperui,
        $resp_asperuivalue,
        $resp_uiPageNo,     
        $resp_uiDescriptionInOut,
        $resp_sliderStepValue,
        $resp_defaultvalue,
        $resp_developerNotes,
        $error_startBytePosition,
        $error_endBytePosition,
        $error_fieldDescription,
        $error_numberOfBytes,
        $error_bitSize,
        $error_dataType,
        $error_valueDefinition,
        $error_displayValueMin,
        $error_displayValueMax,
        $error_valueInHexMin,
        $error_valueInHexMax,
        $error_uiType,
        $error_uiId,
        $error_asperui,
        $error_sno_asperui,
        $error_asperuivalue,
        $error_uiPageNo,       
        $error_uiDescriptionInOut,
        $error_sliderStepValue,
        $error_defaultvalue,
        $error_developerNotes,
        $user_id
        


    ];





    // Execute the query
    $result = $this->db->query($sql, $values);

    // Check for database errors
    if (!$result) {
        // Log the database error
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false; // Store false in the results array indicating failure
    } else {
        $results[] = true; // Store true in the results array indicating success
    }

    



    return $results; 
}
/****************************saveapi_edit********************************/


function saveapi_edit($data, $additional_data, $respframe_data, $errorframe_data) {
    
    $table = $this->db->prefixTable('product_api');
    $results = []; 


    $cmd_startBytePosition = [];
    $cmd_endBytePosition = [];
    $cmd_fieldDescription = [];
    $cmd_numberOfBytes = [];
    $cmd_bitSize = [];
    $cmd_dataType = [];
    $cmd_valueDefinition = [];
    $cmd_displayValueMin = [];
    $cmd_displayValueMax = [];
    $cmd_valueInHexMin = [];
    $cmd_valueInHexMax = [];
    $cmd_uiType = [];
    $cmd_uiId = [];
    $cmd_uiPageNo = [];
    $cmd_asperui = [];
    $cmd_sno_asperui = [];
    $cmd_asperuivalue = [];
    $cmd_uiDescriptionInOut = [];
    $cmd_sliderStepValue = [];
    $cmd_defaultvalue = [];
    $cmd_developerNotes = [];
    $resp_startBytePosition = [];
    $resp_endBytePosition = [];
    $resp_fieldDescription = [];
    $resp_numberOfBytes = [];
    $resp_bitSize = [];
    $resp_dataType = [];
    $resp_valueDefinition = [];
    $resp_displayValueMin = [];
    $resp_displayValueMax = [];
    $resp_valueInHexMin = [];
    $resp_valueInHexMax = [];
    $resp_uiType = [];
    $resp_uiId = [];
    $resp_uiPageNo = [];
    $resp_asperui = [];
    $resp_sno_asperui = [];
    $resp_asperuivalue = [];
    $resp_uiDescriptionInOut = [];
    $resp_sliderStepValue = [];
    $resp_defaultvalue = [];
    $resp_developerNotes = [];
    $error_startBytePosition = [];
    $error_endBytePosition = [];
    $error_fieldDescription = [];
    $error_numberOfBytes = [];
    $error_bitSize = [];
    $error_dataType = [];
    $error_valueDefinition = [];
    $error_displayValueMin = [];
    $error_displayValueMax = [];
    $error_valueInHexMin = [];
    $error_valueInHexMax = [];
    $error_uiType = [];
    $error_uiId = [];
    $error_uiPageNo = [];
    $error_asperui = [];
    $error_sno_asperui = [];
    $error_asperuivalue = [];
    $error_uiDescriptionInOut = [];
    $error_sliderStepValue = [];
    $error_defaultvalue = [];
    $error_developerNotes = [];

    foreach ($additional_data as $cmd_data) {
        $cmd_startBytePosition[] = $cmd_data['cmd_startBytePosition'];
        $cmd_endBytePosition[] = $cmd_data['cmd_endBytePosition'];
        $cmd_fieldDescription[] = $cmd_data['cmd_fieldDescription'];
        $cmd_numberOfBytes[] = $cmd_data['cmd_numberOfBytes'];
        $cmd_bitSize[] = $cmd_data['cmd_bitSize'];
        $cmd_dataType[] = $cmd_data['cmd_dataType'];
        $cmd_valueDefinition[] = $cmd_data['cmd_valueDefinition'];
        $cmd_displayValueMin[] = $cmd_data['cmd_displayValueMin'];
        $cmd_displayValueMax[] = $cmd_data['cmd_displayValueMax'];
        $cmd_valueInHexMin[] = $cmd_data['cmd_valueInHexMin'];
        $cmd_valueInHexMax[] = $cmd_data['cmd_valueInHexMax'];
        $cmd_uiType[] = $cmd_data['cmd_uiType'];
        $cmd_uiId[] = $cmd_data['cmd_uiId'];
        $cmd_uiPageNo[] = $cmd_data['cmd_uiPageNo'];
        $cmd_asperui[] = $cmd_data['cmd_asperui'];
        $cmd_sno_asperui[] = $cmd_data['cmd_sno_asperui'];
        $cmd_asperuivalue[] = $cmd_data['cmd_asperuivalue'];
        $cmd_uiDescriptionInOut[] = $cmd_data['cmd_uiDescriptionInOut'];
        $cmd_sliderStepValue[] = $cmd_data['cmd_sliderStepValue'];
        $cmd_defaultvalue[] = $cmd_data['cmd_defaultvalue'];
        $cmd_developerNotes[] = $cmd_data['cmd_developerNotes'];
    }

    $cmd_startBytePosition = implode(',', $cmd_startBytePosition);
    $cmd_endBytePosition = implode(',', $cmd_endBytePosition);
    $cmd_fieldDescription = implode(',', $cmd_fieldDescription);
    $cmd_numberOfBytes = implode(',', $cmd_numberOfBytes);
    $cmd_bitSize = implode(',', $cmd_bitSize);
    $cmd_dataType = implode(',', $cmd_dataType);
    $cmd_valueDefinition = implode(',', $cmd_valueDefinition);
    $cmd_displayValueMin = implode(',', $cmd_displayValueMin);
    $cmd_displayValueMax = implode(',', $cmd_displayValueMax);
    $cmd_valueInHexMin = implode(',', $cmd_valueInHexMin);
    $cmd_valueInHexMax = implode(',', $cmd_valueInHexMax);
    $cmd_uiType = implode(',', $cmd_uiType);
    $cmd_uiId = implode(',', $cmd_uiId);
    $cmd_uiPageNo = implode(',', $cmd_uiPageNo);
    $cmd_asperui = implode(',', $cmd_asperui);
    $cmd_sno_asperui = implode(',', $cmd_sno_asperui);
    $cmd_asperuivalue = implode(',', $cmd_asperuivalue);
    $cmd_uiDescriptionInOut = implode(',', $cmd_uiDescriptionInOut);
    $cmd_sliderStepValue = implode(',', $cmd_sliderStepValue);
    $cmd_defaultvalue = implode(',', $cmd_defaultvalue);
    $cmd_developerNotes = implode(',', $cmd_developerNotes);

 
    foreach ($respframe_data as $resp_data) {
        $resp_startBytePosition[] = $resp_data['resp_startBytePosition'];
        $resp_endBytePosition[] = $resp_data['resp_endBytePosition'];
        $resp_fieldDescription[] = $resp_data['resp_fieldDescription'];
        $resp_numberOfBytes[] = $resp_data['resp_numberOfBytes'];
        $resp_bitSize[] = $resp_data['resp_bitSize'];
        $resp_dataType[] = $resp_data['resp_dataType'];
        $resp_valueDefinition[] = $resp_data['resp_valueDefinition'];
        $resp_displayValueMin[] = $resp_data['resp_displayValueMin'];
        $resp_displayValueMax[] = $resp_data['resp_displayValueMax'];
        $resp_valueInHexMin[] = $resp_data['resp_valueInHexMin'];
        $resp_valueInHexMax[] = $resp_data['resp_valueInHexMax'];
        $resp_uiType[] = $resp_data['resp_uiType'];
        $resp_uiId[] = $resp_data['resp_uiId'];
        $resp_uiPageNo[] = $resp_data['resp_uiPageNo'];
        $resp_asperui[] = $resp_data['resp_asperui'];
        $resp_sno_asperui[] = $resp_data['resp_sno_asperui'];
        $resp_asperuivalue[] = $resp_data['resp_asperuivalue'];
        $resp_uiDescriptionInOut[] = $resp_data['resp_uiDescriptionInOut'];
        $resp_sliderStepValue[] = $resp_data['resp_sliderStepValue'];
        $resp_defaultvalue[] = $resp_data['resp_defaultvalue'];
        $resp_developerNotes[] = $resp_data['resp_developerNotes'];
    }

    
    $resp_startBytePosition = implode(',', $resp_startBytePosition);
    $resp_endBytePosition = implode(',', $resp_endBytePosition);
    $resp_fieldDescription = implode(',', $resp_fieldDescription);
    $resp_numberOfBytes = implode(',', $resp_numberOfBytes);
    $resp_bitSize = implode(',', $resp_bitSize);
    $resp_dataType = implode(',', $resp_dataType);
    $resp_valueDefinition = implode(',', $resp_valueDefinition);
    $resp_displayValueMin = implode(',', $resp_displayValueMin);
    $resp_displayValueMax = implode(',', $resp_displayValueMax);
    $resp_valueInHexMin = implode(',', $resp_valueInHexMin);
    $resp_valueInHexMax = implode(',', $resp_valueInHexMax);
    $resp_uiType = implode(',', $resp_uiType);
    $resp_uiId = implode(',', $resp_uiId);
    $resp_uiPageNo = implode(',', $resp_uiPageNo);
    $resp_asperui = implode(',', $resp_asperui);
    $resp_sno_asperui = implode(',', $resp_sno_asperui);
    $resp_asperuivalue = implode(',', $resp_asperuivalue);
    $resp_uiDescriptionInOut = implode(',', $resp_uiDescriptionInOut);
    $resp_sliderStepValue = implode(',', $resp_sliderStepValue);
    $resp_defaultvalue = implode(',', $resp_defaultvalue);
    $resp_developerNotes = implode(',', $resp_developerNotes);

 


    foreach ($errorframe_data as $error_data) {
        $error_startBytePosition[] = $error_data['error_startBytePosition'];
        $error_endBytePosition[] = $error_data['error_endBytePosition'];
        $error_fieldDescription[] = $error_data['error_fieldDescription'];
        $error_numberOfBytes[] = $error_data['error_numberOfBytes'];
        $error_bitSize[] = $error_data['error_bitSize'];
        $error_dataType[] = $error_data['error_dataType'];
        $error_valueDefinition[] = $error_data['error_valueDefinition'];
        $error_displayValueMin[] = $error_data['error_displayValueMin'];
        $error_displayValueMax[] = $error_data['error_displayValueMax'];
        $error_valueInHexMin[] = $error_data['error_valueInHexMin'];
        $error_valueInHexMax[] = $error_data['error_valueInHexMax'];
        $error_uiType[] = $error_data['error_uiType'];
        $error_uiId[] = $error_data['error_uiId'];
        $error_uiPageNo[] = $error_data['error_uiPageNo'];
        $error_asperui[] = $error_data['error_asperui'];
        $error_sno_asperui[] = $error_data['error_sno_asperui'];
        $error_asperuivalue[] = $error_data['error_asperuivalue'];
        $error_uiDescriptionInOut[] = $error_data['error_uiDescriptionInOut'];
        $error_sliderStepValue[] = $error_data['error_sliderStepValue'];
        $error_defaultvalue[] = $error_data['error_defaultvalue'];
        $error_developerNotes[] = $error_data['error_developerNotes'];
    }

    
    $error_startBytePosition = implode(',', $error_startBytePosition);
    $error_endBytePosition = implode(',', $error_endBytePosition);
    $error_fieldDescription = implode(',', $error_fieldDescription);
    $error_numberOfBytes = implode(',', $error_numberOfBytes);
    $error_bitSize = implode(',', $error_bitSize);
    $error_dataType = implode(',', $error_dataType);
    $error_valueDefinition = implode(',', $error_valueDefinition);
    $error_displayValueMin = implode(',', $error_displayValueMin);
    $error_displayValueMax = implode(',', $error_displayValueMax);
    $error_valueInHexMin = implode(',', $error_valueInHexMin);
    $error_valueInHexMax = implode(',', $error_valueInHexMax);
    $error_uiType = implode(',', $error_uiType);
    $error_uiId = implode(',', $error_uiId);
    $error_uiPageNo = implode(',', $error_uiPageNo);
    $error_asperui = implode(',', $error_asperui);
    $error_sno_asperui = implode(',', $error_sno_asperui);
    $error_asperuivalue = implode(',', $error_asperuivalue);
    $error_uiDescriptionInOut = implode(',', $error_uiDescriptionInOut);
    $error_sliderStepValue = implode(',', $error_sliderStepValue);
    $error_defaultvalue = implode(',', $error_defaultvalue);
    $error_developerNotes = implode(',', $error_developerNotes);




        $values = [
        
        $data['brandname'],
        $data['productname'],
        $data['modelname'],
        $data['productdescription'],
        $data['numberofpages'],
        $data['Sequence'],
        $data['pagenames'],
        $data['date'],


        $data['cmd_parametername'],
        $data['cmd_data_flow_direction'],
        $data['cmd_noofrows'],
        $data['cmd_framesizeinbytes'],
        $data['cmd_frametrigger'],
        $data['cmd_multipleui'],
        $data['cmd_triggerui'],
        
        $data['resp_data_flow_direction'],
        $data['resp_noofrows'],
        $data['resp_framesizeinbytes'],
        $data['resp_frametrigger'],
        $data['resp_multipleui'],
        $data['resp_triggerui'],
       
        $data['error_data_flow_direction'],
        $data['error_noofrows'],
        $data['error_framesizeinbytes'],
        $data['error_frametrigger'],
        $data['error_multipleui'],
        $data['error_triggerui'],
        
 
        $cmd_startBytePosition,
        $cmd_endBytePosition,
        $cmd_fieldDescription,
        $cmd_numberOfBytes,
        $cmd_bitSize,
        $cmd_dataType,
        $cmd_valueDefinition,
        $cmd_displayValueMin,
        $cmd_displayValueMax,
        $cmd_valueInHexMin,
        $cmd_valueInHexMax,
        $cmd_uiType,
        $cmd_uiId,
        $cmd_uiPageNo,
        $cmd_asperui,
        $cmd_sno_asperui,
        $cmd_asperuivalue,
        $cmd_uiDescriptionInOut,
        $cmd_sliderStepValue,
        $cmd_defaultvalue,
        $cmd_developerNotes,
        $resp_startBytePosition,
        $resp_endBytePosition,
        $resp_fieldDescription,
        $resp_numberOfBytes,
        $resp_bitSize,
        $resp_dataType,
        $resp_valueDefinition,
        $resp_displayValueMin,
        $resp_displayValueMax,
        $resp_valueInHexMin,
        $resp_valueInHexMax,
        $resp_uiType,
        $resp_uiId,
        $resp_uiPageNo,
        $resp_asperui,
        $resp_sno_asperui,
        $resp_asperuivalue,
        $resp_uiDescriptionInOut,
        $resp_sliderStepValue,
        $resp_defaultvalue,
        $resp_developerNotes,
        $error_startBytePosition,
        $error_endBytePosition,
        $error_fieldDescription,
        $error_numberOfBytes,
        $error_bitSize,
        $error_dataType,
        $error_valueDefinition,
        $error_displayValueMin,
        $error_displayValueMax,
        $error_valueInHexMin,
        $error_valueInHexMax,
        $error_uiType,
        $error_uiId,
        $error_uiPageNo,
        $error_asperui,
        $error_sno_asperui,
        $error_asperuivalue,
        $error_uiDescriptionInOut,
        $error_sliderStepValue,
        $error_defaultvalue,
        $error_developerNotes


    ];



 
$brandname = $data['brandname'];
//$brandlogo = $data['brandlogo'];
$productname = $data['productname'];
//$imageDropdown = $data['imageDropdown'];
$modelname = $data['modelname'];
$productdescription = $data['productdescription'];
$numberofpages = $data['numberofpages'];
$Sequence = $data['Sequence'];
$pagenames = $data['pagenames'];
$date = $data['date'];
 


$parameter_name = $data['cmd_parametername'];
$cmd_dataflow = $data['cmd_data_flow_direction'];
$cmd_noofrows = $data['cmd_noofrows'];
$cmd_framesize = $data['cmd_framesizeinbytes'];
$cmd_frametrigger = $data['cmd_frametrigger'];
$cmd_multipleui = $data['cmd_multipleui'];
$cmd_triggerui = $data['cmd_triggerui'];

$resp_dataflow = $data['resp_data_flow_direction'];
$resp_noofrows = $data['resp_noofrows'];
$resp_framesize = $data['resp_framesizeinbytes'];
$resp_frametrigger = $data['resp_frametrigger'];
$resp_multipleui = $data['resp_multipleui'];
$resp_triggerui = $data['resp_triggerui'];

$error_dataflow = $data['error_data_flow_direction'];
$error_noofrows = $data['error_noofrows'];
$error_framesize = $data['error_framesizeinbytes']; // Assuming itemid is part of $data array
$error_frametrigger = $data['error_frametrigger'];
$error_multipleui = $data['error_multipleui'];
$error_triggerui = $data['error_triggerui'];


$sql = "UPDATE product_api SET 
    
    brand_name = '$brandname', 
    product_name = '$productname', 
    model_name = '$modelname', 
    product_description = '$productdescription', 
    number_of_pages = '$numberofpages', 
    sequence_no = '$Sequence', 
    page_names = '$pagenames', 
    date = '$date', 

    parameter_name = '$parameter_name', 
    cmd_dataflow = '$cmd_dataflow', 
    cmd_noofrows = '$cmd_noofrows', 
    cmd_framesize = '$cmd_framesize', 
    cmd_frametrigger = '$cmd_frametrigger', 
    cmd_multipleui = '$cmd_multipleui', 
    cmd_triggerui = '$cmd_triggerui',     
    
    resp_dataflow = '$resp_dataflow', 
    resp_noofrows = '$resp_noofrows', 
    resp_framesize = '$resp_framesize', 
    resp_frametrigger = '$resp_frametrigger', 
    resp_multipleui = '$resp_multipleui', 
    resp_triggerui = '$resp_triggerui', 
    
    error_dataflow = '$error_dataflow',
    error_noofrows = '$error_noofrows', 
    error_framesize = '$error_framesize', 
    error_frametrigger = '$error_frametrigger', 
    error_multipleui = '$error_multipleui', 
    error_triggerui = '$error_triggerui', 
    
 

    cmd_startBytePosition = '$cmd_startBytePosition', 
    cmd_endBytePosition = '$cmd_endBytePosition', 
    cmd_fieldDescription = '$cmd_fieldDescription', 
    cmd_numberOfBytes = '$cmd_numberOfBytes', 
    cmd_bitSize = '$cmd_bitSize', 
    cmd_dataType = '$cmd_dataType', 
    cmd_valueDefinition = '$cmd_valueDefinition', 
    cmd_displayValueMin = '$cmd_displayValueMin', 
    cmd_displayValueMax = '$cmd_displayValueMax', 
    cmd_valueInHexMin = '$cmd_valueInHexMin', 
    cmd_valueInHexMax = '$cmd_valueInHexMax', 
    cmd_uiType = '$cmd_uiType', 
    cmd_uiId = '$cmd_uiId', 
    cmd_uiPageNo = '$cmd_uiPageNo', 
    cmd_asperui = '$cmd_asperui', 
    cmd_sno_asperui = '$cmd_sno_asperui', 
    cmd_asperui_values = '$cmd_asperuivalue', 
    cmd_uiDescriptionInOut = '$cmd_uiDescriptionInOut', 
    cmd_sliderStepValue = '$cmd_sliderStepValue', 
    cmd_defaultvalue = '$cmd_defaultvalue', 
    cmd_developerNotes = '$cmd_developerNotes', 
    resp_startBytePosition = '$resp_startBytePosition', 
    resp_endBytePosition = '$resp_endBytePosition', 
    resp_fieldDescription = '$resp_fieldDescription', 
    resp_numberOfBytes = '$resp_numberOfBytes', 
    resp_bitSize = '$resp_bitSize', 
    resp_dataType = '$resp_dataType', 
    resp_valueDefinition = '$resp_valueDefinition', 
    resp_displayValueMin = '$resp_displayValueMin', 
    resp_displayValueMax = '$resp_displayValueMax', 
    resp_valueInHexMin = '$resp_valueInHexMin', 
    resp_valueInHexMax = '$resp_valueInHexMax', 
    resp_uiType = '$resp_uiType', 
    resp_uiId = '$resp_uiId', 
    resp_uiPageNo = '$resp_uiPageNo', 
    resp_asperui = '$resp_asperui', 
    resp_sno_asperui = '$resp_sno_asperui',
    resp_asperui_values = '$resp_asperuivalue', 
    resp_uiDescriptionInOut = '$resp_uiDescriptionInOut', 
    resp_sliderStepValue = '$resp_sliderStepValue',
    resp_defaultvalue = '$resp_defaultvalue',  
    resp_developerNotes = '$resp_developerNotes', 
    error_startBytePosition = '$error_startBytePosition', 
    error_endBytePosition = '$error_endBytePosition', 
    error_fieldDescription = '$error_fieldDescription', 
    error_numberOfBytes = '$error_numberOfBytes', 
    error_bitSize = '$error_bitSize', 
    error_dataType = '$error_dataType', 
    error_valueDefinition = '$error_valueDefinition', 
    error_displayValueMin = '$error_displayValueMin', 
    error_displayValueMax = '$error_displayValueMax', 
    error_valueInHexMin = '$error_valueInHexMin', 
    error_valueInHexMax = '$error_valueInHexMax', 
    error_uiType = '$error_uiType', 
    error_uiId = '$error_uiId', 
    error_uiPageNo = '$error_uiPageNo', 
    error_asperui = '$error_asperui', 
    error_sno_asperui = '$error_sno_asperui', 
    error_asperui_values = '$error_asperuivalue', 
    error_uiDescriptionInOut = '$error_uiDescriptionInOut', 
    error_sliderStepValue = '$error_sliderStepValue', 
    error_defaultvalue = '$error_defaultvalue', 
    error_developerNotes = '$error_developerNotes' 
WHERE parameter_name = '$parameter_name' and model_name = '$modelname'";



    // Execute the query
    $result = $this->db->query($sql, $values);

    // Check for database errors
    if (!$result) {
        // Log the database error
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false; // Store false in the results array indicating failure
    } else {
        $results[] = true; // Store true in the results array indicating success
    }

    

    return $results; 
}





/************************************************************************/



function savecommandapi($data) {


$table = $this->db->prefixTable('product_api');

        $sql = "insert into $table set parameter_name='".$data['cmd_parametername']."',
                                    cmd_dataflow='".$data['cmd_data_flow_direction']."',
                                cmd_framesize='".$data['cmd_framesizeinbytes']."',
                                     cmd_frametrigger='".$data['cmd_frametrigger']."'";
                   

return $this->db->query($sql);

}




function saveresponseapi($data) {

$table = $this->db->prefixTable('product_api');

        $sql = "insert into $table set resp_dataflow='".$data['resp_data_flow_direction']."',
                                resp_framesize='".$data['resp_framesizeinbytes']."',
                                     resp_frametrigger='".$data['resp_frametrigger']."'";
                   
return $this->db->query($sql);
}





function saveerrorapi($data) {

$table = $this->db->prefixTable('product_api');

$sql = "insert into $table set error_dataflow='".$data['error_data_flow_direction']."',
                                error_framesize='".$data['error_framesizeinbytes']."',
                                     error_frametrigger='".$data['error_frametrigger']."'";

return $this->db->query($sql);

}


/******************************************************************************/

function savemapped($data) {

$table = $this->db->prefixTable('mapped_devices');
$sql = "insert into $table set serialno='".$data['serialno']."',uid='".$data['uid']."',modelno='".$data['modelno']."'";
return $this->db->query($sql);

}


/*
function savevendorproduct($data) {

$table = $this->db->prefixTable('vendorproducts');
$sql = "insert into $table set category='".$data['category']."',modelname='".$data['modelname']."',modelno='".$data['modelno']."',description='".$data['description']."'";
return $this->db->query($sql);

}*/


function savevendorproduct($data, $user_id) {
    $table = $this->db->table('vendorproducts');
    
    $existingProduct = $table->where('modelname', $data['modelname'])
                             ->where('modelno', $data['modelno'])
                             ->get()
                             ->getRow();
    
    
    if ($existingProduct) {
        return "Error: Product with modelname '{$data['modelname']}' and modelno '{$data['modelno']}' already exists.";
    }

    
    $insertData = [
        'category' => $data['category'],
        'modelname' => $data['modelname'],
        'modelno' => $data['modelno'],
        'description' => $data['description'],
        'user_id' => $user_id
    ];

    return $table->insert($insertData);
}




function deletemapped($id){

      $table = $this->db->prefixTable('mapped_devices');

        $sql = "delete from $table where id='".$id."'";

         return $this->db->query($sql);
     }


     //deleteapiproduct
        function deleteapiproduct($id)
     {
         $table = $this->db->prefixTable('deviceapis');

        $sql = "delete from $table where id='".$id."'";

         return $this->db->query($sql);
     }



function deletebrand($id)
     {

         $table = $this->db->prefixTable('brands');
         $sql = "delete from $table where id='".$id."'";
         return $this->db->query($sql);

     }



   function deletecat($id)

     {
         $table = $this->db->prefixTable('productcats');

        $sql = "delete from $table where id='".$id."'";

         return $this->db->query($sql);
     }




    function deletevendorproduct($id)

     {
         $table = $this->db->prefixTable('vendorproducts');

        $sql = "delete from $table where id='".$id."'";

         return $this->db->query($sql);
     }




function deleteapi($modelname, $parameter_name, $product_name)
{

$sql = "delete FROM `product_api` WHERE parameter_name = '$parameter_name' AND model_name = '$modelname' AND product_name = '$product_name'";
return $this->db->query($sql);

}

     //save_cat
/*function save_cat($name)
     {

       $table = $this->db->prefixTable('productcats');

        $sql = "insert into $table set name='".$name."'";

         return $this->db->query($sql);

     }*/

/*
  function save_cat($name, $user_id)
     
     {

       $table = $this->db->prefixTable('productcats');
       $sql = "INSERT INTO $table (name, user_id) VALUES ('$name', '$user_id')";
       return $this->db->query($sql);


     }*/




function save_cat($name,$prodimg, $user_id)
{
 // $table = $this->db->prefixTable('productcats');
 // $sql = "INSERT INTO $table (name, user_id) VALUES ('$name','$prodimg','$user_id')";
 // return $this->db->query($sql);
     $existing_product = $this->db->table('productcats')
                      ->where('name', $name)
                      ->where('user_id', $user_id)
                      ->get()
                      ->getRow();
 if ($existing_product) {
    // Brand already exists for the user, return an error
    return "Product '$name' already exists for this user.";
} else {
    // Insert new brand
    $data = [
        'name' => $name,
        'Product_image' => $prodimg,
        'user_id' => $user_id
    ];
    $this->db->table('productcats')->insert($data);
    return true; // Success
}
print_r($data);

}


public function get_item_with_details($id)
{
    return $this->db->table('efactorproduct i')
        ->select('i.id, i.modelno, i.category,
                  m.model_name as modelname,
                  b.brand_name as brand')
        ->join('models m', 'm.id = i.model_id', 'left')
        ->join('brands b', 'b.id = i.brand_id', 'left')
        ->where('i.id', $id)
        ->get()
        ->getRow();
}

public function getNodeIdsByModel($modelname) {
    $rows = $this->db->table($this->table)
                     ->select('node_id')
                     ->where('model_name', $modelname)
                     ->get()
                     ->getResultArray();

    return array_column($rows, 'node_id'); 
}

 public function save_product_description($data) {
        $builder = $this->db->table($this->table);
        $builder->insert($data);

        // Check if insert really happened
        if ($this->db->affectedRows() === 0) {
            log_message('error', 'DB Insert Failed! Check NOT NULL constraints and data: ' . print_r($data, true));
            return 0;
        }

        return $this->db->insertID(); // last inserted ID
    }



// public function saveStickerFields(
//     $sticker_id,
//     $field_name,
//     $field_value,
//     $input_type,
//     $keyword_type,
//     $created_at,
//     $user_id,
//     $modelname
// ) {
//     log_message('info', 'Modal input received: ' . json_encode(func_get_args()));

//     // Check if record exists
//     $existing_product = $this->db->table('sticker_fields')
//                           ->where('modelname', $modelname)
//                           ->get()
//                           ->getRow();

//     if ($existing_product) {
//         // Correct UPDATE syntax
//         $sql = "UPDATE sticker_fields SET
//             sticker_id  = '$sticker_id',
//             field_name  = '$field_name',
//             field_value = '$field_value',
//             input_type  = '$input_type',
//             keyword_type= '$keyword_type',
//             created_at  = '$created_at',
//             user_id     = '$user_id'
//             WHERE modelname = '$modelname'";
//     } else {
//         // INSERT
//         $sql = "INSERT INTO sticker_fields
//             (sticker_id, field_name, field_value, input_type, keyword_type, created_at, user_id, modelname)
//             VALUES
//             ('$sticker_id', '$field_name', '$field_value', '$input_type', '$keyword_type', '$created_at', '$user_id', '$modelname')";
//     }

//     // Execute query
//     return $this->db->query($sql);
// }

// public function saveStickerFields(array $data)
// {
//     $builder = $this->db->table('sticker_fields');
//     log_message('info', '🟡 Incoming Data: ' . json_encode($data, JSON_UNESCAPED_UNICODE));

//     // ✅ 1️⃣ Update directly by ID
//     if (!empty($data['id'])) {
//         $builder->where('id', $data['id']);
//         $result = $builder->update($data);

//         log_message('debug', '🟢 SQL (Update by ID): ' . $this->db->getLastQuery());
//         return $result;
//     }

//     // ✅ 2️⃣ Check existing record by modelname
//     if (!empty($data['modelname'])) {
//         $existing = $builder->where('modelname', $data['modelname'])->get()->getRowArray();
//         log_message('debug', '🔍 SQL (Check existing by modelname): ' . $this->db->getLastQuery());

//         if ($existing) {
//             // 🔹 Preserve existing data if incoming field is null or empty
//             foreach ($data as $key => $value) {
//                 if ($value === null || $value === '') {
//                     $data[$key] = $existing[$key] ?? null;
//                 }
//             }

//             // 🔹 Avoid overwriting the primary key
//             unset($data['id']);

//             // 🔹 Update record safely
//             $builder->where('modelname', $data['modelname']);
//             $builder->update($data);

//             log_message('debug', '🟢 SQL (Merged update by modelname): ' . $this->db->getLastQuery());
//             return true;
//         }
//     }

//     // ✅ 3️⃣ Insert new record (if not found)
//     $builder->insert($data);
//     $insertId = $this->db->insertID();

//     log_message('debug', '🟢 SQL (Insert new record): ' . $this->db->getLastQuery());
//     return $insertId;
// }
// public function saveStickerFields(array $data)
// {
//     $builder = $this->db->table('sticker_fields');
//     log_message('info', '🟡 Incoming Data: ' . json_encode($data, JSON_UNESCAPED_UNICODE));

//     // 1️⃣ Update directly by ID if provided
//     if (!empty($data['id'])) {
//         $builder->where('id', $data['id']);
//         $result = $builder->update($data);
//         log_message('debug', '🟢 SQL (Update by ID): ' . $this->db->getLastQuery());
//         return $result;
//     }

//     // 2️⃣ Check existing record by modelname
//     if (!empty($data['modelname'])) {
//         $existing = $builder->where('modelname', $data['modelname'])->get()->getRowArray();
//         log_message('debug', '🔍 SQL (Check existing by modelname): ' . $this->db->getLastQuery());

//         if ($existing) {
//             // 🔹 Preserve existing data if incoming field is null or empty
//             foreach ($data as $key => $value) {
//                 if ($value === null || $value === '') {
//                     $data[$key] = $existing[$key] ?? null;
//                 }
//             }

//             // 🔹 Avoid overwriting the primary key
//             unset($data['id']);

//             // 🔹 Update record safely
//             $builder->where('modelname', $data['modelname']);
//             $builder->update($data);

//             log_message('debug', '🟢 SQL (Merged update by modelname): ' . $this->db->getLastQuery());
//             return true;
//         }
//     }

//     // 3️⃣ Insert new record if not found
//     $builder->insert($data);
//     $insertId = $this->db->insertID();
//     log_message('debug', '🟢 SQL (Insert new record): ' . $this->db->getLastQuery());
//     return $insertId;
// }

// public function saveStickerFields(array $data)
// {
//     $builder = $this->db->table('sticker_fields');

//     // Update by ID if exists
//     if (!empty($data['id'])) {
//         $builder->where('id', $data['id'])->update($data);
//         return true;
//     }

//     // Update by modelname
//     if (!empty($data['modelname'])) {
//         $existing = $builder->where('modelname', $data['modelname'])->get()->getRowArray();
//         if ($existing) {
//             foreach ($data as $key => $value) {
//                 if ($value === null || $value === '') {
//                     $data[$key] = $existing[$key] ?? null;
//                 }
//             }
//             unset($data['id']);
//             $builder->where('modelname', $data['modelname'])->update($data);
//             return true;
//         }
//     }

//     // Insert new
//     $builder->insert($data);
//     return $this->db->insertID();
// }
// <stop><stop><stop>

// public function saveStickerFields(array $data)
// {
//     $builder = $this->db->table('sticker_fields');

//     // Update by ID if exists
//     if (!empty($data['id'])) {
//         $builder->where('id', $data['id'])->update($data);
//         return true;
//     }

//     // Update by modelname
//     if (!empty($data['modelname'])) {
//         $existing = $builder->where('modelname', $data['modelname'])->get()->getRowArray();
//         if ($existing) {
//             foreach ($data as $key => $value) {
//                 if ($value === null || $value === '') {
//                     $data[$key] = $existing[$key] ?? null;
//                 }
//             }
//             unset($data['id']);
//             $builder->where('modelname', $data['modelname'])->update($data);
//             return true;
//         }
//     }

//     // Insert new
//     $builder->insert($data);
//     return $this->db->insertID();
// }
// public function saveStickerFields(array $data)
// {
//     $builder = $this->db->table('sticker_fields');

//     // 1️⃣ Update by ID if exists
//     if (!empty($data['id'])) {
//         $builder->where('id', $data['id'])->update($data);
//         return true;
//     }

//     // 2️⃣ Update by modelname
//     if (!empty($data['modelname'])) {
//         $existing = $builder->where('modelname', $data['modelname'])->get()->getRowArray();
//         if ($existing) {
//             // Preserve old values if current is empty
//             foreach ($data as $key => $value) {
//                 if ($value === null || $value === '') {
//                     $data[$key] = $existing[$key] ?? null;
//                 }
//             }
//             unset($data['id']);
//             $builder->where('modelname', $data['modelname'])->update($data);
//             return true;
//         }
//     }

//     // 3️⃣ Insert new
//     $builder->insert($data);
//     return $this->db->insertID();
// }
public function saveStickerFields(array $data)
{
    $builder = $this->db->table('sticker_fields');

    // 1️⃣ Update by ID if exists
    if (!empty($data['id'])) {
        $builder->where('id', $data['id'])->update($data);
        return true;
    }

    // 2️⃣ Update by modelname
    if (!empty($data['modelname'])) {
        $existing = $builder->where('modelname', $data['modelname'])->get()->getRowArray();
        if ($existing) {

            // 🔹 Handle positions update
            $positions = !empty($data['positions']) ? json_decode($data['positions'], true) : [];
            $fieldNames  = explode(',', $data['field_name'] ?? '');
            $fieldValues = explode(',', $data['field_value'] ?? '');

            // Map field name => value
            $fieldMap = [];
            foreach ($fieldNames as $i => $fname) {
                $fieldMap[$fname] = $fieldValues[$i] ?? '';
            }

            // Update positions text for matching fields
            foreach ($positions as &$pos) {
                if (!empty($pos['name'])) {
                    foreach ($fieldMap as $fname => $fval) {
                        // check if position name contains field name
                        if (strpos($pos['name'], $fname) !== false) {
                            $pos['text'] = $fname . ': ' . $fval;
                        }
                    }
                }
            }
            unset($pos);
            $data['positions'] = json_encode($positions, JSON_UNESCAPED_UNICODE);

            // 🔹 Preserve old values if current is empty
            foreach ($data as $key => $value) {
                if ($value === null || $value === '') {
                    $data[$key] = $existing[$key] ?? null;
                }
            }

            unset($data['id']);
            $builder->where('modelname', $data['modelname'])->update($data);
            return true;
        }
    }

    // 3️⃣ Insert new
    $builder->insert($data);
    return $this->db->insertID();
}


// public function loadStickerFields($modelname = null)
// {
//     $request = service('request');
//     $modelname = $modelname ?? $request->getGet('modelname');

//     if (empty($modelname)) {
//         return $this->response->setJSON([
//             'status'  => 'error',
//             'message' => 'Model name is required.'
//         ])->setStatusCode(400);
//     }

//     $builder = $this->db->table('sticker_fields');
//     $record = $builder->where('modelname', $modelname)->get()->getRowArray();

//     log_message('info', '📦 loadStickerFields for modelname: ' . $modelname);
//     log_message('debug', '🟢 SQL (loadStickerFields): ' . $this->db->getLastQuery());

//     if (!$record) {
//         return $this->response->setJSON([
//             'status'  => 'empty',
//             'message' => 'No saved fields found for this model.'
//         ]);
//     }

//     // ✅ Decode JSON fields (positions, copy_positions)
//     foreach (['positions', 'copy_positions'] as $jsonField) {
//         if (!empty($record[$jsonField]) && is_string($record[$jsonField])) {
//             $decoded = json_decode($record[$jsonField], true);
//             if (json_last_error() === JSON_ERROR_NONE) {
//                 $record[$jsonField] = $decoded;
//             } else {
//                 $record[$jsonField] = [];
//             }
//         } else {
//             $record[$jsonField] = [];
//         }
//     }

//     // ✅ Cast numeric fields properly
//     $numericFields = [
//         'width_mm', 'height_mm', 'width_px', 'height_px',
//         'orig_width_mm', 'orig_height_mm', 'orig_width_px', 'orig_height_px',
//         'copy_width_mm', 'copy_height_mm', 'copy_width_px', 'copy_height_px',
//         'qr_size_mm'
//     ];

//     foreach ($numericFields as $key) {
//         if (isset($record[$key]) && $record[$key] !== null) {
//             $record[$key] = (float)$record[$key];
//         }
//     }

//     // ✅ Return clean structured response
//     return $this->response->setJSON([
//         'status'  => 'success',
//         'message' => 'Sticker fields loaded successfully!',
//         'data'    => $record
//     ]);
// }

// public function loadStickerFields($modelname = null)
// {
//     $request = service('request');
//     $modelname = $modelname ?? $request->getGet('modelname');

//     if (empty($modelname)) {
//         return $this->response->setJSON([
//             'status'  => 'error',
//             'message' => 'Model name is required.'
//         ])->setStatusCode(400);
//     }

//     $builder = $this->db->table('sticker_fields');
//     $record = $builder->where('modelname', $modelname)->get()->getRowArray();

//     log_message('info', '📦 loadStickerFields for modelname: ' . $modelname);
//     log_message('debug', '🟢 SQL (loadStickerFields): ' . $this->db->getLastQuery());

//     if (!$record) {
//         return $this->response->setJSON([
//             'status'  => 'empty',
//             'message' => 'No saved fields found for this model.'
//         ]);
//     }

//     // ✅ Decode JSON fields (positions, copy_positions) & skip "title" fields
//     foreach (['positions', 'copy_positions'] as $jsonField) {
//         if (!empty($record[$jsonField]) && is_string($record[$jsonField])) {
//             $decoded = json_decode($record[$jsonField], true);

//             if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
//                 // 🧹 Skip "title" or "Title" fields
//                 $decoded = array_values(array_filter($decoded, function ($item) {
//                     if (!isset($item['name'])) return true;
//                     $name = strtolower(trim($item['name']));
//                     return $name !== 'title';
//                 }));
//                 $record[$jsonField] = $decoded;
//             } else {
//                 $record[$jsonField] = [];
//             }
//         } else {
//             $record[$jsonField] = [];
//         }
//     }

//     // ✅ Cast numeric fields properly
//     $numericFields = [
//         'width_mm', 'height_mm', 'width_px', 'height_px',
//         'orig_width_mm', 'orig_height_mm', 'orig_width_px', 'orig_height_px',
//         'copy_width_mm', 'copy_height_mm', 'copy_width_px', 'copy_height_px',
//         'qr_size_mm'
//     ];

//     foreach ($numericFields as $key) {
//         if (isset($record[$key]) && $record[$key] !== null) {
//             $record[$key] = (float)$record[$key];
//         }
//     }

//     // ✅ Return clean structured response
//     return $this->response->setJSON([
//         'status'  => 'success',
//         'message' => 'Sticker fields loaded successfully!',
//         'data'    => $record
//     ]);
// }
public function loadStickerFields($modelname = null)
{
    $request = service('request');
    $modelname = $modelname ?? $request->getGet('modelname');

    if (empty($modelname)) {
        return $this->response->setJSON([
            'status'  => 'error',
            'message' => 'Model name is required.'
        ])->setStatusCode(400);
    }

    $builder = $this->db->table('sticker_fields');
    $record = $builder->where('modelname', $modelname)->get()->getRowArray();

    log_message('info', '📦 loadStickerFields for modelname: ' . $modelname);
    log_message('debug', '🟢 SQL (loadStickerFields): ' . $this->db->getLastQuery());

    if (!$record) {
        return $this->response->setJSON([
            'status'  => 'empty',
            'message' => 'No saved fields found for this model.'
        ]);
    }

    // ✅ Decode JSON fields & skip "title"
    foreach (['positions', 'copy_positions'] as $jsonField) {
        if (!empty($record[$jsonField]) && is_string($record[$jsonField])) {
            $decoded = json_decode($record[$jsonField], true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $decoded = array_values(array_filter($decoded, function ($item) {
                    if (!isset($item['name'])) return true;
                    return strtolower(trim($item['name'])) !== 'title';
                }));
                $record[$jsonField] = $decoded;
            } else {
                $record[$jsonField] = [];
            }
        } else {
            $record[$jsonField] = [];
        }
    }

    // ✅ Cast numeric fields
    $numericFields = [
        'width_mm', 'height_mm', 'width_px', 'height_px',
        'orig_width_mm', 'orig_height_mm', 'orig_width_px', 'orig_height_px',
        'copy_width_mm', 'copy_height_mm', 'copy_width_px', 'copy_height_px',
        'qr_size_mm'
    ];

    foreach ($numericFields as $key) {
        if (isset($record[$key]) && $record[$key] !== null) {
            $record[$key] = (float)$record[$key];
        }
    }

    // ✅ Return clean structured response
    return $this->response->setJSON([
        'status'  => 'success',
        'message' => 'Sticker fields loaded successfully!',
        'data'    => $record
    ]);
}

public function saveCanvasPosition($data)
    {
        $builder = $this->db->table($this->table);

        $existing = $builder->where('modelname', $data['modelname'])->get()->getRowArray();

        $updateData = [];

        if (isset($data['preview_left_mm'])) $updateData['preview_left_mm'] = $data['preview_left_mm'];
        if (isset($data['preview_top_mm'])) $updateData['preview_top_mm'] = $data['preview_top_mm'];
        if (isset($data['copy_left_mm']))   $updateData['copy_left_mm'] = $data['copy_left_mm'];
        if (isset($data['copy_top_mm']))    $updateData['copy_top_mm'] = $data['copy_top_mm'];

        if ($existing) {
            $builder->where('modelname', $data['modelname'])->update($updateData);
        } else {
            $insertData = array_merge(['modelname' => $data['modelname']], $updateData);
            $builder->insert($insertData);
        }

        return ['status' => 'success', 'message' => 'Canvas position saved successfully'];
    }


    // ✅ Fetch saved canvas position (convert mm → px)
    public function getCanvasPosition($modelname, $type)
    {
        $builder = $this->db->table($this->table);
        $leftCol = $type === 'original' ? 'preview_left_mm' : 'copy_left_mm';
        $topCol  = $type === 'original' ? 'preview_top_mm'  : 'copy_top_mm';

        $result = $builder->select("$leftCol, $topCol")
                          ->where('modelname', $modelname)
                          ->orderBy('id', 'DESC')
                          ->get()
                          ->getRowArray();

        if ($result && ($result[$leftCol] !== null || $result[$topCol] !== null)) {
            return [
                'status' => 'success',
                'left'   => floatval($result[$leftCol]) * 7.992,
                'top'    => floatval($result[$topCol]) * 7.992
            ];
        } else {
            return ['status' => 'error', 'message' => 'No saved position found'];
        }
    }

public function getLastPrintPage($userId, $modelname)
{
    return $this->db->table('sticker_fields')
        ->where('user_id', $userId)
        ->where('modelname', $modelname)
        ->orderBy('id', 'DESC')
        ->limit(1)
        ->get()
        ->getRowArray();
}





public function getLastLabel($userId, $modelname)
{
    return $this->db->table('sticker_fields')
        ->where('user_id', $userId)
        ->where('modelname', $modelname)
        ->orderBy('id', 'DESC')
        ->limit(1)
        ->get()
        ->getRowArray();
}



public function getLastCopyLabel($userId, $modelname)
{
    return $this->db->table('sticker_fields')
        ->where('user_id', $userId)
        ->where('modelname', $modelname)
        ->orderBy('id', 'DESC')
        ->limit(1)
        ->get()
        ->getRowArray();
}




    /**
     * Get sticker fields, optional filter by modelname
     */
    public function getFields($modelname = null)
    {
        if ($modelname) {
            return $this->where('modelname', $modelname)->findAll();
        }
        return $this->findAll();
    }

}
// <stop>
// <stop>
// <syop>
// <stop>