<?php echo form_open_multipart(get_uri("items/saveconfig"), [
    "id" => "copy-api-form",
    "class" => "general-form",
    "role" => "form"
]); ?>

<div class="container mt-4">

    <h4>Copy API Between Models</h4>
    <hr>

    <table class="table table-bordered">
        <thead class="thead-dark">
            <tr>
                <th>From Model Name</th>
                <th>To Model Name</th>
                <th>Existing Parameter</th>
                <th>New Parameter Name</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
        <tr>

            <!-- FROM MODEL -->
            <td>
                <select name="from_model" class="form-control" required>
                    <option value="">Select Model</option>
                    <?php foreach ($models as $m): ?>
                        <option value="<?= $m['modelname'] ?>"><?= $m['modelname'] ?></option>
                    <?php endforeach; ?>
                </select>
            </td>

            <!-- TO MODEL -->
            <td>
                <select name="to_model" class="form-control" required>
                    <option value="">Select Model</option>
                    <?php foreach ($models as $m): ?>
                        <option value="<?= $m['modelname'] ?>"><?= $m['modelname'] ?></option>
                    <?php endforeach; ?>
                </select>
            </td>

            <!-- EXISTING PARAMETER -->
            <td>
                <input type="text" name="existing_param" class="form-control"
                       placeholder="Existing Parameter" required>
            </td>

            <!-- NEW PARAMETER -->
            <td>
                <input type="text" name="new_param" class="form-control"
                       placeholder="Enter new parameter" required>
            </td>

            <!-- BUTTON -->
            <td>
                <button class="btn btn-primary">Copy</button>
            </td>

        </tr>
        </tbody>
    </table>

</div>

</form>
