<?php

namespace App\Controllers;
use App\Models\Messages_model;

class Messages extends Security_Controller {

    protected $messages_model;

  function __construct() {
    parent::__construct();
    $this->init_permission_checker("message_permission");
    $this->messages_model = new Messages_model();
}


   /* private function is_my_message($message_info) {
        if ($message_info->from_user_id == $this->login_user->id || $message_info->to_user_id == $this->login_user->id) {
            return true;
        }
    }*/


     private function is_my_message($message_info) {
    // Allow if the logged-in user is the sender or recipient
    if ($message_info->from_user_id == $this->login_user->id || $message_info->to_user_id == $this->login_user->id) {
        return true;
    }

    // Allow admins to access any message (if needed)
    if ($this->login_user->is_admin) {
        return true;
    }

    return false;
}



    private function check_message_user_permission() {
       // if (!$this->check_access_on_messages_for_this_user()) {
       //     app_redirect("forbidden");
      //  }
    }



  /*  private function check_validate_sending_message($to_user_id) {
        if (!$this->validate_sending_message($to_user_id)) {
            echo json_encode(array("success" => false, 'message' => app_lang("message_sending_error_message")));
            exit;
        }
    }*/




private function check_validate_sending_message($to_user_id) {
    // Allow admins to send messages to any user
    if ($this->login_user->is_admin) {
        return true;
    }

    // Fetch the recipient user's details
    $to_user_info = $this->Users_model->get_one($to_user_id);

    // Allow Brand users to send messages to admins
    if ($this->login_user->user_type === "Brand" && $to_user_info->is_admin) {
        return true;
    }

    // Default permission check (for non-admin users)
    if (!$this->check_access_on_messages_for_this_user()) {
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
       //$image_url = 'http://192.168.0.130/files/timeline_files/' . $image_filename;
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

 /*   function send_message() {
      //  $this->check_message_user_permission();

        $this->validate_submitted_data(array(
            "message" => "required",
            "to_user_id" => "required|numeric"
        ));

        $to_user_id = $this->request->getPost('to_user_id');

        //team member can send message to any team member
        //client can send messages to only allowed members

       // $this->check_validate_sending_message($to_user_id);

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

        if (is_writable($targetDirectory)) {
        // Directory is writable, move the uploaded file
        $tempFile = $_FILES["upload"]["tmp_name"];
        if (move_uploaded_file($tempFile, $targetFile)) {
            // File moved successfully
            echo "File uploaded successfully.";
        } else {
            echo "Sorry, there was an error moving the uploaded file.";
            exit;
        }
    } else {
        echo "Sorry, the directory is not writable.";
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
    }*/


/*------------------------------------------------*/


function send_message() {
    error_log("Starting send_message function.");

    $this->validate_submitted_data(array(
        "message" => "required",
        "to_user_id" => "required|numeric"
    ));

    $to_user_id = $this->request->getPost('to_user_id');

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        error_log("Request method is POST.");

        $uploadedFileName = "";

        if (isset($_FILES["upload"]) && !empty($_FILES["upload"]["name"])) {
            error_log("File upload detected.");
            $randomPrefix = substr(str_shuffle("abcdefghijklmnopqrstuvwxyz"), 0, 6);
            $targetDirectory = "/var/www/html/files/timeline_files/";
            $originalFileName = basename($_FILES["upload"]["name"]);
            $fileExtension = pathinfo($originalFileName, PATHINFO_EXTENSION);
            $uploadedFileName = $randomPrefix . "_" . $originalFileName;
            $targetFile = $targetDirectory . $uploadedFileName;

            if (is_writable($targetDirectory)) {
                $tempFile = $_FILES["upload"]["tmp_name"];
                if (move_uploaded_file($tempFile, $targetFile)) {
                    error_log("File uploaded successfully: " . $uploadedFileName);
                } else {
                    error_log("Error moving uploaded file.");
                    echo json_encode(array("success" => false, "message" => "Error uploading file."));
                    return;
                }
            } else {
                error_log("Directory is not writable: " . $targetDirectory);
                echo json_encode(array("success" => false, "message" => "Directory is not writable."));
                return;
            }
        } else {
            error_log("No file uploaded.");
        }

        $message_data = array(
            "from_user_id" => $this->login_user->id,
            "to_user_id" => $to_user_id,
            "subject" => $this->request->getPost('subject'),
            "files" => $uploadedFileName,
            "message" => $this->request->getPost('message'),
            "created_at" => get_current_utc_time(),
            "deleted_by_users" => "",
        );

        error_log("Message data: " . print_r($message_data, true));

        $message_data = clean_data($message_data);

        $save_id = $this->Messages_model->saveapi($message_data);

        if ($save_id) {
            error_log("Message saved successfully. ID: " . $save_id);
            log_notification("new_message_sent", array("actual_message_id" => $save_id));
            echo json_encode(array("success" => true, 'message' => app_lang('message_sent'), "id" => $save_id));
        } else {
            error_log("Error saving message.");
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    } else {
        error_log("Invalid request method.");
        echo json_encode(array("success" => false, 'message' => 'Invalid request method.'));
    }
}





/*
public function get_unread_count() {
    $this->load->model('messages_model');
    $user_id = $this->session->userdata('user_id');
    $unread_count = $this->messages_model->count_unread_messages($user_id);
    
    // Return as JSON
    header('Content-Type: application/json');
    echo json_encode(['unread_count' => $unread_count]);
    exit;
}
*/





    // public function get_unread_count() {
    //     try {
    //         // Verify session
    //         if (!$this->session->userdata('user_id')) {
    //             throw new Exception('User not logged in');
    //         }

    //         $count = $this->messages_model->count_unread_messages(
    //             $this->session->userdata('user_id')
    //         );

    //         $this->output
    //             ->set_content_type('application/json')
    //             ->set_output(json_encode([
    //                 'success' => true,
    //                 'unread_count' => $count
    //             ]));
                
    //     } catch (Exception $e) {
    //      /*   log_message('error', 'get_unread_count error: '.$e->getMessage());
    //         $this->output
    //             ->set_status_header(500)
    //             ->set_content_type('application/json')
    //             ->set_output(json_encode([
    //                 'success' => false,
    //                 'error' => $e->getMessage()
    //             ]));*/
    //     }
    // }

public function get_unread_count() {
    try {
        // CodeIgniter 4 style session read
        $user_id = $this->session->get('user_id');

        if (!$user_id) {
            throw new \Exception('User not logged in');
        }

        $count = $this->messages_model->count_unread_messages($user_id);

        return $this->response->setJSON([
            'success' => true,
            'unread_count' => $count
        ]);

    } catch (\Exception $e) {
        log_message('error', 'get_unread_count error: '.$e->getMessage());
        return $this->response
                    ->setStatusCode(500)
                    ->setJSON([
                        'success' => false,
                        'error' => $e->getMessage()
                    ]);
    }
}





/*-----------------------------------------------*/
  
    
 /*  function reply($is_chat = 0) {
    $message_id = $this->request->getPost('message_id');

    $this->validate_submitted_data(array(
        "reply_message" => "required",
        "message_id" => "required|numeric"
    ));

    $message_info = $this->Messages_model->get_one($message_id);

    // Debugging: Log message info
    error_log("Message Info: " . print_r($message_info, true));

    if (!$this->is_my_message($message_info)) {
        app_redirect("forbidden");
    }


    if ($message_info->id) {
        // Determine the recipient of the reply
        $to_user_id = 0;
        if ($message_info->from_user_id === $this->login_user->id) {
            $to_user_id = $message_info->to_user_id;
        } else {
            $to_user_id = $message_info->from_user_id;
        }

        // Debugging: Log recipient user ID
        error_log("Recipient User ID: " . $to_user_id);

        // Check if the sender has permission to send a message to the recipient
        $this->check_validate_sending_message($to_user_id);

        // Handle file uploads
        $target_path = get_setting("timeline_file_path");
        $files_data = move_files_from_temp_dir_to_permanent_dir($target_path, "message");

        // Prepare the reply message data
        $message = $this->request->getPost('reply_message');
        $message_data = array(
            "from_user_id" => $this->login_user->id,
            "to_user_id" => $to_user_id,
            "message_id" => $message_id,
            "subject" => "",
            "message" => $message,
            "created_at" => get_current_utc_time(),
            "deleted_by_users" => "",
        );

        $message_data = clean_data($message_data);
        $message_data["files"] = $files_data; // Don't clean serialized data

        // Debugging: Log message data
        error_log("Message Data: " . print_r($message_data, true));

        // Save the reply message
        $save_id = $this->Messages_model->ci_save($message_data);

        if ($save_id) {
            // Send the message via Pusher if enabled
            if (get_setting('enable_chat_via_pusher') && get_setting("enable_push_notification")) {
                send_message_via_pusher($to_user_id, $message_data, $message_id);
            }

            // Send a notification if the recipient is offline
            if ($this->request->getPost("is_user_online") !== "1") {
                log_notification("message_reply_sent", array("actual_message_id" => $save_id, "parent_message_id" => $message_id));
            }

            // Clear the deleted status of the parent message
            $this->Messages_model->clear_deleted_status($message_id);

            // Return the response based on whether it's a chat or regular message
            if ($is_chat) {
                echo json_encode(array("success" => true, 'data' => $this->_load_messages($message_id, $this->request->getPost("last_message_id"), 0, $to_user_id)));
            } else {
                $options = array("id" => $save_id, "user_id" => $this->login_user->id);
                $view_data['reply_info'] = $this->Messages_model->get_details($options)->row;
                echo json_encode(array("success" => true, 'message' => app_lang('message_sent'), 'data' => $this->template->view("messages/reply_row", $view_data)));
            }

            return;
        }
    }

    echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
}*/


function reply($is_chat = 0) {
    $message_id = $this->request->getPost('message_id');
    error_log("[DEBUG] Starting reply function for message_id: " . $message_id);

    $this->validate_submitted_data(array(
        "reply_message" => "required",
        "message_id" => "required|numeric"
    ));

    $message_info = $this->Messages_model->get_one($message_id);
    error_log("[DEBUG] Message Info: " . print_r($message_info, true));

    if (!$this->is_my_message($message_info)) {
        error_log("[SECURITY] Unauthorized access attempt to message_id: " . $message_id);
        app_redirect("forbidden");
    }

    if ($message_info->id) {
        // Determine the recipient of the reply
        $to_user_id = 0;
        if ($message_info->from_user_id === $this->login_user->id) {
            $to_user_id = $message_info->to_user_id;
        } else {
            $to_user_id = $message_info->from_user_id;
        }
        error_log("[DEBUG] Determined recipient user_id: " . $to_user_id);

        $this->check_validate_sending_message($to_user_id);

        // Handle file uploads - both from temp dir and direct uploads
        $target_path = get_setting("timeline_file_path");
        error_log("[DEBUG] Timeline file path setting: " . $target_path);
        
        $files_data = move_files_from_temp_dir_to_permanent_dir($target_path, "message");
        error_log("[DEBUG] Files from temp directory: " . print_r($files_data, true));
        
        // Additional handling for direct file uploads
        if (isset($_FILES["upload"])) {
            error_log("[FILE UPLOAD] File upload detected. File info: " . print_r($_FILES["upload"], true));
            
            if (!empty($_FILES["upload"]["name"])) {
                $randomPrefix = substr(str_shuffle("abcdefghijklmnopqrstuvwxyz"), 0, 6);
                $targetDirectory = "/var/www/html/files/timeline_files/";
                $originalFileName = basename($_FILES["upload"]["name"]);
                $fileExtension = pathinfo($originalFileName, PATHINFO_EXTENSION);
                $uploadedFileName = $randomPrefix . "_" . $originalFileName;
                $targetFile = $targetDirectory . $uploadedFileName;

                error_log("[FILE UPLOAD] Attempting to upload file: " . $originalFileName);
                error_log("[FILE UPLOAD] Target file path: " . $targetFile);
                error_log("[FILE UPLOAD] File size: " . $_FILES["upload"]["size"] . " bytes");
                error_log("[FILE UPLOAD] File type: " . $_FILES["upload"]["type"]);

                if (is_writable($targetDirectory)) {
                    error_log("[FILE UPLOAD] Directory is writable: " . $targetDirectory);
                    
                    $tempFile = $_FILES["upload"]["tmp_name"];
                    error_log("[FILE UPLOAD] Temporary file path: " . $tempFile);

                    if (move_uploaded_file($tempFile, $targetFile)) {
                        error_log("[FILE UPLOAD SUCCESS] File moved successfully to: " . $targetFile);
                        
                        // Prepare file data for database
                        $file_data = array(
                            "file_name" => $uploadedFileName,
                            "file_size" => $_FILES["upload"]["size"],
                            "file_type" => $_FILES["upload"]["type"],
                            "service_type" => "message"
                        );
                        error_log("[FILE UPLOAD] Prepared file data: " . print_r($file_data, true));
                        
                        // If $files_data is empty, initialize it
                        if (empty($files_data)) {
                            error_log("[FILE UPLOAD] No existing files data, creating new array");
                            $files_data = serialize(array($file_data));
                        } else {
                            error_log("[FILE UPLOAD] Existing files data found, appending new file");
                            $unserialized = unserialize($files_data);
                            $unserialized[] = $file_data;
                            $files_data = serialize($unserialized);
                        }
                        error_log("[FILE UPLOAD] Final files data: " . print_r(unserialize($files_data), true));
                    } else {
                        error_log("[FILE UPLOAD ERROR] Failed to move uploaded file from " . $tempFile . " to " . $targetFile);
                        error_log("[FILE UPLOAD ERROR] PHP upload error code: " . $_FILES["upload"]["error"]);
                        echo json_encode(array("success" => false, "message" => "Error uploading file."));
                        return;
                    }
                } else {
                 error_log("[FILE UPLOAD ERROR] Directory is not writable: " . $targetDirectory);
error_log("[FILE UPLOAD ERROR] Directory permissions: " . (decoct(fileperms($targetDirectory) & 0777)));
echo json_encode(array("success" => false, "message" => "Directory is not writable."));
                    return;
                }
            } else {
                error_log("[FILE UPLOAD] File upload field exists but filename is empty");
            }
        } else {
            error_log("[FILE UPLOAD] No file upload detected in _FILES array");
        }

        // Prepare the reply message data
        $message = $this->request->getPost('reply_message');
        error_log("[MESSAGE] Reply text: " . $message);
        
        $message_data = array(
            "from_user_id" => $this->login_user->id,
            "to_user_id" => $to_user_id,
            "message_id" => $message_id,
            "subject" => "",
            "message" => $message,
            "created_at" => get_current_utc_time(),
            "deleted_by_users" => "",
        );

        $message_data = clean_data($message_data);
        $message_data["files"] = $files_data; // Don't clean serialized data

        error_log("[DEBUG] Final message data before save: " . print_r($message_data, true));

        // Save the reply message
        $save_id = $this->Messages_model->ci_save($message_data);
        error_log("[DATABASE] Message saved with ID: " . $save_id);

        if ($save_id) {
            // Send the message via Pusher if enabled
            if (get_setting('enable_chat_via_pusher') && get_setting("enable_push_notification")) {
                error_log("[PUSHER] Attempting to send message via Pusher");
                send_message_via_pusher($to_user_id, $message_data, $message_id);
            }

            // Send a notification if the recipient is offline
            if ($this->request->getPost("is_user_online") !== "1") {
                error_log("[NOTIFICATION] Sending offline notification");
                log_notification("message_reply_sent", array("actual_message_id" => $save_id, "parent_message_id" => $message_id));
            }

            // Clear the deleted status of the parent message
            $this->Messages_model->clear_deleted_status($message_id);
            error_log("[DATABASE] Cleared deleted status for parent message: " . $message_id);

            // Return the response based on whether it's a chat or regular message
            if ($is_chat) {
                error_log("[RESPONSE] Returning chat response");
                echo json_encode(array("success" => true, 'data' => $this->_load_messages($message_id, $this->request->getPost("last_message_id"), 0, $to_user_id)));
            } else {
                error_log("[RESPONSE] Returning regular message response");
                $options = array("id" => $save_id, "user_id" => $this->login_user->id);
                $view_data['reply_info'] = $this->Messages_model->get_details($options)->row;
                echo json_encode(array("success" => true, 'message' => app_lang('message_sent'), 'data' => $this->template->view("messages/reply_row", $view_data)));
            }

            return;
        } else {
            error_log("[DATABASE ERROR] Failed to save message");
        }
    }

    error_log("[ERROR] General error occurred in reply function");
    echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
}

/*------------------------------------------------------------------------------------------------------------*/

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

    function upload_file() {
        upload_file_to_temp();
    }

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



/*
    //prepare chat inbox list
    function chat_list() {
        $this->check_message_user_permission();

        $view_data['show_users_list'] = false;
        $view_data['show_clients_list'] = false;

        $client_message_users = get_setting("client_message_users");
        if ($this->login_user->user_type === "User" || $this->login_user->user_type === "Brand") {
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

*/



/**************************************************/


/*
function chat_list() {
  //  $this->check_message_user_permission();

//echo 'max_Brand';

    $view_data['show_users_list'] = false;
    $view_data['show_clients_list'] = false;

    $client_message_users = get_setting("client_message_users");

    if ($this->login_user->user_type === "User" || $this->login_user->user_type === "Brand") {
        // user is a team member or a Brand
        $client_message_users_array = explode(",", $client_message_users);
        if (in_array($this->login_user->id, $client_message_users_array)) {
            // user can send messages to clients
            $view_data['show_clients_list'] = true;
        }

        if (get_array_value($this->login_user->permissions, "message_permission") !== "no") {
            // user can send messages to team members
            $view_data['show_users_list'] = true;
        }
    } else {
        // user is a client contact and can send messages
        if ($client_message_users) {
            $view_data['show_users_list'] = true;
        }

        // user can send messages to own client contacts
        if (get_setting("client_message_own_contacts")) {
            $view_data['show_clients_list'] = true;
        }
    }

    if ($this->login_user->is_admin) {
  
   echo 'admin chat list';
        $options = array(
            "login_user_id" => $this->login_user->id,
            "user_ids" => $this->get_allowed_user_ids()
        );

        $view_data['messages'] = $this->Messages_model->get_chat_list($options)->getResult();

        return $this->template->view("messages/chat/tabs", $view_data);
    } else {
        $view_data['show_users_list'] = false;
        $view_data['show_clients_list'] = false;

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


*/


/*
function send_message() {
    try {
        $node_id = $this->request->getPost('node_id');
        $message = $this->request->getPost('message');
        
        if (empty($node_id) || empty($message)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Missing parameters']);
        }

        $other_user = $this->get_other_participant($node_id);
        if (empty($other_user)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Conversation not found']);
        }

        $data = [
            'node_id' => $node_id,
            'from_userid' => $this->login_user->id,
            'to_userid' => $other_user,
            'message' => $message,
            'created_at' => date('Y-m-d H:i:s'),
            'status' => 'unread'
        ];
        
        $message_id = $this->Messages_model->save_message($data);
        
        if (!$message_id) {
            throw new \RuntimeException('Failed to save message');
        }

        return $this->response->setJSON([
            'success' => true,
            'redirect' => url_to('messages/view_conversation', $node_id)
        ]);

    } catch (\Exception $e) {
        log_message('error', 'Message send failed: ' . $e->getMessage());
        return $this->response->setStatusCode(500)->setJSON(['error' => 'Server error']);
    }
}

function mark_as_read() {
    $node_id = $this->request->getPost('node_id');
    
    if (empty($node_id)) {
        return $this->response->setStatusCode(400)->setJSON(['error' => 'Missing node_id']);
    }

    try {
        $result = $this->Messages_model->mark_as_read($node_id, $this->login_user->id);
        return $this->response->setJSON(['success' => (bool)$result]);
    } catch (\Exception $e) {
        log_message('error', 'Mark as read failed: ' . $e->getMessage());
        return $this->response->setStatusCode(500)->setJSON(['error' => 'Server error']);
    }
}

private function get_other_participant($node_id) {
    try {
        $message = $this->Messages_model->get_first_message($node_id);
        if (!$message) return null;
        
        return ($message->from_userid == $this->login_user->id) 
            ? $message->to_userid 
            : $message->from_userid;
    } catch (\Exception $e) {
        log_message('error', 'Get participant failed: ' . $e->getMessage());
        return null;
    }
}
*/








public function view_conversation($node_id)
{
//$url = 'https://efactor.tech/v8/newapi.php?action=test_nodes&node_id=' . $node_id;


$url = 'https://efactor.tech/v8/admin_chat.php?node_id='. $node_id;

    return redirect()->to($url);


}


function chat_list() {
    $view_data['show_users_list'] = false;
    $view_data['show_clients_list'] = false;
    $client_message_users = get_setting("client_message_users");

    // Determine permissions and visibility
    if ($this->login_user->user_type === "User" || $this->login_user->user_type === "Brand") {
        $client_message_users_array = explode(",", $client_message_users);
        if (in_array($this->login_user->id, $client_message_users_array)) {
            $view_data['show_clients_list'] = true;
        }

        if (get_array_value($this->login_user->permissions, "message_permission") !== "no") {
            $view_data['show_users_list'] = true;
        }
    } else {
        if ($client_message_users) {
            $view_data['show_users_list'] = true;
        }

        if (get_setting("client_message_own_contacts")) {
            $view_data['show_clients_list'] = true;
        }
    }


$options = array(
            "login_user_id" => $this->login_user->id,
            "user_ids" => $this->get_allowed_user_ids()
        );





    $all_messages = $this->Messages_model->get_chat_list($options)->getResult();
    
    // Group messages by node_id
    $grouped_messages = [];
    foreach ($all_messages as $message) {
        $node_id = $message->node_id;
        if (!isset($grouped_messages[$node_id])) {
            $grouped_messages[$node_id] = [
                'node_id' => $node_id,
                'messages' => [],
                'unread_count' => 0,
                'latest_message' => null,
                'user_info' => null
            ];
        }
        
        $grouped_messages[$node_id]['messages'][] = $message;
        
        // Count unread messages
        if ($message->status === 'unread' && $message->from_userid != $this->login_user->id) {
            $grouped_messages[$node_id]['unread_count']++;
        }
        
        // Track latest message
        if (empty($grouped_messages[$node_id]['latest_message']) || 
            strtotime($message->created_at) > strtotime($grouped_messages[$node_id]['latest_message']->created_at)) {
            $grouped_messages[$node_id]['latest_message'] = $message;
        }
        
        // Store user info (opposite user)
        if ($message->from_userid != $this->login_user->id) {
            $grouped_messages[$node_id]['user_info'] = [
                'first_name' => $message->first_name,
                'last_name' => $message->last_name,
                'user_image' => $message->user_image
            ];
        } else if ($message->to_userid != $this->login_user->id && empty($grouped_messages[$node_id]['user_info'])) {
            $grouped_messages[$node_id]['user_info'] = [
                'first_name' => $message->to_first_name ?? '',
                'last_name' => $message->to_last_name ?? '',
                'user_image' => $message->to_user_image ?? ''
            ];
        }
    }
    
   $view_data['grouped_messages'] = $grouped_messages;
$view_data['login_user_id'] = $this->login_user->id;
$view_data['messages'] = $grouped_messages;

return $this->template->view("messages/chat/tabs", $view_data);
}


/**************************************************/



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
