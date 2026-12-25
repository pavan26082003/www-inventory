<?php

namespace App\Models;

class Forms_model extends Crud_model {

    //protected $table = 'productinfo';

//protected $allowedFields = ['product_name', 'brand_name', 'brand_logo', 'date', 'product_description'];

    function __construct() {
        $this->table = 'productinfo';
        parent::__construct($this->table);
    }



public function saveProductInfo($data)
    {

    
        return $this->insert($data);
    }

    public function getProductInfo()
    {
        return $this->findAll(); // Retrieve all records from the table
    }


   function save_brand($name)
     {

       $table = $this->db->prefixTable('brands');

        $sql = "insert into $table set name='".$name."'";

         return $this->db->query($sql);

     }



     function save_cat($name)
     {

       $table = $this->db->prefixTable('productcats');

        $sql = "insert into $table set name='".$name."'";

         return $this->db->query($sql);

     }


     function savevendorproduct($data) {

         $table = $this->db->prefixTable('vendorproducts');

        $sql = "insert into $table set category='".$data['category']."',modelname='".$data['modelname']."',modelno='".$data['modelno']."',description='".$data['description']."'";

         return $this->db->query($sql);

     }



/************************************************/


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


       function get_modeldetails($pname) {

         $order_table = $this->db->prefixTable('vendorproducts');

        $sql = "SELECT $order_table.* FROM $order_table
        WHERE $order_table.name='$pname'";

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

         $order_table = $this->db->prefixTable('deviceapis');

        $sql = "SELECT $order_table.* FROM $order_table
        WHERE $order_table.itemid=$itemid";

         return $this->db->query($sql);

     }

     

     function get_cats() {

         $order_table = $this->db->prefixTable('productcats');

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

     function saveapi($data) {

         $table = $this->db->prefixTable('deviceapis');

        $sql = "insert into $table set filename='".$data['filename']."',voicetag='".$data['voicetag']."',voicetagalong='".$data['voicetagalong']."',apiname='".$data['apiname']."',cmd_command='".$data['cmd_command']."',cmd_data='".$data['cmd_data']."',linear_min='".$data['linear_min']."',linear_max='".$data['linear_max']."',binary_min='".$data['binary_min']."',info_returncommand='".$data['info_returncommand']."',info_returndata='".$data['info_returndata']."',info_errorcommand='".$data['info_errorcommand']."',info_errordata='".$data['info_errordata']."',infocmd_command='".$data['infocmd_command']."',infocmd_data='".$data['infocmd_data']."',apidate='".$data['apidate']."',itemid='".$data['itemid']."'";

         return $this->db->query($sql);

     }

       function savemapped($data) {

         $table = $this->db->prefixTable('mapped_devices');

        $sql = "insert into $table set serialno='".$data['serialno']."',uid='".$data['uid']."',modelno='".$data['modelno']."'";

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


    



/************************************************/

}


