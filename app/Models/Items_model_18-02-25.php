<?php

namespace App\Models;

class Items_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'efactorproduct';
        parent::__construct($this->table);
    }


   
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
        $login_user_id = get_array_value($options, "login_user_id");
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



 function save_brand($name)
     {

       $table = $this->db->prefixTable('brands');

        $sql = "insert into $table set name='".$name."'";

         return $this->db->query($sql);

     }



       function get_modeldetails($pname) {

         $order_table = $this->db->prefixTable('vendorproducts');

        $sql = "SELECT $order_table.* FROM $order_table
        WHERE $order_table.name='$pname'";

         return $this->db->query($sql);

     }



function default_form_values($itemid) {
    $sql = "SELECT * FROM vendorproducts where id='$itemid'";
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




       function get_details_mapped() {

         $order_table = $this->db->prefixTable('mapped_devices');

        $sql = "SELECT $order_table.* FROM $order_table";

         return $this->db->query($sql);

     }

     //get_prods
     function get_prods() {

         $order_table = $this->db->prefixTable('vendorproducts');

        $sql = "SELECT $order_table.* FROM $order_table";

         return $this->db->query($sql);

     }

     //get_details_vnsettings
     function get_details_vnsettings($vendor) {

        $order_table = $this->db->prefixTable('vnsettings');

        $sql = "SELECT $order_table.* FROM $order_table where vendor=$vendor";

         return $this->db->query($sql);

      }

     //get_vendorproducts
      function get_vendorproducts() {

        $order_table = $this->db->prefixTable('vendorproducts');

        $sql = "SELECT $order_table.* FROM $order_table";

         return $this->db->query($sql);

      }


/*********************************save_api*******************************************/


     function saveapi($data) {

       


$table = $this->db->prefixTable('product_api');

        $sql = "insert into $table set filename='".$data['filename']."',
                                    brand_name='".$data['brandname']."',
                                product_name='".$data['productname']."',
                                     model_name='".$data['modelname']."',
                   product_description='".$data['productdescription']."',
                            number_of_pages='".$data['numberofpages']."',
                                     page_names='".$data['pagenames']."',
                                              date='".$data['date']."',
                                      itemid='".$data['itemid']."',
                                    apidate='".$data['apidate']."',
                                   parameter_name='".$data['cmd_parametername']."',
                                    cmd_dataflow='".$data['cmd_data_flow_direction']."',
                                cmd_framesize='".$data['cmd_framesizeinbytes']."',
                                     cmd_frametrigger='".$data['cmd_frametrigger']."',
                                     resp_dataflow='".$data['resp_data_flow_direction']."',
                                resp_framesize='".$data['resp_framesizeinbytes']."',
                                     resp_frametrigger='".$data['resp_frametrigger']."',
                                     error_dataflow='".$data['error_data_flow_direction']."',
                                error_framesize='".$data['error_framesizeinbytes']."',
                                     error_frametrigger='".$data['error_frametrigger']."',






                                     cmd_startbytePosition='".$data['cmd_startBytePosition']."',
                                     cmd_endbytePosition='".$data['cmd_endBytePosition']."',
                                     cmd_fielddescription='".$data['cmd_fieldDescription']."',
                                     cmd_numberOfbytes='".$data['cmd_numberOfBytes']."',
                                     cmd_bitsize='".$data['cmd_bitSize']."',
                                     cmd_datatype='".$data['cmd_dataType']."',
                                     cmd_valuedefinition='".$data['cmd_valueDefinition']."',
                                     cmd_displayvaluemin='".$data['cmd_displayValueMin']."',
                                     cmd_displayvaluemax='".$data['cmd_displayValueMax']."',
                                     cmd_valueinhexmin='".$data['cmd_valueInHexMin']."',
                                     cmd_valueinhexmax='".$data['cmd_valueInHexMax']."',
                                     cmd_uitype='".$data['cmd_uiType']."',
                                     cmd_uiid='".$data['cmd_uiId']."',
                                     cmd_uipageno='".$data['cmd_uiPageNo']."',
                                     cmd_uidescriptioninout='".$data['cmd_uiDescriptionInOut']."',
                                     cmd_sliderstepvalue='".$data['cmd_sliderStepValue']."',
                                     cmd_developernotes='".$data['cmd_developerNotes']."',




                                    error_startBytePosition='".$data['error_startBytePosition']."',
                                     error_endBytePosition='".$data['error_endBytePosition']."',
                                     error_fieldDescription='".$data['error_fieldDescription']."',
                                     error_numberOfBytes='".$data['error_numberOfBytes']."',
                                     error_bitSize='".$data['error_bitSize']."',
                                     error_dataType='".$data['error_dataType']."',
                                     error_valueDefinition='".$data['error_valueDefinition']."',
                                     error_displayValueMin='".$data['error_displayValueMin']."',
                                     error_displayValueMax='".$data['error_displayValueMax']."',
                                     error_valueInHexMin='".$data['error_valueInHexMin']."',
                                     error_valueInHexMax='".$data['error_valueInHexMax']."',
                                     error_uiType='".$data['error_uiType']."',
                                     error_uiId='".$data['error_uiId']."',
                                     error_uiPageNo='".$data['error_uiPageNo']."',
                                     error_uiDescriptionInOut='".$data['error_uiDescriptionInOut']."',
                                     error_sliderStepValue='".$data['error_sliderStepValue']."',
                                     error_developerNotes='".$data['error_developerNotes']."',



                                      resp_startBytePosition='".$data['resp_startBytePosition']."',
                                     resp_endBytePosition='".$data['resp_endBytePosition']."',
                                     resp_fieldDescription='".$data['resp_fieldDescription']."',
                                     resp_numberOfBytes='".$data['resp_numberOfBytes']."',
                                     resp_bitSize='".$data['resp_bitSize']."',
                                     resp_dataType='".$data['resp_dataType']."',
                                     resp_valueDefinition='".$data['resp_valueDefinition']."',
                                     resp_displayValueMin='".$data['resp_displayValueMin']."',
                                     resp_displayValueMax='".$data['resp_displayValueMax']."',
                                     resp_valueInHexMin='".$data['resp_valueInHexMin']."',
                                     resp_valueInHexMax='".$data['resp_valueInHexMax']."',
                                     resp_uiType='".$data['resp_uiType']."',
                                     resp_uiId='".$data['resp_uiId']."',
                                     resp_uiPageNo='".$data['resp_uiPageNo']."',
                                     resp_uiDescriptionInOut='".$data['resp_uiDescriptionInOut']."',
                                     resp_sliderStepValue='".$data['resp_sliderStepValue']."',
                                     resp_developerNotes='".$data['resp_developerNotes']."'";

                                

                
               
               
    /*          


cmd_startbytePosition='0x100',
cmd_endbytePosition='0x1FF',
cmd_fielddescription='Response Field Description',
cmd_numberOfbytes='8',
cmd_bitsize='64',
cmd_datatype='int64_t',
cmd_valuedefinition='Definition of Response Value',
cmd_displayvaluemin='-100',
cmd_displayvaluemax='100',
cmd_valueinhexmin='0x00',
cmd_valueinhexmax='0xFF',
cmd_uitype='numeric',
cmd_uiid='resp_field_id',
cmd_uipageno='2',
cmd_uidescriptioninout='Output',
cmd_sliderstepvalue='2',
cmd_developernotes='Response Developer Notes',
                                   

resp_startBytePosition='0x100',
resp_endBytePosition='0x1FF',
resp_fieldDescription='Response Field Description',
resp_numberOfBytes='8',
resp_bitSize='64',
resp_dataType='int64_t',
resp_valueDefinition='Definition of Response Value',
resp_displayValueMin='-100',
resp_displayValueMax='100',
resp_valueInHexMin='0x00',
resp_valueInHexMax='0xFF',
resp_uiType='numeric',
resp_uiId='resp_field_id',
resp_uiPageNo='2',
resp_uiDescriptionInOut='Output',
resp_sliderStepValue='2',
resp_developerNotes='Response Developer Notes',

error_startBytePosition='0x200',
error_endBytePosition='0x2FF',
error_fieldDescription='Error Field Description',
error_numberOfBytes='2',
error_bitSize='16',
error_dataType='uint16_t',
error_valueDefinition='Definition of Error Value',
error_displayValueMin='0',
error_displayValueMax='10',
error_valueInHexMin='0x00',
error_valueInHexMax='0xFF',
error_uiType='dropdown',
error_uiId='error_field_id',
error_uiPageNo='3',
error_uiDescriptionInOut='Input/Output',
error_sliderStepValue='1',
error_developerNotes='Error Developer Notes'";



*/




         return $this->db->query($sql);

     }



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

           function savevendorproduct($data) {

         $table = $this->db->prefixTable('vendorproducts');

        $sql = "insert into $table set category='".$data['category']."',modelname='".$data['modelname']."',modelno='".$data['modelno']."',description='".$data['description']."'";

         return $this->db->query($sql);

     }


          function deletemapped($id)
     {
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


     //save_cat
function save_cat($name)
     {

       $table = $this->db->prefixTable('productcats');

        $sql = "insert into $table set name='".$name."'";

         return $this->db->query($sql);

     }

}
