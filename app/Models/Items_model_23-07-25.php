<?php

namespace App\Models;

class Items_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'efactorproduct';
//$this->table = 'product_api';

        parent::__construct($this->table);
    }
 
 

/*public function __construct() {
    parent::__construct();
    $this->load->library('input'); // Load the input library
    $this->load->database(); // Load the database library
}*/
 
    
    function get_details_111($options = array()) {
       /* $items_table = $this->db->prefixTable('efactorproduct');
        $order_items_table = $this->db->prefixTable('order_items');
        $item_categories_table = $this->db->prefixTable('item_categories');
 
        $where = "";*/
 
	//$where .= " AND $items_table.id!=$order_items_table.item_id";

     /*   $id = get_array_value($options, "id");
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
        }*/

     
/*
$sql = "SELECT * FROM efactorproduct";
return $this->db->query($sql);*/



$sql = "SELECT `id`, `node_id`, `model_name`, `module_type`, `device_type`, `prod_category`, `vendor_name`, `vendor_id`, `serial_number`, `model_number`, `user_id`, `access_token`, `request_id`, `start_id`, `mac`, `payload`, `device_name`, `direction`, `Hue`, `name`, `power`, `speed`, `baudrate`, `link_comm_mode`, `add_gateway`, `is_added`, `secret_key`, `timestamp`, `output`, `brightness`, `led_indication`, `TZ_properties`, `BR_properties`, `UMI_properties`, `EC_properties`, `CM_properties`, `TU_properties`, `LC_properties`, `time`, `uartmsgid`, `errorcode`, `comm_mode`, `req_status`, `link_devices`, `mob_device_token`, `ipaddress`, `internet`, `uid`, `serialno`, `category_id`, `deleted`, `rpm`, `power_watt`, `current`, `bus_voltage`, `ac`, `user_set_max`, `device_lock`, `device_set_max`, `power_fact`, `total_watt`, `mqtt_auth`, `product_status`, `current_devicetype`, `cook_time`, `cookermode`, `cook_run_temp`, `cook_max_temp`, `ping`, `cooker_properties`, `latitude`, `longitude`, `phone`, `recipe`, `pre_time_const`, `keep_warm_timer`, `dishes`, `share_user`, `user_priority`, `email`, `app_version`, `share_req_id`, `connect_type`, `share_req_status`, `signin_latitude`, `signin_longitude`, `node_latitude`, `node_longitude`, `add_node_time`, `share_time`, `group_name`, `group_req_id`, `power_float`, `current_float`, `bus_voltage_float`, `ac_float`, `ssid`, `wifi_pwd`, `display_properties`, `check_latitude`, `check_longitude`, `fw_version`, `bed_number`, `nurse`, `personal_assistant`, `doctor`, `device_time`, `swpcp_1ph_properties`, `rem_time`, `hood_autoclean`, `hood_speed`, `hood_lamp`, `hood_temp`, `timer`, `high_current_cutoff`, `LOCK_ENABLE_DISABLE`, `starter_relay_off_timer`, `start_high_current_cutoff`, `start_low_current_cutoff`, `Run_high_current_cutoff`, `Run_low_current_cutoff`, `high_voltage_cutoff`, `low_voltage_cutoff`, `ultra_high_voltage_cutoff`, `ultra_high_current_cutoff`, `USER_SET_MAX_CURRENT_CUTOFF_LIMIT`, `USER_AND_DEVICE_MAX_CURRENT_LIMIT`, `ping_details`, `fan_properties`, `fan_resistance`, `fan_lmin`, `fan_lmax`, `fan_frequency`, `fan_pairs`, `fan_open_loop_current`, `fan_power_limit`, `fan_torque_limit`, `fan_speed1`, `fan_speed2`, `fan_speed3`, `fan_speed4`, `fan_speed5`, `fan_speed6`, `fan_speed7`, `fan_button`, `fan_buzzer`, `light_led`, `signup_latitude`, `signup_longitude`, `remote_pair_properties`, `cooker_timer_1`, `cooker_max_temperature_1`, `Keep_warm_1`, `Pre_timer_constant_mode`, `Pre_timer`, `Pre_temperature`, `Coooker_max_temperature`, `Cooker_constant_mode`, `Keep_Warm_timer_1`, `dish`, `pre_timer_wait_temperature_constant_mode`, `pre_timer_waiting_time`, `pre_timer_Waiting_temperature`, `warm_constant_cut_off`, `cook_wait_temp_constant_mode`, `cook_waiting_time`, `cook_Waiting_temperature`, `warm_wait_temp_constant_mode`, `warm_waiting_time`, `warm_Waiting_temperature`, `cooker_ok_button`, `reload_default`, `nurse_resp`, `personal_assistant_resp`, `doctor_resp`, `auto_test`, `brand_logo`, `cooker_led`, `get_status_button`, `page_name`, `SendData`, `DisplayLog`, `Display`, `selected`, `SUID`, `DUID`, `UDP_CMD`, `UDP_ACK`, `MEDIA`, `Frame`, `FID`, `UserID`, `SDUID_Enable`, `UID_DATA`, `auto_testing`, `assigned_to`, `E_Scan`, `configure_status` FROM `efactorproduct`";
 

return $this->db->query($sql);

/*
$result = $this->db->query($sql);
$data = [];
foreach ($result->result_array() as $row) {
    $data[] = array_values($row); // Convert assoc to indexed array
}
return $data;
*/





    }


/*

function get_details($options = []) {
    $builder = $this->db->table('efactorproduct');

    if (!empty($options['category_id'])) {
        $builder->where('category_id', $options['category_id']);
    }

    if (!empty($options['search'])) {
        $builder->groupStart()
            ->like('product_name', $options['search'])
            ->orLike('brand', $options['search'])
            ->orLike('model_number', $options['search'])
            ->groupEnd();
    }

    if (isset($options['length']) && $options['length'] != -1) {
        $builder->limit($options['length'], $options['start'] ?? 0);
    }

    return $builder->get();
}

function get_count($options = []) {
    $builder = $this->db->table('efactorproduct');

    if (!empty($options['category_id'])) {
        $builder->where('category_id', $options['category_id']);
    }

    if (!empty($options['search'])) {
        $builder->groupStart()
            ->like('product_name', $options['search'])
            ->orLike('brand', $options['search'])
            ->orLike('model_number', $options['search'])
            ->groupEnd();
    }

    return $builder->countAllResults();
}

*/



// Function to get filtered details
function get_details($options = []) {
    $builder = $this->db->table('efactorproduct');

    // Apply category filter if provided
    if (!empty($options['category_id'])) {
        $builder->where('category_id', $options['category_id']);
    }

    // Apply search filter if provided
    if (!empty($options['search'])) {
        $builder->groupStart()
            ->like('product_name', $options['search'])
            ->orLike('brand', $options['search'])
            ->orLike('model_number', $options['search'])
            ->groupEnd();
    }

    // Apply limit and offset for pagination
    if (isset($options['length']) && $options['length'] != -1) {
        $builder->limit($options['length'], $options['start'] ?? 0);
    }

    // Return the result set
    return $builder->get();
}


