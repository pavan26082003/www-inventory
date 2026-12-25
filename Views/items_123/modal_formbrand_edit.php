<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
/* ===== EDIT BRAND MODAL ===== */
.edit-brand-modal {
    font-family: 'Inter', 'Segoe UI', sans-serif;
}
.edit-brand-modal .modal-header-band {
    background: linear-gradient(135deg, #667eea, #764ba2);
    padding: 22px 28px;
    border-radius: 0;
    display: flex;
    align-items: center;
    gap: 14px;
    margin: -15px -15px 24px;
}
.edit-brand-modal .modal-header-band .header-icon {
    width: 48px; height: 48px;
    background: rgba(255,255,255,0.2);
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.3rem;
    color: white;
    flex-shrink: 0;
}
.edit-brand-modal .modal-header-band h4 {
    color: white;
    font-size: 1.2rem;
    font-weight: 700;
    margin: 0;
}
.edit-brand-modal .modal-header-band p {
    color: rgba(255,255,255,0.85);
    font-size: 0.82rem;
    margin: 3px 0 0;
}
.edit-brand-modal .form-group label {
    font-weight: 600;
    color: #475569;
    font-size: 0.88rem;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 7px;
}
.edit-brand-modal .form-group label i {
    color: #667eea;
    font-size: 0.85rem;
}
.edit-brand-modal .form-control {
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    padding: 11px 16px;
    font-size: 0.9rem;
    font-family: inherit;
    transition: all 0.2s;
    color: #1e293b;
}
.edit-brand-modal .form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102,126,234,0.15);
    outline: none;
}
.edit-brand-modal .modal-footer {
    background: #f8fafc;
    border-top: 1.5px solid #e2e8f0;
    padding: 16px 20px;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    border-radius: 0 0 12px 12px;
    margin: 24px -15px -15px;
}
.edit-brand-modal .btn-save {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 26px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    border: none;
    border-radius: 50px;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 4px 14px rgba(102,126,234,0.35);
    font-family: inherit;
}
.edit-brand-modal .btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(102,126,234,0.45);
}
.edit-brand-modal .btn-save:focus {
    outline: 3px solid rgba(102,126,234,0.4);
    outline-offset: 2px;
}
</style>

<?php echo form_open(get_uri("items/savebrand_edit"), array("id" => "item-form", "class" => "general-form edit-brand-modal", "role" => "form")); ?>

<div id="items-dropzone" class="post-dropzone">
    <div class="modal-body clearfix">
        <div class="container-fluid">

            <!-- HEADER BAND -->
            <div class="modal-header-band">
                <div class="header-icon" aria-hidden="true">
                    <i class="fas fa-edit"></i>
                </div>
                <div>
                    <h4>Edit Brand</h4>
                    <p>Update the brand name and details below</p>
                </div>
            </div>

            <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />

            <div class="form-group">
                <label for="name">
                    <i class="fas fa-tag" aria-hidden="true"></i>
                    Brand Name <span style="color:#ef4444;">*</span>
                </label>
                <?php
                echo form_input(array(
                    "id"               => "name",
                    "name"             => "name",
                    "value"            => $model_info->name,
                    "class"            => "form-control validate-hidden",
                    "placeholder"      => "Enter brand name",
                    "autofocus"        => true,
                    "data-rule-required" => true,
                    "data-msg-required"  => app_lang("field_required"),
                    "aria-required"    => "true",
                ));
                ?>
            </div>

            <?php echo view("includes/dropzone_preview"); ?>

        </div>
    </div>

    <div class="modal-footer">
        <button type="submit" class="btn-save" aria-label="Save brand changes">
            <i class="fas fa-save" aria-hidden="true"></i>
            <?php echo app_lang('save'); ?>
        </button>
    </div>
</div>

<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function () {
        var uploadUrl = "<?php echo get_uri("items/upload_file"); ?>";
        var validationUri = "<?php echo get_uri("items/validate_items_file"); ?>";

        var dropzone = attachDropzoneWithForm("#items-dropzone", uploadUrl, validationUri);

        $("#item-form").appForm({
            onSuccess: function (result) {
                if (window.refreshAfterUpdate) {
                    window.refreshAfterUpdate = false;
                    location.reload();
                } else {
                    $("#item-table").appTable({newData: result.data, dataId: result.id});
                }
            }
        });

        $("#item-form .select2").select2();
    });
</script>
