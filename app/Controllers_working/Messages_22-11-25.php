<?php

namespace App\Controllers;

class Messages extends Security_Controller {

    function __construct() {
        parent::__construct();
        $this->init_permission_checker("message_permission");
    }

    private function is_my_message($message_info) {
        if ($message_info->from_user_id == $this->login_user->id || $message_info->to_user_id == $this->login_user->id) {
            return true;
        }
    }

    private function check_message_user_permission() {
        if (!$this->check_access_on_messages_for_this_user()) {
            app_redirect("forbidden");
        }
    }

    private function check_validate_sending_message($to_user_id) {
        if (!$this->validate_sending_message($to_user_id)) {
            echo json_encode(array("success" => false, 'message' => app_lang("message_sending_error_message")));
            exit;
        }
    }

    function index() {
        $this->check_message_user_permission();
        app_redirect("messages/inbox");
    }

    /* show new message modal */

function modal_form($user_id = 0) {
    $this->check_message_user_permission();
    
    if ($user_id) {
        $view_data['message_user_info'] = $this->Users_model->get_one($user_id);
    } else {
        $users = $this->Messages_model->get_users_for_messaging($this->get_user_options_for_query())->getResult();

        foreach ($users as $user) {
            $user_name = $user->email;

            if ($user_name === "admin@efactor.io") {
                
                if (!$this->login_user->is_admin) {
                     $view_data['users_dropdown'][$user->id] = $user_name;
                }
            } else {
                // Handle other users
                if ($user->user_type === "client" && $user->company_name) {
                    if ($this->login_user->user_type == "User") {
                        $user_name .= " - " . app_lang("client") . ": " . $user->company_name;
                    } else {
                        $user_name = app_lang("contact") . ": " . $user_name;
                    }
                }

                if ($this->login_user->is_admin) {
                    $view_data['users_dropdown'][$user->id] = $user_name;
                }
            }
        }
    }

    return $this->template->view('messages/modal_form', $view_data);
}
    function inbox($auto_select_index = "") {
        $this->check_message_user_permission();
        $this->check_module_availability("module_message");

        $view_data['mode'] = "inbox";
        $view_data['auto_select_index'] = $auto_select_index;
        return $this->template->rander("messages/index", $view_data);
    }

    /* show sent items */

    function sent_items($auto_select_index = "") {
        $this->check_message_user_permission();
        $this->check_module_availability("module_message");

        $view_data['mode'] = "sent_items";
        $view_data['auto_select_index'] = $auto_select_index;
        return $this->template->rander("messages/index", $view_data);
    }

    private function get_allowed_user_ids() {
        $users = $this->Messages_model->get_users_for_messaging($this->get_user_options_for_query())->getResult();
        $users = json_decode(json_encode($users), true); //convert to array
        return implode(',', array_column($users, "id"));
    }

    /* list of messages, prepared for datatable  */

 function list_data($mode = "inbox") {
    $this->check_message_user_permission();
    if ($mode !== "inbox") {
        $mode = "sent_items";
    }

    $options = array("user_id" => $this->login_user->id, "mode" => $mode, "user_ids" => $this->get_allowed_user_ids());
    $list_data = $this->Messages_model->get_list($options)->getResult();

    $result = array();

    foreach ($list_data as $data) {
       
        $data->file_names = unserialize($data->files); // Assuming files is serialized data of filenames
        $result[] = $this->_make_row($data, $mode);
    }

    echo json_encode(array("data" => $result));
}
    /* return a message details */

     function view($message_id = 0, $mode = "",$files="", $reply = 0) {
        $this->check_message_user_permission();

        $message_mode = $mode;
        if ($reply == 1 && $mode == "inbox") {
            $message_mode = "sent_items";
        } else if ($reply == 1 && $mode == "sent_items") {
            $message_mode = "inbox";
        }

        $options = array("id" => $message_id, "user_id" => $this->login_user->id, "mode" => $message_mode);
        $view_data["message_info"] = $this->Messages_model->get_details($options)->row;

        if (!$this->is_my_message($view_data["message_info"])) {
            app_redirect("forbidden");
        }

        //change message status to read
        $this->Messages_model->set_message_status_as_read($view_data["message_info"]->id, $this->login_user->id);

        $replies_options = array("message_id" => $message_id, "user_id" => $this->login_user->id, "limit" => 4);
        $messages = $this->Messages_model->get_details($replies_options);

        $view_data["replies"] = $messages->result;
        $view_data["found_rows"] = $messages->found_rows;
        
          $image_filename = $files;
       // $image_url = '/factor_17-05/files/brandLogo/' . $image_filename;
        $image_url = 'https://efactor.tech/files/timeline_files/' . $image_filename;

//$image_url = 'https://efactor.tech/files/brand_logo/' . $image_filename;

        $view_data['image'] = $image_url;
         
        
       
        $view_data["mode"] = $mode;
        $view_data["is_reply"] = $reply;
        echo json_encode(array("success" => true, "data" => $this->template->view("messages/view", $view_data), "message_id" => $message_id));
    }
    /* prepare a row of message list table */