/*
function get_details($options = []) {
    $builder = $this->db->table('items');

    // If search keyword is present, apply it
    if (!empty($options['search'])) {
        $search = $options['search'];
        $builder->groupStart(); // start bracket
        $builder->like('user', $search);
        $builder->orLike('brand', $search);
        $builder->orLike('model_number', $search);
        $builder->orLike('product_name', $search);
        // Add more columns to search if needed
        $builder->groupEnd(); // end bracket
    }

    // Add pagination
    if (!empty($options['limit']) && !empty($options['start'])) {
        $builder->limit($options['limit'], $options['start']);
    }

    // Add ordering
    if (!empty($options['order_by'])) {
        $builder->orderBy($options['order_by'], $options['order']);
    }

    return $builder->get();
}


*/



// Function to get the total count of records (filtered)
function get_count($options = []) {
    $builder = $this->db->table('efactorproduct');

    // Apply category filter if provided
    if (!empty($options['category_id'])) {
        $builder->where('category_id', $options['category_id']);
    }

    // Apply search filter if provided
    if (!empty($options['search'])) {
        $builder->groupStart()
            ->like('product_name', $options['search'])
            ->orLike('brand', $options['search'])
            ->orLike('model_number', $options['search'])
            ->groupEnd();
    }

    // Count all the results after applying filters
    return $builder->countAllResults();
}










/*


function get_details_client($options = array()) {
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

     

$sql = "SELECT * FROM efactorproduct where user_id='394'";
return $this->db->query($sql);


    }
*/

/************************************************/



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


echo $model_id;
echo $product_name;
echo $model_no;      

/*$sql = "UPDATE product_api 
                SET node_id = ?,
               selected='1'               
                WHERE parameter_name = ? 
                AND product_name = ? 
                AND model_name = ?";

        return $this->db->query($sql, array($model_id, $parameter_name, $product_name, $model_no));*/
        if($product_name === 'EFDEFLT V1.0'){
            $sql4 = "UPDATE efactorproduct SET model_number = '$product_name' WHERE node_id = '$model_id'";
            $this->db->query($sql4);
        }else{

            $existing_brand = $this->db->table($product_name)
            ->where('node_id', $model_id)
            ->get()
            ->getRow();

if ($existing_brand) {
    
    $sql55 = "UPDATE $product_name SET  selected = 1 WHERE model_number = '$product_name',model_name = '$product_name',device_type = '$model_no',node_id = '$model_id'";
            $this->db->query($sql55);

} else {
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




/********************************************/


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




/*
 function save_brand($name, $user_id)
     {

$table = $this->db->prefixTable('brands');

 $sql = "INSERT INTO $table (name, user_id) VALUES ('$name', '$user_id')";

         return $this->db->query($sql);

 }
*/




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

    // ❌ No checking, always insert
    $builder->insert($data);



$productApiBuilder = $db->table('product_api');

    foreach ($pageNameMap as $pageName => $paramNames) {
        if (!empty($paramNames)) {
            $productApiBuilder->where('model_name', $modelno)
                              ->whereIn('parameter_names', $paramNames)
                              ->update(['page_names' => $pageName]);

            // Reset the query builder for the next iteration
            $productApiBuilder->resetQuery();
        }
    }

    return true;












}











public function save_display_lable($node_id, $label_name, $uploaded_path) {
    // Prepare the data to update
    $data = [
        'label_name' => $label_name,
        'label_path' => $uploaded_path
    ];

    // Set the where condition and update the table
   $builder = $this->db->table('efactorproduct');
    $builder->where('node_id', $node_id);
    $result = $builder->update($data);

    return $result; // returns TRUE on success, FALSE on failure
}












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




/*
function save_brand($name,$brandlogo, $user_id)
{
       // $name = $this->db->escape($name);
   // $user_id = $this->db->escape($user_id);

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
            'brandlogo' => $brandlogo,
            'user_id' => $user_id
        ];
        $this->db->table('brands')->insert($data);
        return true; // Success
    }
    print_r($data);
}

function save_brand2($id,$brandlogo, $user_id)
{  
        // Insert new brand
        $data = [
            'id' => $id,
            'brandlogo' => $brandlogo,
            'user_id' => $user_id
        ];
        $this->db->table('brands')->insert($data);
        return true; // Success
   
    print_r($data);
}

function save_prod($id,$name,$prodimg,$user_id)
{  
        // Insert new brand
        $data = [
            'id' => $id,
            'name' => $name,
            'Product_image' => $prodimg,
            'user_id' => $user_id
        ];
        $this->db->table('productcats')->update($data);
        return true; // Success
   
    print_r($data);
}



*/








function save_brand($name,$brandlogo, $user_id)
{
       // $name = $this->db->escape($name);
   // $user_id = $this->db->escape($user_id);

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
            'brandlogo' => $brandlogo,
            'user_id' => $user_id
        ];
        $this->db->table('brands')->insert($data);
        return true; // Success
    }
    print_r($data);
}

function save_brand2($id,$brandlogo, $user_id)
{  
        // Insert new brand
        $data = [
            'id' => $id,
            'brandlogo' => $brandlogo,
            'user_id' => $user_id
        ];
        $this->db->table('brands')->insert($data);
        return true; // Success
   
    print_r($data);
}

function save_prod($id,$name,$prodimg,$user_id)
{  
        // Insert new brand
        $data = [
            'id' => $id,
            'name' => $name,
            'Product_image' => $prodimg,
            'user_id' => $user_id
        ];
        $this->db->table('productcats')->update($data);
        return true; // Success
   
    print_r($data);
}


function get_two($itemid) {
    $sql = "SELECT * FROM brands where id='$itemid'";
    return $this->db->query($sql);
        }

        function get_cattwo($itemid) {
            $sql = "SELECT * FROM productcats where id='$itemid'";
            return $this->db->query($sql);
                }



/*
function save_brand_edit($id, $name, $user_id)
{


$table = $this->db->prefixTable('brands');

 $sql = "INSERT INTO $table (name, user_id) VALUES ('$name', '$user_id')";

         return $this->db->query($sql);


    
}
*/



public function save_brand_edit($id, $name, $brandlogo, $user_id)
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
                'name' => $name,
                'brandlogo' => $brandlogo,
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

/*
public function getUiComponentsByModelAndPage($modelNumber, $pageNo, $user_id)
{
    $this->table = 'product_api';
    
    // CodeIgniter 4 version
 /*   $query = $this->db->table($this->table)
                      ->where('model_name', $modelNumber)
                      ->where("FIND_IN_SET($pageNo, cmd_uipageno) > 0")
                      ->where('user_id', $user_id); // Adding user_id condition
*//*
 $query = $this->db->table($this->table)
                      ->where('model_name', $modelNumber)
                      ->where('page_names',$pageNo)
                      ->where('user_id', $user_id); // Adding user_id condition
    $results = $query->get()->getResultArray();

    // Uncomment for debugging
    // echo $this->db->getLastQuery(); // Output the query for debugging
    // print_r(['pageNo' => $pageNo, 'user_id' => $user_id]);

    return $results;
}
*/

