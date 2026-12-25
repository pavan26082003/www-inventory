<div class="message-container-<?php echo $message_info->id; ?>" data-total_messages="<?php echo $found_rows ?>">
    <?php
    if ($mode === "inbox") {
        if ($is_reply) {
            $user_image = $login_user->image;
        } else {
            $user_image = $message_info->user_image;
        }
    } if ($mode === "sent_items") {
        if ($is_reply) {
            $user_image = $message_info->user_image;
        } else {
            $user_image = $login_user->image;
        }
    }
    ?>

    <div class="b-b p15 m0 bg-white">
        <div class="row">
            <div class="col-md-12">
                <div class="d-flex">
                    <div class="flex-shrink-0 pe-2"> 
                        <span class="avatar avatar-sm">
                            <img src="<?php echo get_avatar($user_image); ?>" alt="..." />
                        </span>
                    </div>
                    <div class="w-100">
                        <div class="clearfix">
                            <?php
                            $message_user_id = $message_info->from_user_id;
                            if ($mode === "sent_items" && $is_reply != "1" || $mode === "inbox" && $is_reply == "1") {
                                $message_user_id = $message_info->to_user_id;
                                ?>
                                <label class="badge bg-success"><?php echo app_lang("to"); ?></label>
                            <?php } ?>
                            <?php
                            if ($message_info->user_type == "client") {
                                echo get_client_contact_profile_link($message_user_id, $message_info->user_name, array("class" => "dark strong"));
                            } else {
                                echo get_team_member_profile_link($message_user_id, $message_info->user_name, array("class" => "dark strong"));
                            }
                            ?>
                            <span class="text-off float-end"><?php echo format_to_relative_time($message_info->created_at); ?></span>

                            <span class="float-end dropdown">
                                <div class="text-off dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="true" >
                                    <i data-feather="chevron-down" class="icon"></i>
                                </div>
                                <ul class="dropdown-menu" role="menu">
                                    <li role="presentation">
                                        <?php 
                                        echo ajax_anchor(
                                            get_uri("messages/delete_my_messages/$message_info->id"), 
                                            "<i data-feather='x' class='icon-16'></i> " . app_lang('delete'), 
                                            array(
                                                "class" => "dropdown-item",
                                                "title" => app_lang('delete'),
                                                "data-fade-out-on-success" => ".message-container-$message_info->id"
                                            )
                                        ); 
                                        ?> 
                                    </li>
                                </ul>
                            </span>
                        </div>
                        <p class="pt10 pb10 b-b">
                            <?php echo app_lang("subject"); ?>:  <?php echo $message_info->subject; ?>  
                        </p>

                        <p>
                            <?php echo nl2br(link_it($message_info->message)); ?>
                        </p>

                        <?php
                        // Display attached files
                        if (!empty($message_info->files)) {
                            $files = unserialize($message_info->files);
                            if (is_array($files) && count($files) > 0) {
                                echo '<div class="attached-files mt-3">';
                                echo '<h6 class="text-muted">'.app_lang('attached_files').':</h6>';
                                echo '<div class="row">';
                                
                                foreach ($files as $file) {
                                    $file_path = get_setting("timeline_file_path") . $file['file_name'];
                                    $file_url = get_uri($file_path);
                                    $is_image = is_viewable_image_file($file['file_name']);
                                    
                                    echo '<div class="col-md-3 col-sm-6 mb-3">';
                                    echo '<div class="card file-card">';
                                    
                                    if ($is_image) {
                                        echo '<div class="file-thumbnail">';
                                        echo '<a href="'.$file_url.'" target="_blank">';
                                        echo '<img src="'.$file_url.'" class="img-fluid" style="max-height: 100px;">';
                                        echo '</a>';
                                        echo '</div>';
                                    } else {
                                        echo '<div class="file-icon">';
                                        echo '<i class="'.get_file_icon(strtolower(pathinfo($file['file_name'], PATHINFO_EXTENSION))).' icon-32"></i>';
                                        echo '</div>';
                                    }
                                    
                                    echo '<div class="file-info p-2">';
                                    echo '<div class="file-name">'.substr($file['file_name'], 7).'</div>'; // Remove random prefix
                                    echo '<div class="file-actions">';
                                    echo '<a href="'.$file_url.'" download class="text-dark me-2" title="'.app_lang('download').'"><i data-feather="download" class="icon-16"></i></a>';
                                    if ($is_image) {
                                        echo '<a href="javascript:void(0);" class="text-dark preview-image" data-image="'.$file_url.'" title="'.app_lang('preview').'"><i data-feather="eye" class="icon-16"></i></a>';
                                    }
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</div>';
                                }
                                
                                echo '</div>';
                                echo '</div>';
                            }
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
    //if there are more then 5 messages, we'll show load more option.
    if ($found_rows > 5) {
        ?>    
        <div id="load-messages" class="b-b">
            <?php
            echo js_anchor(app_lang("load_more"), array("class" => "btn btn-default w-100 mt15 spinning-btn", "title" => app_lang("load_more"), "id" => "load-more-messages-link"));
            ?>
        </div>
        <div id="load-more-messages-container"></div>
        <?php
    }

    foreach ($replies as $reply_info) {
        echo view("messages/reply_row", array("reply_info" => $reply_info));
    }
    ?>

    <div id="reply-form-container">
        <div id="reply-form-dropzone" class="post-dropzone">
            <?php echo form_open(get_uri("messages/reply"), array("id" => "message-reply-form", "class" => "general-form", "role" => "form")); ?>
            <div class="p15 box b-b">
                <div class="box-content avatar avatar-md pr15 d-table-cell">
                    <img src="<?php echo get_avatar($login_user->image); ?>" alt="..." />
                </div>
                <div class="box-content mb-3">
                    <input type="hidden" name="message_id" value="<?php echo $message_info->id; ?>">
                    <?php
                    echo form_textarea(array(
                        "id" => "reply_message",
                        "name" => "reply_message",
                        "class" => "form-control",
                        "placeholder" => app_lang('write_a_reply'),
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required"),
                        "data-rich-text-editor" => true,
                        "style" => "height: 6rem;"
                    ));
                    ?>
                    <?php echo view("includes/dropzone_preview"); ?>    
                    <footer class="card-footer b-a clearfix">
                        <button class="btn btn-default upload-file-button float-start me-auto btn-sm round" type="button" style="color:#7988a2"><i data-feather="camera" class='icon-16'></i> <?php echo app_lang("upload_file"); ?></button>
                        <button class="btn btn-primary float-end btn-sm " type="submit"><i data-feather="send" class='icon-16'></i> <?php echo app_lang("reply"); ?></button>
                    </footer>
                </div>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        var uploadUrl = "<?php echo get_uri("messages/upload_file"); ?>";
        var dropzone = attachDropzoneWithForm("#reply-form-dropzone", uploadUrl);

        $("#message-reply-form").appForm({
            isModal: false,
            onSuccess: function (result) {
                $("#reply_message").val("");
                $(result.data).insertBefore("#reply-form-container");
                appAlert.success(result.message, {duration: 10000});
                if (dropzone) {
                    dropzone.removeAllFiles();
                }
            }
        });

        $("#load-more-messages-link").click(function () {
            loadMoreMessages();
        });

        // Preview image modal
        $('body').on('click', '.preview-image', function() {
            var imageUrl = $(this).data('image');
            App.modal({
                size: 'xl',
                title: '<?php echo app_lang("image_preview"); ?>',
                content: '<div class="text-center"><img src="'+imageUrl+'" class="img-fluid" style="max-height: 80vh;"></div>',
                footer: '<a href="'+imageUrl+'" download class="btn btn-primary"><?php echo app_lang("download"); ?></a>'
            });
        });
    });

    function loadMoreMessages(callback) {
        $("#load-more-messages-link").addClass("spinning");
        var $topMessageDiv = $(".js-message-reply").first();

        $.ajax({
            url: "<?php echo get_uri('messages/view_messages'); ?>",
            type: "POST",
            data: {
                message_id: "<?php echo $message_info->id; ?>",
                top_message_id: $topMessageDiv.attr("data-message_id")
            },
            success: function (response) {
                if (response) {
                    $("#load-more-messages-container").prepend(response);
                    $("#load-more-messages-link").removeClass("spinning");

                    if (callback) {
                        callback(); //has more data?
                    }
                } else {
                    $("#load-more-messages-link").remove(); //no more messages left
                }
            }
        });
    }
</script>