    private function _make_row($data, $mode = "", $return_only_message = false, $online_status = false) {
        $image_url = get_avatar($data->user_image);
        $created_at = format_to_relative_time($data->created_at);
        $message_id = $data->main_message_id;
        $files = $data->file_names;
        $label = "";
        $reply = "";
        $status = "";
        $attachment_icon = "";
        $subject = $data->subject;
        if ($mode == "inbox") {
            $status = $data->status;
        }

        if ($data->reply_subject) {
            $label = " <label class='badge bg-success d-inline-block'>" . app_lang('reply') . "</label>";
            $reply = "1";
            $subject = $data->reply_subject;
        }

      /* // Check if file names exist
    if (!empty($data->file_names) && is_array($data->file_names)) {
        $total_files = count($data->file_names);
        if ($total_files > 0) {
            $attachment_icon = "<i data-feather='paperclip' class='icon-14 mr15'></i>";
        }
    }
*/


        //prepare online status
        $online = "";
        if ($online_status && is_online_user($data->last_online)) {
            $online = "<i class='online'></i>";
        }

        $message = "<div class='message-row $status' data-id='$message_id' data-index='$data->main_message_id' data-reply='$reply'><div class='d-flex'><div class='flex-shrink-0'>
                        <span class='avatar avatar-xs'>
                            <img src='$image_url' />
                                $online
                        </span>
                    </div>
                    <div class='w-100 ps-3'>
                        <div class='mb5'>
                            <strong> $data->user_name</strong>
                                  <span class='text-off float-end time'>$attachment_icon $created_at</span>
                        </div>
                        $label $subject
                    </div></div></div>
                  
                ";
        if ($return_only_message) {
            return $message;
        } else {
            return array(
                $message,
                $data->created_at,
                $status
            );
        }
    }

    /* send new message */