public function getUiComponentsByModelAndPage($modelNumber, $pageNo, $user_id)
{
    $this->table = 'product_api';
  if($modelNumber === 'EFDEFLT V1.0'){
    $query1 = $this->db->table($this->table)
    ->where('model_name', $modelNumber)
    ->where('page_names', $pageNo)
    ->where('user_id', 1);
$results1 = $query1->get()->getResultArray();
  }else{
    $query1 = $this->db->table($this->table)
                        ->where('model_name', $modelNumber)
                        ->where('page_names', $pageNo)
                        ->where('user_id', $user_id);
    $results1 = $query1->get()->getResultArray();
  }
    $query2 = $this->db->table($this->table)
                        ->where('model_name', 'EFDEFLT V1.1')
                        ->where('page_names', $pageNo)
                        ->where('user_id', 1);
    $results2 = $query2->get()->getResultArray();
 
    $combinedResults = array_merge($results1, $results2);
    return $combinedResults;
}

public function getinternet($node_id, $modelNumber, $user_id)
{
           $this->table = 'efactorproduct';

        $query = $this->db->table($this->table)
                          ->where('model_name', $modelNumber)
                          ->where('node_id', $node_id)
                          ->where('user_id', $user_id)
                          ->where('selected', 1);  
    
    $results = $query->get()->getResultArray();

    $internet = null; 
    if (!empty($results)) {
        $result = $results[0];  
        if (isset($result['internet'])) {
            $internet = $result['internet'];  
        }
    }

    return $internet
    ;   
}

public function selecteddisplay($modelNumber, $pageNo, $category, $user_id)
{
    if($modelNumber == 'EFDEFLT V1.0'){
        $this->table = 'efactorproduct';

        $query = $this->db->table($this->table)
                          ->where('model_name', $modelNumber)
                          ->where('user_id', $user_id)
                          ->where('selected', 1);  
    }else{
    $this->table = $modelNumber;

    $query = $this->db->table($this->table)
                      ->where('model_name', $modelNumber)
                      ->where('user_id', $user_id)
                      ->where('selected', 1);  
    }
    $results = $query->get()->getResultArray();

    $node_id = null; 
    if (!empty($results)) {
        $result = $results[0];  
        if (isset($result['node_id'])) {
            $node_id = $result['node_id'];  
        }
    }

    return $node_id;   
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
    $results = $this->db->query($sql, ['userId' => '177'])->getResultArray();

    $organizedModels = [];
    foreach ($results as $result) {
        $totalPages = (int)$result['total_pages']; // Convert the total_pages to integer
        $organizedModels[$result['model_name']] = range(0, $totalPages); // Create an array with pages from 1 to total_pages
    }

    return $organizedModels;
}

*/
/*
 
public function getModelsWithPagesByUserId($user_id, $modelno)
{
    $ui_table = $this->db->prefixTable('product_api');

   
    $sql = "SELECT model_name, GROUP_CONCAT(page_names) AS page_names
            FROM $ui_table
            WHERE user_id = ? AND model_name = ?
            GROUP BY model_name
            ORDER BY model_name ASC";

    
    $results = $this->db->query($sql, [$user_id, $modelno])->getResultArray();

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

    return $organizedModels;
}
 
public function controlgetModelsWithPagesByUserId($user_id, $model_number)
{
    $ui_table = $this->db->prefixTable('product_api');

   
    $sql = "SELECT model_name, GROUP_CONCAT(page_names) AS page_names
            FROM $ui_table
            WHERE user_id = ? AND model_name = ?
            GROUP BY model_name
            ORDER BY model_name ASC";
   
    $results = $this->db->query($sql, [$user_id, $model_number])->getResultArray();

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

    return $organizedModels;
}
*/
public function getCatimgWithModelsByUserId($user_id, $modelno, $category){

    $this->table = 'productcats';

    $query = $this->db->table($this->table)
                      ->where('name', $category)
                      ->where('user_id', $user_id);
                      
   
    $results = $query->get()->getResultArray();

    $Product_image = null; 
    if (!empty($results)) {
        $result = $results[0];  
        if (isset($result['Product_image'])) {
            $Product_image = $result['Product_image'];  
        }
    }

    return $Product_image; 
}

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
    `errorcode` VARCHAR(25),
 `device_p2p_control` VARCHAR(25),
  `Mortagage_page` VARCHAR(25),
`Mortagage_time` VARCHAR(25),
 `device_comm_page` VARCHAR(25),
 `status_page` VARCHAR(25)," ];



      print_r($default_params);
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

echo 'if    ';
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

echo 'else    ';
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
/*************************************************/

public function getModelsWithIdsByUserId($userId)
{
  
$sql = "select node_id from efactorproduct where user_id='$userId'";
return $this->db->query($sql);

}

public function getModelnos($userId)
{
  
//$sql = "select model_name from product_api where user_id='$userId'";
$sql = "SELECT model_name, product_name FROM product_api WHERE user_id='$userId'";
return $this->db->query($sql);

}


public function getproductname($userId)
{
  
$sql = "select product_name from product_api where user_id='$userId'";
return $this->db->query($sql);

}




public function getparametername($userId)
{
  
$sql = "select parameter_name from product_api where user_id='$userId'";
return $this->db->query($sql);

}

public function extract_model_name($user_id,$selectedmodelNumber,$pageNo)
{
    $sql = "
        SELECT modelname 
        FROM vendorproducts
        WHERE user_id = '$user_id' AND modelname = '$selectedmodelNumber' 
    ";

    return $this->db->query($sql)->getResultArray();
}

public function extract_page_names($user_id,$selectedmodelNumber,$pageNo)
{
    $sql = "
        SELECT model_name, page_names
        FROM product_api
        WHERE user_id = '$user_id' AND model_name = '$selectedmodelNumber' 
    ";

    return $this->db->query($sql)->getResultArray();
}

public function extract_node_id($user_id,$selectedmodelNumber,$pageNo)
{
  /* $sql = "
        SELECT model_number, node_id
        FROM efactorproduct
        WHERE user_id = '$user_id' AND model_name = '$selectedmodelNumber' 
    ";*/


$sql = "SELECT model_number, node_id
FROM efactorproduct
WHERE user_id = '$user_id' 
  AND model_name = '$selectedmodelNumber' 
  AND configure_status IS NULL";


/*$sql = "SELECT model_number, node_id
    FROM efactorproduct
    WHERE user_id = '$user_id' 
      AND model_name = '$selectedmodelNumber' 
      AND configure_status='NULL'";*/

//$sql = "SELECT node_id FROM config_table WHERE model_name='EF-003FMN03'";
       
    return $this->db->query($sql)->getResultArray();
}

public function extract_router_id($user_id)
{
    $sql = "
        SELECT model_number, node_id
        FROM efactorproduct
        WHERE user_id = '$user_id' AND module_type = 'Gateway'
    ";

    return $this->db->query($sql)->getResultArray();
}


public function extract_parameters($user_id,$selectedmodelNumber,$pageNo)
{
    $sql = "
        SELECT model_name, page_names, parameter_name
        FROM product_api
        WHERE user_id = '$user_id' AND model_name = '$selectedmodelNumber' 
    ";
//echo $sql;
    return $this->db->query($sql)->getResultArray();
}

public function extract_default_names($user_id,$selectedmodelNumber,$pageNo)
{
    $sql = "
        SELECT model_name, page_names, parameter_name, cmd_defaultvalue
        FROM product_api
        WHERE user_id = '$user_id' AND model_name = '$selectedmodelNumber' 
    ";

    return $this->db->query($sql)->getResultArray();
}