    function send_message() {
      //  $this->check_message_user_permission();

        $this->validate_submitted_data(array(
            "message" => "required",
            "to_user_id" => "required|numeric"
        ));

        $to_user_id = $this->request->getPost('to_user_id');

        //team member can send message to any team member
        //client can send messages to only allowed members

        $this->check_validate_sending_message($to_user_id);

 if ($_SERVER['REQUEST_METHOD'] == 'POST') {
     
    $uploadedFileName = "";

    if (isset($_FILES["upload"]) && !empty($_FILES["upload"]["name"])) {
        // Generate 6 random letters
        $randomPrefix = substr(str_shuffle("abcdefghijklmnopqrstuvwxyz"), 0, 6);

       // $targetDirectory = "/opt/lampp/htdocs/factor_17-05/files/brandLogo/";
        $targetDirectory = "/var/www/html/files/timeline_files/";
        $originalFileName = basename($_FILES["upload"]["name"]);
        $fileExtension = pathinfo($originalFileName, PATHINFO_EXTENSION);

        // Construct new file name with random prefix
        $uploadedFileName = $randomPrefix . "_" . $originalFileName;
        $targetFile = $targetDirectory . $uploadedFileName;

        // Move uploaded file to target directory
        $tempFile = $_FILES["upload"]["tmp_name"];
        if (move_uploaded_file($tempFile, $targetFile)) {
            // File moved successfully, continue with other data processing
        } else {
            echo "Sorry, there was an error moving the uploaded file.";
            exit;
        }
    }


    // Example continuation with $message_data array
    $message_data = array(
        "from_user_id" => $this->login_user->id,
         "to_user_id" => $to_user_id,
        "subject" => $this->request->getPost('subject'),
        "files" => $uploadedFileName, // Store the generated file name
        "message" => $this->request->getPost('message'),
        "created_at" => get_current_utc_time(),
        "deleted_by_users" => "",
    );

    // Further processing of $message_data as needed
}
    
 
        $message_data = clean_data($message_data);

       

        $save_id = $this->Messages_model->saveapi($message_data);

        if ($save_id) {
            log_notification("new_message_sent", array("actual_message_id" => $save_id));
            echo json_encode(array("success" => true, 'message' => app_lang('message_sent'), "id" => $save_id));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }




public function test_reply()
{
    error_log("=== TEST REPLY ENDPOINT ===");
    
    // Simple test response
    echo json_encode([
        "success" => true,
        "message" => "Test reply working",
        "data" => "<div>Test reply content</div>"
    ]);
}





  
    /* reply to an existing message */
/*
public function reply() {
    error_log("=== REPLY METHOD STARTED ===");
    
    // Handle message reply submission only
    if ($this->request->getPost('message_id')) {
        error_log("Processing message reply submission");
        
        $message_id = $this->request->getPost('message_id');
        $reply_message = $this->request->getPost('reply_message');
        
        error_log("Message ID: " . $message_id);
        error_log("Reply message: " . $reply_message);

        // Get message info to determine recipient
        $message_info = $this->Messages_model->get_one($message_id);
        
        if (!$message_info || !$message_info->id) {
            error_log("ERROR: Message not found");
            echo json_encode([
                "success" => false,
                "message" => "Message not found"
            ]);
            return;
        }

        // Determine recipient
        $to_user_id = 0;
        if ($message_info->from_user_id === $this->login_user->id) {
            $to_user_id = $message_info->to_user_id;
        } else {
            $to_user_id = $message_info->from_user_id;
        }

        error_log("To User ID: " . $to_user_id);

        // Process files from hidden inputs
        $files_data = array();
        $file_names = $this->request->getPost('file_names');
        
        error_log("File names received: " . print_r($file_names, true));
        
        if ($file_names && is_array($file_names)) {
            $file_sizes = $this->request->getPost('file_sizes') ?: array();
            $file_types = $this->request->getPost('file_types') ?: array();
            
            foreach ($file_names as $index => $file_name) {
                if (!empty($file_name)) {
                    $files_data[] = array(
                        "file_name" => $file_name,
                        "file_size" => isset($file_sizes[$index]) ? $file_sizes[$index] : 0,
                        "file_type" => isset($file_types[$index]) ? $file_types[$index] : ""
                    );
                }
            }
        }

        error_log("Files data: " . print_r($files_data, true));

        // Prepare reply data using the same structure as original function
        $message_data = array(
            "from_user_id" => $this->login_user->id,
            "to_user_id" => $to_user_id,
            "message_id" => $message_id,
            "subject" => "",
            "message" => $reply_message,
            "created_at" => get_current_utc_time(),
            "deleted_by_users" => "",
        );

        $message_data = clean_data($message_data);
        
        // Add files if any
        if (!empty($files_data)) {
            $message_data["files"] = serialize($files_data);
        }

        error_log("Final message data: " . print_r($message_data, true));

        // Use the existing ci_save method instead of save_reply
        if (!method_exists($this->Messages_model, 'ci_save')) {
            error_log("ERROR: ci_save method does not exist in Messages_model");
            echo json_encode([
                "success" => false,
                "message" => "Database error: ci_save method not found"
            ]);
            return;
        }

        // Save the reply
        error_log("Attempting to save reply...");
        $save_id = $this->Messages_model->ci_save($message_data);
        error_log("Save result: " . ($save_id ? $save_id : "FALSE"));

        if ($save_id) {
            error_log("Reply saved successfully with ID: " . $save_id);
            
            // Clear the delete status, if the mail deleted (from original function)
            if (method_exists($this->Messages_model, 'clear_deleted_status')) {
                $this->Messages_model->clear_deleted_status($message_id);
            }

            // Get the reply info for display
            $options = array("id" => $save_id, "user_id" => $this->login_user->id);
            
            if (method_exists($this->Messages_model, 'get_details')) {
                $reply_info_result = $this->Messages_model->get_details($options);
                $reply_info = $reply_info_result ? $reply_info_result->row : null;
                
                if ($reply_info) {
                    $view_data['reply_info'] = $reply_info;
                    $reply_row = $this->load->view("messages/reply_row", $view_data, true);
                    
                    error_log("Reply row HTML generated successfully");
                    
                    echo json_encode([
                        "success" => true,
                        "message" => "Reply sent successfully",
                        "data" => $reply_row
                    ]);
                } else {
                    error_log("ERROR: Could not retrieve reply info");
                    echo json_encode([
                        "success" => true,
                        "message" => "Reply sent successfully"
                    ]);
                }
            } else {
                error_log("get_details method not available, but reply was saved");
                echo json_encode([
                    "success" => true,
                    "message" => "Reply sent successfully"
                ]);
            }
        } else {
            error_log("ERROR: Failed to save reply");
            echo json_encode([
                "success" => false,
                "message" => "Error: Could not save reply to database"
            ]);
        }
    } else {
        error_log("ERROR: No message_id in POST data");
        echo json_encode([
            "success" => false,
            "message" => "Invalid request: No message ID provided"
        ]);
    }
}*/





    public function upload_file() {
    error_log("=== UPLOAD FILE METHOD STARTED ===");
    
    if (isset($_FILES["file"]) && !empty($_FILES["file"]["name"])) {
        error_log("Processing file upload");
        
        $randomPrefix = substr(str_shuffle("abcdefghijklmnopqrstuvwxyz"), 0, 6);
        $targetDirectory = "/var/www/html/files/timeline_files/";
        $originalFileName = basename($_FILES["file"]["name"]);
        $uploadedFileName = $randomPrefix . "_" . $originalFileName;
        $targetFile = $targetDirectory . $uploadedFileName;

        // Create directory if it doesn't exist
        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0755, true);
        }

        if (move_uploaded_file($_FILES["file"]["tmp_name"], $targetFile)) {
            error_log("File uploaded successfully: " . $uploadedFileName);
            echo json_encode([
                "success" => true,
                "file_name" => $uploadedFileName,
                "file_size" => $_FILES["file"]["size"],
                "file_type" => $_FILES["file"]["type"],
                "message" => "File uploaded successfully"
            ]);
        } else {
            error_log("File upload failed");
            echo json_encode([
                "success" => false,
                "error" => "File upload failed"
            ]);
        }
    } else {
        echo json_encode([
            "success" => false,
            "error" => "No file provided"
        ]);
    }
}