public function extract_apis($user_id, $modelno)
{
    $sql = "
        SELECT parameter_name
        FROM product_api
        WHERE user_id = '$user_id' AND model_name = '$modelno'
    ";

    return $this->db->query($sql)->getResultArray();
}

public function extract_pages($user_id, $modelno)
{
    $sql = "
        SELECT page_names
        FROM vendorproducts
        WHERE user_id = '$user_id' AND modelno = '$modelno'
    ";

    return $this->db->query($sql)->getResultArray();
}

public function get_pairing_config($model_no, $user_id)
{
    $sql = "
        SELECT pairing_popup
        FROM pairing_config
        WHERE user_id = '$user_id' AND model_name = '$model_no'
    ";
//echo $sql;
    return $this->db->query($sql)->getResultArray();
}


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





public function getDataBynodeId($node_id) {
   
    $query = $this->db->table('efactorproduct')->where('node_id', $node_id)->get();
    return $query->getRow(); 
}




function get_cats($user_id) {

$sql = "SELECT * FROM productcats where user_id='$user_id'";

return $this->db->query($sql);

}



function get_brands($user_id) {

//$user_id='177';
$sql = "SELECT * FROM brands where user_id='$user_id'";

return $this->db->query($sql);

}

function get_ids() {

//$user_id='177';
$sql = "SELECT * FROM vendorproducts";

return $this->db->query($sql);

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


/*function get_vendorproducts($user_id) {
$sql = "SELECT * FROM vendorproducts where user_id='$user_id'";

return $this->db->query($sql);

}*/


function get_vendorproducts($user_id) {
    $sql = "SELECT * FROM vendorproducts WHERE user_id='$user_id' 
            UNION 
         SELECT * FROM vendorproducts WHERE modelname = 'EFDEFLT V1.0'";   

    return $this->db->query($sql);
}

function default_form_values($itemid) {
    $sql = "SELECT * FROM vendorproducts where id='$itemid'";
    return $this->db->query($sql);    
    }

/*

function get_vendorproducts() {

$order_table = $this->db->prefixTable('vendorproducts');
$sql = "SELECT $order_table.* FROM $order_table";
return $this->db->query($sql);
 
}
*/
  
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

function saveconfig($data, $user_id) {
$modelSelect = $data['modelSelect'];
$pageSelect = $data['pageSelect'];
$nodeSelect = $data['nodeSelect'];   
$textInput = $data['textInput'];
$statusSelect = $data['statusSelect'];
$ModeSelect = $data['ModeSelect'];
$LevelSelect = $data['LevelSelect'];
$keys2 = $data['config_keys'];
$values2 = $data['configValues'];
$remoteaddress = $data['remoteaddress'];
 
$keys = !empty($keys2) ? implode(',', $keys2) : '';
$values = !empty($values2) ? implode(',', $values2) : ''; 
$node_ids = !empty($nodeSelect) ? implode(',', $nodeSelect) : '';
 
$table = $this->db->prefixTable('config_table');
 
$sql_check = "SELECT COUNT(*) as count FROM $table WHERE model_name = ?";
$query_check = $this->db->query($sql_check, [$modelSelect]);
$row = $query_check->getRowArray(); 


print_r($row); 

if ($row['count'] > 0) { 


echo 'If....model_config';

    $sql_update = "UPDATE $table
  SET page_name = ?, node_id = ?, router_id = ?, status = ?, mode = ?, level = ?, config_keys = ?, configValues = ?, remote_address = ?
                    WHERE model_name = ?";
     
    $update_data = [
        $pageSelect,
        $node_ids,
        $textInput,
        $statusSelect,
        $ModeSelect,
        $LevelSelect,
        $keys,
        $values,
        $remoteaddress,
        $modelSelect,
    ];
    
     
  //  $result = $this->db->query($sql_update, $update_data);

echo "Query with placeholders:\n";
    echo $sql_update . "\n";

    // Print the data being bound to the placeholders
    echo "Data for placeholders:\n";
    print_r($update_data);

    // Execute the query
    $result = $this->db->query($sql_update, $update_data);

    // Print the result of the query execution
   // echo "Query result:\n";
    //var_dump($result);
} else {



echo 'Else....model_config';
    
    $sql_insert = "INSERT INTO $table (model_name, page_name, node_id, router_id, status, mode, level, user_id, config_keys, configValues, remote_address) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
     
    $insert_data = [
        $modelSelect,
        $pageSelect,
        $node_ids,
        $textInput,
        $statusSelect,
        $ModeSelect,
        $LevelSelect,
        $user_id,
        $keys,
        $values,
        $remoteaddress
    ];
     
    $result = $this->db->query($sql_insert, $insert_data);
}

$results = [];

if (!$result) {
    log_message('error', 'Database error: ' . $this->db->error()['message']);
    $results[] = false;
} else {
    $results[] = true;
}

return $results;
    
}














function saveparingconfig($data, $user_id) {
 
$modelSelect = $data['modelSelect'];
$pageSelect = $data['pageSelect'];
$nodeSelect = $data['nodeSelect'];   
$textInput = $data['textInput'];
$remoteaddress = $data['remoteaddress'];
  
$node_ids = !empty($nodeSelect) ? implode(',', $nodeSelect) : '';
 
$table = $this->db->prefixTable('pairing_config');
 
$sql_check = "SELECT COUNT(*) as count FROM $table WHERE model_name = ?";
$query_check = $this->db->query($sql_check, [$modelSelect]);
$row = $query_check->getRowArray();  

if ($row['count'] > 0) { 
    $sql_update = "UPDATE $table
  SET page_name = ?, node_id = ?, router_id = ?, remote_address = ?
                    WHERE model_name = ?";
     //echo $sql_update;
    $update_data = [
        $pageSelect,
        $node_ids,
        $textInput,
        $remoteaddress,
        $modelSelect,
    ];
    
     
    $result = $this->db->query($sql_update, $update_data);
} else {
    
    $sql_insert = "INSERT INTO $table (model_name, page_name, node_id, router_id, user_id, remote_address) 
                    VALUES (?, ?, ?, ?, ?, ?)";
    
     
    $insert_data = [
        $modelSelect,
        $pageSelect,
        $node_ids,
        $textInput,
        $user_id, 
        $remoteaddress
    ];
     
    $result = $this->db->query($sql_insert, $insert_data);
}

$results = [];

if (!$result) {
    log_message('error', 'Database error: ' . $this->db->error()['message']);
    $results[] = false;
} else {
    $results[] = true;
}

return $results;
    
}



function extract_params($id, $user_id) { 
    /* $sql = "SELECT cmd_defaultvalue 
             FROM product_api 
             WHERE itemid = ? AND user_id = ?";   
     $query = $this->db->query($sql, [$id, $user_id]); 
     $parameter_names = []; 
     if ($query->getNumRows() > 0) { 
         foreach ($query->getResultArray() as $row) {
             $parameter_names[] = $row['cmd_defaultvalue'];
         }
     } 
     return $parameter_names;*/
     $sql6 = "SELECT * FROM product_api WHERE itemid = '$id' AND user_id = '$user_id'";
     $query2 = $this->db->query($sql6);
     $initial_values = $query2->getResult();
     
     $mapped_values = [];
     foreach ($initial_values as $row) {
         $parameter_name = $row->parameter_name;
         $cmd_defaultvalue = $row->cmd_defaultvalue;
         $resp_defaultvalue = $row->resp_defaultvalue;
          
         $cmd_fieldescription = explode(',', $row->cmd_fielddescription);
        $cmd_datatypes = explode(',', $row->cmd_datatype);
        $cmd_framesizes = explode(',', $row->cmd_framesize);
        $cmd_numberOfbytes = explode(',', $row->cmd_numberOfbytes);
        $cmd_valueinhexmin = explode(',', $row->cmd_displayvaluemin);
        $cmd_valueinhexmax = explode(',', $row->cmd_displayvaluemax);
        $cmduitype = explode(',', $row->cmd_uitype);
        $cmd_uidescriptioninout = explode(',', $row->cmd_uidescriptioninout);

        $resp_fielddescription = explode(',', $row->resp_fieldDescription);
        $resp_dataTypes = explode(',', $row->resp_dataType);
        $resp_numberOfBytes = explode(',', $row->resp_numberOfBytes);
        $resp_valueInHexMin = explode(',', $row->resp_displayValueMin);
        $resp_valueInHexMax = explode(',', $row->resp_displayValueMax);
        $respuiType = explode(',', $row->resp_uiType);
          
         $cmd_startbyteposition = explode(',', $row->cmd_startbytePosition);
         $cmd_endbyteposition = explode(',', $row->cmd_endbytePosition);
         $resp_startBytePosition = explode(',', $row->resp_startBytePosition);
         $resp_endBytePosition = explode(',', $row->resp_endBytePosition);
      
         if (!isset($mapped_values[$parameter_name])) {
             $mapped_values[$parameter_name] = [
                 'cmd' => [],
                 'resp' => []
             ];
         }
      
         foreach ($cmd_fieldescription as $index => $value) {
            if ($value === 'Data') { 
                $cmd_datatype = isset($cmd_datatypes[$index]) ? $cmd_datatypes[$index] : null;
                $cmd_framesize = isset($cmd_framesizes[$index]) ? $cmd_framesizes[$index] : null;

                $cmd_numberOfbyte = isset($cmd_numberOfbytes[$index]) ? $cmd_numberOfbytes[$index] : null;

                $valuemin_for_data_cmd = isset($cmd_valueinhexmin[$index]) ? $cmd_valueinhexmin[$index] : null;
                $valuemax_for_data_cmd = isset($cmd_valueinhexmax[$index]) ? $cmd_valueinhexmax[$index] : null;
                 
                $start_byte_cmd = isset($cmd_startbyteposition[$index]) ? $cmd_startbyteposition[$index] : null;
                $end_byte_cmd = isset($cmd_endbyteposition[$index]) ? $cmd_endbyteposition[$index] : null;

                $cmd_uitypes = isset($cmduitype[$index]) ? $cmduitype[$index] : null;
     
                $cmd_uidescriptioninouts = isset($cmd_uidescriptioninout[$index]) ? $cmd_uidescriptioninout[$index] : null;

                $cmd_default_values_array = explode(',', $cmd_defaultvalue);
                if (isset($cmd_default_values_array[$index])) {
                    $cmd_default = trim($cmd_default_values_array[$index]);
     
                    $mapped_values[$parameter_name]['cmd'][] = [
                        'cmd_datatype' => $cmd_datatype,
                        'cmd_framesize' => $cmd_framesize,
                        'cmd_numberOfbyte' => $cmd_numberOfbyte,
                        'cmd_min' => $valuemin_for_data_cmd,
                        'cmd_max' => $valuemax_for_data_cmd,
                        'cmd_default' => $cmd_default,
                        'cmd_startbyteposition' => $start_byte_cmd,
                        'cmd_endbyteposition' => $end_byte_cmd,
                        'cmd_uitype' => $cmd_uitypes,
                        'cmd_uidescriptioninout' => $cmd_uidescriptioninouts
                    ];
                }
            }
        }
      
        foreach ($resp_fielddescription as $index => $value) {
            if ($value === 'Data') { 
                $resp_dataType = isset($resp_dataTypes[$index]) ? $resp_dataTypes[$index] : null;

                $resp_numberOfByte = isset($resp_numberOfBytes[$index]) ? $resp_numberOfBytes[$index] : null;

                $valuemin_for_data_resp = isset($resp_valueInHexMin[$index]) ? $resp_valueInHexMin[$index] : null;
                $valuemax_for_data_resp = isset($resp_valueInHexMax[$index]) ? $resp_valueInHexMax[$index] : null;
                 
                $start_byte_resp = isset($resp_startBytePosition[$index]) ? $resp_startBytePosition[$index] : null;
                $end_byte_resp = isset($resp_endBytePosition[$index]) ? $resp_endBytePosition[$index] : null;

                $respuiTypes = isset($respuiType[$index]) ? $respuiType[$index] : null;
     
                $resp_default_values_array = explode(',', $resp_defaultvalue);
                if (isset($resp_default_values_array[$index])) {
                    $resp_default = trim($resp_default_values_array[$index]);
     
                    $mapped_values[$parameter_name]['resp'][] = [
                        'resp_dataType' => $resp_dataType,
                        'resp_numberOfByte' => $resp_numberOfByte,
                        'resp_min' => $valuemin_for_data_resp,
                        'resp_max' => $valuemax_for_data_resp,
                        'resp_default' => $resp_default,
                        'resp_startbyteposition' => $start_byte_resp,
                        'resp_endbyteposition' => $end_byte_resp,
                        'resp_uiType' => $respuiTypes
                    ];
                }
            }
        }
     }
     
     return $mapped_values;
 }

function specifications_gc_api($data, $user_id) {
    $table = $this->db->prefixTable('vendorproducts');
    $results = [];  
  
   $values = [
        $data['guarantee_card'],
        $data['guarantee_card_file'], 
    ]; 
    $guarantee_card = $data['guarantee_card'];
$guarantee_card_file = $data['guarantee_card_file']; 
$id = $data['id'];
$modelno = $data['modelno'];
 
    $sql = "UPDATE $table SET 
    guarantee_card = '$guarantee_card', 
    guarantee_card_file = '$guarantee_card_file' 
WHERE user_id = '$user_id' AND id = '$id'";
 //echo $sql; 
    $result = $this->db->query($sql, $values);
    
    if (!$result) { 
        
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false;   
    } else { 
        $results[] = true;  
    }  
    return $results;  
}

function specifications_vid_api($data, $user_id) {
    $table = $this->db->prefixTable('vendorproducts');
    $results = [];  
 
    $specific_vid = $data['specific_vid'];
    $specific_vid_file = $data['specific_vid_file'];
    $id = $data['id'];
    $modelno = $data['modelno'];
 
    $sql = "SELECT specific_vid_file FROM $table WHERE user_id = '$user_id' AND id = '$id'";
    $query = $this->db->query($sql);
    $current_vid_file = $query->getRowArray();  
     
    if (!empty($current_vid_file['specific_vid_file'])) { 
        $specific_vid_file = $current_vid_file['specific_vid_file'] . $specific_vid_file;
    }
 
    $sql = "UPDATE $table SET  
                specific_vid = ?, 
                specific_vid_file = ? 
            WHERE user_id = ? AND id = ?";
 
    $result = $this->db->query($sql, [$specific_vid, $specific_vid_file, $user_id, $id]);

    if (!$result) {  
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false;   
    } else {  
        $results[] = true;  
    }

    return $results;  
}


function specificationsapi($data, $user_id) {
    $table = $this->db->prefixTable('autotest');
    $results = [];  
  
   $values = [ 
        $data['id'], 
        $data['modelno'], 
        $data['cmd_values'], 
        $data['cmd_time'],     
        $data['cmd_startbyte'], 
        $data['cmd_min'],          
        $data['cmd_max'], 
        $data['cmd_default'],    
        $data['cmd_param_names'],
        $data['resp_min_value'], 
        $data['resp_max_value'],      
        $data['resp_default'],  
        $data['resp_param_names'],   
    ];  
$id = $data['id'];
$modelno = $data['modelno'];
$cmd_value = $data['cmd_values'];
$cmd_time = $data['cmd_time'];
$cmd_startbyte = $data['cmd_startbyte'];
$cmd_min = $data['cmd_min'];
$cmd_max = $data['cmd_max'];
$cmd_default = $data['cmd_default']; 
$cmd_param_names = $data['cmd_param_names']; 
$resp_min_value = $data['resp_min_value'];
$resp_max_value = $data['resp_max_value'];
$resp_default = $data['resp_default']; 
$resp_startbyteposition = $data['resp_startbyteposition']; 
$resp_param_names = $data['resp_param_names'];
 
function flattenArray($array) { 
    if (!is_array($array)) {
        return '';   
    } 
    $result = []; 
    foreach ($array as $key => $values) { 
        if (is_array($values)) { 
            $values = implode(',', $values);
        } 
        if (empty($values)) {
            $values = ' ';
        } 
        $result[] = '[' . $values . ']';  
    }  
    return implode(',', $result);  
}

//$cmd_params = array_keys($cmd_values);  
//$resp_multi_param = array_keys($resp_min_value); 
 
$cmd_values = flattenArray($cmd_value);
$cmd_times = flattenArray($cmd_time); 
$cmd_startbytes = flattenArray($cmd_startbyte);
$cmd_mins = flattenArray($cmd_min); 
$cmd_maxs = flattenArray($cmd_max);
$cmd_defaults = flattenArray($cmd_default);  
$cmd_param_name = flattenArray($cmd_param_names); 
$resp_min_values = flattenArray($resp_min_value);
$resp_max_values = flattenArray($resp_max_value);  
//$cmd_param_names = flattenArray($cmd_params); 
$resp_defaults = flattenArray($resp_default);  
$resp_startbytepositions = flattenArray($resp_startbyteposition);  
//$resp_params = flattenArray($resp_multi_param); 
$resp_param_name = flattenArray($resp_param_names);  
  
 
$sql = "INSERT INTO $table SET  
    itemid = '$id', 
    modelno = '$modelno', 
    cmd_param_names = '$cmd_param_name', 
    cmd_values = '$cmd_values', 
    cmd_time = '$cmd_times', 
    cmd_startbyte = '$cmd_startbytes', 
    cmd_min = '$cmd_mins', 
    cmd_max = '$cmd_maxs', 
    cmd_default = '$cmd_defaults', 
    resp_param_names = '$resp_param_name',  
    resp_min_value = '$resp_min_values', 
    resp_max_value = '$resp_max_values', 
    resp_default = '$resp_defaults', 
    resp_startbyteposition = '$resp_startbytepositions', 
    user_id = '$user_id'";
 echo $sql; 
    $result = $this->db->query($sql, $values);
    
    if (!$result) { 
        
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false;   
    } else { 
        $results[] = true;  
    }  
    return $results;  
}


/*
function specificationsapi($data, $user_id) {
    $table = $this->db->prefixTable('vendorproducts');
    $results = [];  
  
   $values = [
        $data['guarantee_card'],
        $data['guarantee_card_file'],
        $data['specific_vid'],
        $data['specific_vid_file'],
        $data['auto_test'],    
        $data['auto_test_params'],     
    ]; 
    $guarantee_card = $data['guarantee_card'];
$guarantee_card_file = $data['guarantee_card_file'];
$specific_vid = $data['specific_vid'];
$specific_vid_file = $data['specific_vid_file'];
$auto_test = $data['auto_test'];
$auto_test_params = $data['auto_test_params'];
$id = $data['id'];
$modelno = $data['modelno'];
 
    $sql = "UPDATE $table SET 
    guarantee_card = '$guarantee_card', 
    guarantee_card_file = '$guarantee_card_file', 
    specific_vid = '$specific_vid', 
    specific_vid_file = '$specific_vid_file', 
    auto_test = '$auto_test',
     auto_test_params = '$auto_test_params'     
WHERE user_id = '$user_id' AND id = '$id'";
 //echo $sql;
    $result = $this->db->query($sql, $values);
   
    if (!$result) {
       
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false;  
    } else {
        $results[] = true; 
    } 
    return $results; 
}*/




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

function save_pages($data, $page_data) {
    $table = $this->db->prefixTable('vendorproducts');
    $results = []; 

 //print_r($data);
 $pages_info = implode(', ', $data);
 //echo $pages_info;
 //print_r($page_data);
 $user_id = $page_data['user_id'];
 $modelno = $page_data['modelno'];
 $modal_id = $page_data['modal_id'];
   //echo $modal_id;
 $sql = "UPDATE $table SET  
                page_names = '$pages_info'
            WHERE id = '$modal_id' AND user_id = '$user_id'";
 echo $sql;
    $result = $this->db->query($sql);


    if (!$result) {
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false; 
    } else {
        $results[] = true; 
    }
 
    return $results; 
}

function save_page_seq($data, $user_id) {
    $table = $this->db->prefixTable('vendorproducts');
     
 $user_id = $user_id;
 $modelno = $data['modelSelect'];
 $modal_id = $data['pageSelect'];
 $page_seq = $data['page_seq'];
   //echo $modal_id;
 $sql = "UPDATE $table SET  
                page_seq = '$page_seq'
            WHERE modelname = '$modelno' AND user_id = '$user_id'";
 echo $sql;
    $result = $this->db->query($sql);


    if (!$result) {
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false; 
    } else {
        $results[] = true; 
    }
 
    return $results; 
}

/****************************saveapi_edit********************************/
 
function efactprod($apis_info_data) { 
    $results = [];  
    
        $user_id = $apis_info_data['user_id'];
        $node_id = $apis_info_data['node_id'];
        $model_number = $apis_info_data['model_number'];
        $TZ_properties = $apis_info_data['TZ_properties'];
        $BR_properties = $apis_info_data['BR_properties'];
        $UMI_properties = $apis_info_data['UMI_properties'];
        $EC_properties = $apis_info_data['EC_properties'];
        $CM_properties = $apis_info_data['CM_properties'];
        $TU_properties = $apis_info_data['TU_properties'];
        $LC_properties = $apis_info_data['LC_properties'];
        $display_properties = $apis_info_data['display_properties'];
             
  if($model_number == "EFACT V1.0" || $model_number == "EFACT V1.1" || $model_number == "EFACT V1.2" || $model_number == "EFCKER V1.0" || $model_number == "EFSWPCP V1.0"|| $model_number == "EFDEFLT V1.0" || $model_number == "EFACTOR V1.0"){
    $sql = "UPDATE `efactorproduct` SET  
        TZ_properties = '$TZ_properties', 
        BR_properties = '$BR_properties', 
        UMI_properties = '$UMI_properties', 
        EC_properties = '$EC_properties', 
        CM_properties = '$CM_properties', 
        TU_properties = '$TU_properties', 
        LC_properties = '$LC_properties', 
        display_properties = '$display_properties' 
    WHERE node_id = '$node_id'";
     $result = $this->db->query($sql);
 }else{
  $sql = "UPDATE `$model_number` SET 
       TZ_properties = '$TZ_properties', 
        BR_properties = '$BR_properties', 
        UMI_properties = '$UMI_properties', 
        EC_properties = '$EC_properties', 
        CM_properties = '$CM_properties', 
        TU_properties = '$TU_properties', 
        LC_properties = '$LC_properties', 
        display_properties = '$display_properties' 
    WHERE node_id = '$node_id'";
     $result = $this->db->query($sql);
    //print_r($result);
 }
    
 
    if (!$result) {
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false;
    } else {
        $results[] = true;
    }

    
    return $results;
}




/*--------------------------------------------------------------------------*/
/*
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
    $r       $EC_properties = $apis_info_data['EC_properties'];
        $CM_properties = $apis_info_data['CM_properties'];
        $TU_properties = $apis_info_data['TU_properties'];
        $LC_properties = $apis_info_data['LC_properties'];
        $display_properties = $apis_info_data['display_properties'];
             
  if($model_number == "EFACT V1.0" || $model_number == "EFACT V1.1" || $model_number == "EFACT V1.2" || $model_number == "EFCKER V1.0" || $model_number == "EFSWPCP V1.0"|| $model_number == "EFDEFLT V1.0" || $model_number == "EFACTOR V1.0"){
    $sql = "UPDATE `efactorproduct` SET  
        TZ_properties = '$TZ_properties', 
        BR_properties = '$BR_properties', 
        UMI_properties = '$UMI_properties', 
        EC_properties = '$EC_properties', 
        CM_properties = '$CM_properties', 
        TU_properties = '$TU_properties', 
        LC_properties = '$LC_properties', 
        display_properties = '$display_properties' 
    WHERE node_id = '$node_id'";
     $result = $this->db->query($sql);
 }else{
  $sql = "UPDATE `$model_number` SET 
       TZ_properties = '$TZ_properties', 
        BR_properties = '$BR_properties', 
        UMI_properties = '$UMI_properties', 
        EC_properties = '$EC_properties', 
        CM_properties = '$CM_properties', 
        TU_properties = '$TU_properties', 
        LC_properties = '$LC_properties', 
        display_properties = '$display_properties' 
    WHERE node_id = '$node_id'";
     $result = $this->db->query($sql);
    //print_r($result);
 }
    
 
    if (!$result) {
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false;
    } else {
        $results[] = true;
    }

    
    return $results;
}




/*--------------------------------------------------------------------------*/
/*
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
    $error_d"|| $model_number == "EFDEFLT V1.0" || $model_number == "EFACTOR V1.0"){
    $sql = "UPDATE `efactorproduct` SET  
        TZ_properties = '$TZ_properties', 
        BR_properties = '$BR_properties', 
        UMI_properties = '$UMI_properties', 
        EC_properties = '$EC_properties', 
        CM_properties = '$CM_properties', 
        TU_properties = '$TU_properties', 
        LC_properties = '$LC_properties', 
        display_properties = '$display_properties' 
    WHERE node_id = '$node_id'";
     $result = $this->db->query($sql);
 }else{
  $sql = "UPDATE `$model_number` SET 
       TZ_properties = '$TZ_properties', 
        BR_properties = '$BR_properties', 
        UMI_properties = '$UMI_properties', 
        EC_properties = '$EC_properties', 
        CM_properties = '$CM_properties', 
        TU_properties = '$TU_properties', 
        LC_properties = '$LC_properties', 
        display_properties = '$display_properties' 
    WHERE node_id = '$node_id'";
     $result = $this->db->query($sql);
    //print_r($result);
 }
    
 
    if (!$result) {
        log_message('error', 'Database error: ' . $this->db->error()['message']);
        $results[] = false;
    } else {
        $results[] = true;
    }

    
    return $results;
}


*/

/*--------------------------------------------------------------------------*/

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
     'brand' => $data['brand'],
        'category' => $data['category'],
        'modelname' => $data['modelname'],
        'modelno' => $data['modelno'],
        'description' => $data['description'],
        'user_id' => $user_id
    ];

    return $table->insert($insertData);
}