public function reply() {
    error_log("=== REPLY METHOD STARTED ===");
    
    // Handle message reply submission only
    if ($this->request->getPost('message_id')) {
        error_log("Processing message reply submission");
        
        $message_id = $this->request->getPost('message_id');
        $reply_message = $this->request->getPost('reply_message');
        
        error_log("Message ID: " . $message_id);
        error_log("Reply message: " . $reply_message);

        // Get message info to determine recipient
        $message_info = $this->Messages_model->get_one($message_id);
        
        if (!$message_info || !$message_info->id) {
            error_log("ERROR: Message not found");
            echo json_encode([
                "success" => false,
                "message" => "Message not found"
            ]);
            return;
        }

        // Determine recipient
        $to_user_id = 0;
        if ($message_info->from_user_id === $this->login_user->id) {
            $to_user_id = $message_info->to_user_id;
        } else {
            $to_user_id = $message_info->from_user_id;
        }

        error_log("To User ID: " . $to_user_id);

        // Process files from hidden inputs
        $files_data = array();
        $file_names = $this->request->getPost('file_names');
        
        error_log("File names received: " . print_r($file_names, true));
        
        if ($file_names && is_array($file_names)) {
            $file_sizes = $this->request->getPost('file_sizes') ?: array();
            $file_types = $this->request->getPost('file_types') ?: array();
            
            foreach ($file_names as $index => $file_name) {
                if (!empty($file_name)) {
                    $files_data[] = array(
                        "file_name" => $file_name,
                        "file_size" => isset($file_sizes[$index]) ? $file_sizes[$index] : 0,
                        "file_type" => isset($file_types[$index]) ? $file_types[$index] : ""
                    );
                }
            }
        }

        error_log("Files data: " . print_r($files_data, true));

        // Prepare reply data
        $message_data = array(
            "from_user_id" => $this->login_user->id,
            "to_user_id" => $to_user_id,
            "message_id" => $message_id,
            "subject" => "",
            "message" => $reply_message,
            "created_at" => get_current_utc_time(),
            "deleted_by_users" => "",
        );

        $message_data = clean_data($message_data);
        
        // Add files if any
        if (!empty($files_data)) {
            $message_data["files"] = serialize($files_data);
        }

        error_log("Final message data: " . print_r($message_data, true));

        // Save the reply using ci_save method
        if (!method_exists($this->Messages_model, 'ci_save')) {
            error_log("ERROR: ci_save method does not exist in Messages_model");
            echo json_encode([
                "success" => false,
                "message" => "Database error: ci_save method not found"
            ]);
            return;
        }

        // Save the reply
        error_log("Attempting to save reply...");
        $save_id = $this->Messages_model->ci_save($message_data);
        error_log("Save result: " . ($save_id ? $save_id : "FALSE"));

        if ($save_id) {
            error_log("Reply saved successfully with ID: " . $save_id);
            
            // Get the reply info for display
            $options = array("id" => $save_id, "user_id" => $this->login_user->id);
            
            if (method_exists($this->Messages_model, 'get_details')) {
                $reply_info_result = $this->Messages_model->get_details($options);
                $reply_info = $reply_info_result ? $reply_info_result->row : null;
                
                if ($reply_info) {
                    $view_data['reply_info'] = $reply_info;
                    $reply_row = $this->load->view("messages/reply_row", $view_data, true);
                    
                    error_log("Reply row HTML generated successfully");
                    
                    echo json_encode([
                        "success" => true,
                        "message" => "The message has been sent.",
                        "data" => $reply_row
                    ]);
                } else {
                    error_log("ERROR: Could not retrieve reply info");
                    echo json_encode([
                        "success" => true,
                        "message" => "The message has been sent."
                    ]);
                }
            } else {
                error_log("get_details method not available, but reply was saved");
                echo json_encode([
                    "success" => true,
                    "message" => "The message has been sent."
                ]);
            }
        } else {
            error_log("ERROR: Failed to save reply");
            echo json_encode([
                "success" => false,
                "message" => "Error: Could not save reply to database"
            ]);
        }
    } else {
        error_log("ERROR: No message_id in POST data");
        echo json_encode([
            "success" => false,
            "message" => "Invalid request: No message ID provided"
        ]);
    }
}

private function handle_ckeditor_upload()
{
    $targetDirectory = "/var/www/html/files/timeline_files/";
    
    if (!is_dir($targetDirectory)) {
        mkdir($targetDirectory, 0755, true);
    }

    $randomPrefix = substr(str_shuffle("abcdefghijklmnopqrstuvwxyz"), 0, 6);
    $originalFileName = basename($_FILES["upload"]["name"]);
    $uploadedFileName = $randomPrefix . "_" . $originalFileName;
    $targetFile = $targetDirectory . $uploadedFileName;

    if (move_uploaded_file($_FILES["upload"]["tmp_name"], $targetFile)) {
        $funcNum = $_GET['CKEditorFuncNum'];
        $url = get_uri("files/timeline_files/" . $uploadedFileName);
        $msg = "File uploaded successfully";
        echo "<script>window.parent.CKEDITOR.tools.callFunction('$funcNum', '$url', '$msg')</script>";
    } else {
        $msg = "Upload failed";
        echo "<script>window.parent.CKEDITOR.tools.callFunction('$funcNum', '', '$msg')</script>";
    }
}




public function test_upload()
{
    error_log("=== TEST UPLOAD ENDPOINT CALLED ===");
    error_log("FILES: " . print_r($_FILES, true));
    error_log("POST: " . print_r($_POST, true));

    if (!empty($_FILES["file"])) {
        $targetDirectory = "/var/www/html/files/timeline_files/";
        
        // Create directory if it doesn't exist
        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0755, true);
            error_log("Created directory: " . $targetDirectory);
        }

        // Check if directory is writable
        if (!is_writable($targetDirectory)) {
            error_log("Directory is not writable: " . $targetDirectory);
            echo json_encode([
                "success" => false,
                "error" => "Upload directory not writable"
            ]);
            return;
        }

        $randomPrefix = substr(str_shuffle("abcdefghijklmnopqrstuvwxyz"), 0, 6);
        $originalFileName = basename($_FILES["file"]["name"]);
        $uploadedFileName = $randomPrefix . "_" . $originalFileName;
        $targetFile = $targetDirectory . $uploadedFileName;

        error_log("Attempting to upload file:");
        error_log(" - Original: " . $originalFileName);
        error_log(" - Target: " . $targetFile);
        error_log(" - Temp file: " . $_FILES["file"]["tmp_name"]);
        error_log(" - File size: " . $_FILES["file"]["size"]);
        error_log(" - File error: " . $_FILES["file"]["error"]);

        if ($_FILES["file"]["error"] !== UPLOAD_ERR_OK) {
            error_log("Upload error code: " . $_FILES["file"]["error"]);
            echo json_encode([
                "success" => false,
                "error" => "Upload error: " . $_FILES["file"]["error"]
            ]);
            return;
        }

        if (move_uploaded_file($_FILES["file"]["tmp_name"], $targetFile)) {
            error_log("✅ File uploaded successfully: " . $uploadedFileName);
            echo json_encode([
                "success" => true,
                "file_name" => $uploadedFileName,
                "file_size" => $_FILES["file"]["size"],
                "file_type" => $_FILES["file"]["type"],
                "message" => "Test upload successful"
            ]);
        } else {
            error_log("❌ Failed to move uploaded file");
            $lastError = error_get_last();
            error_log("Last error: " . print_r($lastError, true));
            echo json_encode([
                "success" => false,
                "error" => "Failed to move file: " . ($lastError['message'] ?? 'Unknown error')
            ]);
        }
    } else {
        error_log("No file received");
        echo json_encode([
            "success" => false,
            "error" => "No file received"
        ]);
    }
}













    //load messages right panel when clicking load more button
    function view_messages() {

        $this->check_message_user_permission();
        $this->validate_submitted_data(array(
            "message_id" => "required|numeric",
            "last_message_id" => "numeric",
            "top_message_id" => "numeric"
        ));

        $message_id = $this->request->getPost("message_id");

        echo $this->_load_more_messages($message_id, $this->request->getPost("last_message_id"), $this->request->getPost("top_message_id"));
    }

    //prepare the chat box messages 
    private function _load_more_messages($message_id, $last_message_id, $top_message_id) {

        $replies_options = array("message_id" => $message_id, "last_message_id" => $last_message_id, "top_message_id" => $top_message_id, "user_id" => $this->login_user->id, "limit" => 10);

        $view_data["replies"] = $this->Messages_model->get_details($replies_options)->result;
        $view_data["message_id"] = $message_id;

        $this->Messages_model->set_message_status_as_read($message_id, $this->login_user->id);

        return $this->template->view("messages/reply_rows", $view_data);
    }

    /* prepare notifications */

    function get_notifications() {
        $this->validate_submitted_data(array(
            "active_message_id" => "numeric"
        ));


        $notifiations = $this->Messages_model->get_notifications($this->login_user->id, $this->login_user->message_checked_at, $this->request->getPost("active_message_id"));
        $view_data['notifications'] = $notifiations->getResult();
        echo json_encode(array("success" => true, "active_message_id" => $this->request->getPost("active_message_id"), 'total_notifications' => $notifiations->resultID->num_rows, 'notification_list' => $this->template->view("messages/notifications", $view_data)));
    }

    function update_notification_checking_status() {
        $now = get_current_utc_time();
        $user_data = array("message_checked_at" => $now);
        $this->Users_model->ci_save($user_data, $this->login_user->id);
    }

    /* upload a file */

  /*  function upload_file() {
        upload_file_to_temp();
    }


public function upload_file()
{
    if (!empty($_FILES["file"])) {
        $targetDirectory = "/var/www/html/files/timeline_files/";

        // Create directory if it doesn't exist
        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0755, true);
        }

        $randomPrefix = substr(str_shuffle("abcdefghijklmnopqrstuvwxyz"), 0, 6);
        $originalFileName = basename($_FILES["file"]["name"]);
        $uploadedFileName = $randomPrefix . "_" . $originalFileName;
        $targetFile = $targetDirectory . $uploadedFileName;

        // Check for upload errors
        if ($_FILES["file"]["error"] !== UPLOAD_ERR_OK) {
            echo json_encode([
                "success" => false,
                "error"   => "Upload error: " . $_FILES["file"]["error"]
            ]);
            return;
        }

        // Move uploaded file
        if (move_uploaded_file($_FILES["file"]["tmp_name"], $targetFile)) {
            echo json_encode([
                "success"    => true,
                "file_name"  => $uploadedFileName,
                "file_size"  => $_FILES["file"]["size"],
                "file_type"  => $_FILES["file"]["type"],
                "message"    => "File uploaded successfully"
            ]);
        } else {
            echo json_encode([
                "success" => false,
                "error"   => "Failed to move uploaded file"
            ]);
        }
        return;
    }

    echo json_encode([
        "success" => false,
        "error"   => "No file received"
    ]);
}*/