function savevendoradminproduct($data, $user_id) {
    
    $table = $this->db->table('product_api');
  
    $SelectModel = $data['SelectModel'];
    $selected_id = $data['selected_id'];
    $user_id = $data['user_id'];
    $ReferenceModel = $data['ReferenceModel'];   
    $reference_id = $data['reference_id']; 
 
$rows = $this->db->table('product_api')
    ->where('model_name', $ReferenceModel)
    ->where('itemid', $reference_id)
    ->get()
    ->getResult();

$newRows = [];

foreach ($rows as $row) {
    $newRow = (array) $row; 
    if (isset($newRow['parameter_name']) && $newRow['parameter_name'] === 'Command Get status') {
            continue;  
        }
    $newRow['model_name'] = $SelectModel; 
    $newRow['itemid'] = $selected_id;     
    $newRow['user_id'] = $user_id;  
    unset($newRow['id']);      
 
    $this->db->table('product_api')->insert($newRow);
    $newRows[] = $newRow;
    
     } 
}

function getstatusfunt22($data, $user_id) {
    
    $builder = $this->db->table('vendorproducts');  
     
    $builder->select('id');
    $builder->where('brand', $data['brand']);
    $builder->where('category', $data['category']);
    $builder->where('modelname', $data['modelname']);
    $builder->where('modelno', $data['modelno']);
    $builder->where('user_id', $user_id);
     
    $query = $builder->get();
 
    $id = $query->getRow('id'); 
    return $id !== null ? $id : null;
}