/* function upload_file() {
    echo "<h2>UPLOAD FILE DEBUG</h2>";

    echo "<pre>";
    echo "REQUEST METHOD: " . $_SERVER['REQUEST_METHOD'] . "\n\n";
    echo "FILES:\n";
    print_r($_FILES);
    echo "\nPOST:\n";
    print_r($_POST);
    echo "</pre>";

    // exit to see output before CI validation
    exit;
}*/

    /* check valid file for message */

    function validate_message_file() {
        return validate_post_file($this->request->getPost("file_name"));
    }

    /* download files by zip */

    function download_message_files($message_id = "") {
        $model_info = $this->Messages_model->get_one($message_id);
        if (!$this->is_my_message($model_info)) {
            app_redirect("forbidden");
        }

        $files = $model_info->files;


        $timeline_file_path = get_setting("timeline_file_path");
        return $this->download_app_files($timeline_file_path, $files);
    }

 function delete_my_messages($id = 0, $imageFilename = '') {
    if ($imageFilename !== '') {
        // Code to handle deletion of messages and image
        if (!$id) {
            exit();
        }

        // Delete messages for current user.
        $this->Messages_model->delete_messages_for_user($id, $this->login_user->id);
        
       // $path = "/opt/lampp/htdocs/factor_17-05/files/brandLogo/" . $imageFilename;
         $path = "/var/www/html/files/timeline_files/" . $imageFilename;
      

        if (!unlink($path)) {
            echo "error";
        } else {
            header("Location: index.php?deletsuccess");
        }
    } else {
        // Code to handle deletion of messages only (no image deletion)
        if (!$id) {
            exit();
        }

        // Delete messages for current user.
        $this->Messages_model->delete_messages_for_user($id, $this->login_user->id);
    }
}

    //prepare chat inbox list
    function chat_list() {
        $this->check_message_user_permission();

        $view_data['show_users_list'] = false;
        $view_data['show_clients_list'] = false;

        $client_message_users = get_setting("client_message_users");
        if ($this->login_user->user_type === "User") {
            //user is team member
            $client_message_users_array = explode(",", $client_message_users);
            if (in_array($this->login_user->id, $client_message_users_array)) {
                //user can send message to clients
                $view_data['show_clients_list'] = true;
            }

            if (get_array_value($this->login_user->permissions, "message_permission") !== "no") {
                //user can send message to team members
                $view_data['show_users_list'] = true;
            }
        } else {
            //user is a client contact and can send messages
            if ($client_message_users) {
                $view_data['show_users_list'] = true;
            }

            //user can send message to own client contacts
            if (get_setting("client_message_own_contacts")) {
                $view_data['show_clients_list'] = true;
            }
        }
if ($this->login_user->is_admin) {
        $options = array("login_user_id" => $this->login_user->id, "user_ids" => $this->get_allowed_user_ids());

        $view_data['messages'] = $this->Messages_model->get_chat_list($options)->getResult();

        return $this->template->view("messages/chat/tabs", $view_data);
        } else {
       
        $view_data['show_users_list'] = false;
        $view_data['show_clients_list'] = false;

        $client_message_users = get_setting("client_message_users");

       
        if ($client_message_users) {
            $view_data['show_users_list'] = true;
        }

        
        if (get_setting("client_message_own_contacts")) {
            $view_data['show_clients_list'] = true;
        }
 

        $options = array(
            "login_user_id" => $this->login_user->id,
            "user_ids" => $this->get_allowed_user_ids()
        );

        $view_data['messages'] = $this->Messages_model->get_chat_list($options)->getResult();

        return $this->template->view("messages/chat/tabs", $view_data);
    }
    }

    function users_list($type) {
        $view_data["users"] = $this->Messages_model->get_users_for_messaging($this->get_user_options_for_query($type))->getResult();

        $page_type = "";
        if ($type === "User") {
            $page_type = "team-members-tab";
        } else {
            $page_type = "clients-tab";
        }

        $view_data["page_type"] = $page_type;

        return $this->template->view("messages/chat/team_members", $view_data);
    }

    //load messages in chat view
    function view_chat() {

        $this->check_message_user_permission();

        $this->validate_submitted_data(array(
            "message_id" => "required|numeric",
            "last_message_id" => "numeric",
            "top_message_id" => "numeric",
            "another_user_id" => "numeric"
        ));

        $message_id = $this->request->getPost("message_id");

        $another_user_id = $this->request->getPost("another_user_id");

        if ($this->request->getPost("is_first_load") == "1") {
            $view_data["first_message"] = $this->Messages_model->get_details(array("id" => $message_id, "user_id" => $this->login_user->id))->row;
            echo $this->template->view("messages/chat/message_title", $view_data);
        }

        echo $this->_load_messages($message_id, $this->request->getPost("last_message_id"), $this->request->getPost("top_message_id"), $another_user_id);
    }

    //prepare the chat box messages 
    private function _load_messages($message_id, $last_message_id, $top_message_id, $another_user_id = "") {

        $replies_options = array("message_id" => $message_id, "last_message_id" => $last_message_id, "top_message_id" => $top_message_id, "user_id" => $this->login_user->id);

        $view_data["replies"] = $this->Messages_model->get_details($replies_options)->result;
        $view_data["message_id"] = $message_id;

        $this->Messages_model->set_message_status_as_read($message_id, $this->login_user->id);

        $is_online = false;
        if ($another_user_id) {
            $last_online = $this->Users_model->get_one($another_user_id)->last_online;
            if ($last_online) {
                $is_online = is_online_user($last_online);
            }
        }

        $view_data['is_online'] = $is_online;

        return $this->template->view("messages/chat/message_items", $view_data);
    }

    function get_active_chat() {

        $this->validate_submitted_data(array(
            "message_id" => "required|numeric"
        ));

        $message_id = $this->request->getPost("message_id");

        $options = array("id" => $message_id, "user_id" => $this->login_user->id);
        $view_data["message_info"] = $this->Messages_model->get_details($options)->row;

        if (!$this->is_my_message($view_data["message_info"])) {
            app_redirect("forbidden");
        }

        //$this->Messages_model->set_message_status_as_read($view_data["message_info"]->id, $this->login_user->id);

        $view_data["message_id"] = $message_id;
        return $this->template->view("messages/chat/active_chat", $view_data);
    }

    function get_chatlist_of_user() {

        $this->check_message_user_permission();

        $this->validate_submitted_data(array(
            "user_id" => "required|numeric"
        ));

        $user_id = $this->request->getPost("user_id");

        $options = array("user_id" => $user_id, "login_user_id" => $this->login_user->id);
        $view_data["messages"] = $this->Messages_model->get_chat_list($options)->getResult();


        $user_info = $this->Users_model->get_one_where(array("id" => $user_id, "status" => "active", "deleted" => "0"));
        $view_data["user_name"] = $user_info->first_name . " " . $user_info->last_name;

        $view_data["user_id"] = $user_id;
        $view_data["tab_type"] = $this->request->getPost("tab_type");

        return $this->template->view("messages/chat/get_chatlist_of_user", $view_data);
    }

    function send_typing_indicator_to_pusher() {
        $message_id = $this->request->getPost("message_id");
        if (!$message_id) {
            show_404();
        }

        $message_info = $this->Messages_model->get_one($message_id);
        if (!$this->is_my_message($message_info)) {
            app_redirect("forbidden");
        }

        if ($message_info->id) {
            //check, where we have to send this message
            $to_user_id = 0;
            if ($message_info->from_user_id === $this->login_user->id) {
                $to_user_id = $message_info->to_user_id;
            } else {
                $to_user_id = $message_info->from_user_id;
            }

            $this->check_validate_sending_message($to_user_id);

            if (get_setting('enable_chat_via_pusher') && get_setting("enable_push_notification")) {
                send_message_via_pusher($to_user_id, "", $message_id, "typing");
            }
        } else {
            show_404();
        }
    }

}

/* End of file messages.php */
    /* Location: ./app/controllers/messages.php */    