function getstatusfunt($data, $user_id ,$id){
$productApiData = [
    'model_name' => $data['modelname'],
    'user_id' => $user_id,
    'itemid' => $id,
    'brand_name' => $data['brand'],
    'product_name' => $data['category'],
    'product_description' => $data['description'],
    'number_of_pages' => "3",
    'sequence_no' =>"2",
    'page_names' => "Page3",
    'parameter_name' => "Command Get Status",
    'cmd_dataflow' => "App/Server to Device",
    'cmd_framesize' => "4",
    'cmd_noofrows' =>"4",
    'cmd_frametrigger' => "Button",
    'cmd_multipleui' => "false",
    'cmd_triggerui' => "true",
    'resp_dataflow' => "Device to App/Server",
    'resp_framesize' => "19",
    'resp_noofrows' => "19",
    'resp_frametrigger' => "INCOMING FRAME",
    'resp_multipleui' => "false",
    'resp_triggerui' => "false",
    
 
            'cmd_startbytePosition' => "1,2,3,",
            'cmd_endbytePosition' => "1,2,3,",
            'cmd_fielddescription' => "CommandId,Function Code,Terminator,Trigger",
            'cmd_numberOfbytes' => "1,1,1,",
            'cmd_bitsize' => "8,8,8,",
            'cmd_datatype' => "UnsignedInt,UnsignedInt,UnsignedInt,None",
            'cmd_valuedefinition' => "Fixed Value,Fixed Value,Fixed Value,None",
            'cmd_displayvaluemin' => ",,,",
            'cmd_displayvaluemax' => ",,,",
            'cmd_valueinhexmin' => "A1,E7,0A,",
            'cmd_valueinhexmax' => "A1,E7,0A,",
            'cmd_uitype' => "None,None,None,Button",
            'cmd_uiid' => ",,,2",
            'cmd_uipageno' => "None,None,None,3",
            'cmd_asperui' => "[],[],[],[]",
            'cmd_snoscription']."'";
return $this->db->query($sql);

}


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
     'brand' => $data['brand'],
        'category' => $data['category'],
        'modelname' => $data['modelname'],
        'modelno' => $data['modelno'],
        'description' => $data['description'],
        'user_id' => $user_id
    ];

    return $table->insert($insertData);
}


function savevendoradminproduct($data, $user_id) {
    
    $table = $this->db->table('product_api');
  
    $SelectModel = $data['SelectModel'];
    $selected_id = $data['selected_id'];
    $user_id = $data['user_id'];
    $ReferenceModel = $data['ReferenceModel'];   
    $reference_id = $data['reference_id']; 
 
$rows = $this->db->table('product_api')
    ->where('model_name', $ReferenceModel)
    ->where('itemid', $reference_id)
    ->get()
    ->getResult();

$newRows = [];

foreach ($rows as $row) {
    $newRow = (array) $row; 
    if (isset($newRow['parameter_name']) && $newRow['parameter_name'] === 'Command Get status') {
            continue;  
        }
    $newRow['model_name'] = $SelectModel; 
    $newRow['itemid'] = $selected_id;     
    $newRow['user_id'] = $user_id;  
    unset($newRow['id']);      
 
    $this->db->table('product_api')->insert($newRow);
    $newRows[] = $newRow;
    
     } 
}

function getstatusfunt22($data, $user_id) {
    
    $builder = $this->db->table('vendorproducts');  
     
    $builder->select('id');
    $builder->where('brand', $data['brand']);
    $builder->where('category', $data['category']);
    $builder->where('modelname', $data['modelname']);
    $builder->where('modelno', $data['modelno']);
    $builder->where('user_id', $user_id);
     
    $query = $builder->get();
 
    $id = $query->getRow('id'); 
    return $id !== null ? $id : null;
}

function getstatusfunt($data, $user_id ,$id){
$productApiData = [
    'model_name' => $data['modelname'],
    'user_id' => $user_id,
    'itemid' => $id,
    'brand_name' => $data['brand'],
    'product_name' => $data['category'],
    'product_description' => $data['description'],
    'number_of_pages' => "3",
    'sequence_no' =>"2",
    'page_names' => "Page3",
    'parameter_name' => "Command Get Status",
    'cmd_dataflow' => "App/Server to Device",
    'cmd_framesize' => "4",
    'cmd_noofrows' =>"4",
    'cmd_frametrigger' => "Button",
    'cmd_multipleui' => "false",
    'cmd_triggerui' => "true",
    'resp_dataflow' => "Device to App/Server",
    'resp_framesize' => "19",
    'resp_noofrows' => "19",
    'resp_frametrigger' => "INCOMING FRAME",
    'resp_multipleui' => "false",
    'resp_triggerui' => "false",
    
 
            'cmd_startbytePosition' => "1,2,3,",
            'cmd_endbytePosition' => "1,2,3,",
            'cmd_fielddescription' => "CommandId,Function Code,Terminator,Trigger",
            'cmd_numberOfbytes' => "1,1,1,",
            'cmd_bitsize' => "8,8,8,",
            'cmd_datatype' => "UnsignedInt,UnsignedInt,UnsignedInt,None",
            'cmd_valuedefinition' => "Fixed Value,Fixed Value,Fixed Value,None",
            'cmd_displayvaluemin' => ",,,",
            'cmd_displayvaluemax' => ",,,",
            'cmd_valueinhexmin' => "A1,E7,0A,",
            'cmd_valueinhexmax' => "A1,E7,0A,",
            'cmd_uitype' => "None,None,None,Button",
            'cmd_uiid' => ",,,2",
            'cmd_uipageno' => "None,None,None,3",
            'cmd_asperui' => "[],[],[],[]",
            'cmd_sno_asperui' => "[],[],[],[]",
            'cmd_asperui_values' => "[],[],[],[]",
            'cmd_uidescriptioninOut' => "None,None,None,Read/Write",
            'cmd_defaultvalue' => ",,,Command Get Status",
            'cmd_sliderstepvalue' => ",,,",
            'cmd_developernotes' => ",,,",
     
         
            'resp_startBytePosition' => "1,2",
            'resp_endBytePosition' => "1,2",
            'resp_fieldDescription' => "CommandId,Function Code",
            'resp_numberOfBytes' => "1,1",
            'resp_bitSize' => "8,8",
            'resp_dataType' => "UnsignedInt,UnsignedInt",
            'resp_valueDefinition' => "Fixed Value,Fixed Value",
            'resp_displayValueMin' => ",",
            'resp_displayValueMax' => ",",
            'resp_valueInHexMin' => "DE,E7",
            'resp_valueInHexMax'=> "DE,E7",
            'resp_asperui' => "[],[]",
            'resp_sno_asperui' => "[],[]",
            'resp_asperui_values' => "[],[]",
             
 
];

$productApiTable = $this->db->table('product_api');
$productApiInsertResult = $productApiTable->insert($productApiData);

if ($productApiInsertResult) {
    return "Product added successfully to both vendorproducts and product_api.";
} else { 
    return "Product added to vendorproducts, but failed to add to product_api.";
}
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



/*
    function deletevendorproduct($id)

     {
         $table = $this->db->prefixTable('vendorproducts');

        $sql = "delete from $table where id='".$id."'";

         return $this->db->query($sql);
     }
*/
function deletevendorproduct($id) {
    $tableVendorProducts = $this->db->prefixTable('vendorproducts');
    $tableProductApi = $this->db->prefixTable('product_api');

    $sqlVendor = "DELETE FROM $tableVendorProducts WHERE id = '".$id."'";
    $this->db->query($sqlVendor);

    $sqlProductApi = "DELETE FROM $tableProductApi WHERE itemid = '".$id."'";
    return $this->db->query($sqlProductApi);
}



function deleteapi($modelname, $parameter_name, $product_name)
{ 
    $deleteSql = "DELETE FROM `product_api` 
                  WHERE parameter_name = '$parameter_name' 
                  AND model_name = '$modelname' 
                  AND product_name = '$product_name'";
 
    $alterSql = "ALTER TABLE `$modelname` 
                 DROP COLUMN `$parameter_name`";
 
    if ($this->db->query($deleteSql) && $this->db->query($alterSql)) {
        return true;   
    } else {
        return false;  
    }
}

     //save_cat
/*function save_cat($name)
     {

       $table = $this->db->prefixTable('productcats');

        $sql = "insert into $table set name='".$name."'";

         return $this->db->query($sql);

     }*/
 

}
