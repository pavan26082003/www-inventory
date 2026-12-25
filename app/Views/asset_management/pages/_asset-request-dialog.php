<dialog class="ams-dialog ams-request-dialog" id="ams-request-dialog" aria-labelledby="ams-request-dialog-title">
    <form method="dialog" id="ams-request-form" autocomplete="off">
        <header class="ams-request-dialog-header">
            <div class="ams-request-title-wrap">
                <span class="ams-request-title-icon" aria-hidden="true"><span data-icon="package-plus"></span></span>
                <div>
                    <span class="ams-eyebrow">Asset request</span>
                    <h2 id="ams-request-dialog-title">Request an asset</h2>
                    <p>Submit a physical asset or digital access request for review.</p>
                </div>
            </div>
            <button type="button" class="ams-icon-btn" data-request-close aria-label="Close request form">
                <span data-icon="x"></span>
            </button>
        </header>

        <div class="ams-request-dialog-body" id="ams-dialog-body">
            <input type="hidden" name="request_id" value="">

            <div class="ams-request-form-section">
                <div class="ams-request-section-heading">
                    <span>Request details</span>
                    <small>Fields marked with * are required</small>
                </div>

                <div class="ams-form-grid ams-request-form-grid">
                    <label>
                        Asset nature *
                        <select name="asset_type" id="ams-request-nature" required>
                            <option value="physical" selected>Physical asset</option>
                            <option value="digital">Digital asset</option>
                        </select>
                        <small class="ams-field-hint" id="ams-request-nature-hint">Hardware, devices, equipment, tools, furniture or accessories.</small>
                    </label>

                    <label>
                        Department
                        <input type="text" name="department_name" id="ams-request-department" maxlength="160" readonly placeholder="Auto-fetched from your profile">
                        <input type="hidden" name="department_id" id="ams-request-department-id" value="">
                        <small class="ams-field-hint">Auto-fetched from your employee profile. Requests go to your Department Head.</small>
                    </label>

                    <label>
                        Request for *
                        <select name="request_for" id="ams-request-for" required>
                            <option value="myself" selected>Myself</option>
                            <option value="another_employee">Another employee</option>
                            <option value="team">Multiple team members</option>
                            <option value="department">Department / Shared use</option>
                            <option value="location">Location / Shared use</option>
                        </select>
                    </label>

                    <label class="full" id="ams-intended-users-wrap" hidden>
                        Intended assignee Grid ID(s) *
                        <input type="text" name="intended_assignees" id="ams-intended-assignees" maxlength="500" placeholder="Enter Grid ID / employee code, e.g. EMP021">
                        <small class="ams-field-hint">Required only when requesting for another employee or a team. For Myself, your profile is used automatically.</small>
                    </label>

                    <div class="full ams-form-grid" id="ams-shared-location-wrap" hidden>
                        <label>
                            Location name
                            <input type="text" name="shared_location" id="ams-shared-location" maxlength="180" placeholder="Lab / Meeting room / Floor area">
                        </label>
                        <label>
                            Building
                            <input type="text" name="shared_building" id="ams-shared-building" maxlength="160" placeholder="Office building name">
                        </label>
                        <label>
                            Floor
                            <input type="text" name="shared_floor" id="ams-shared-floor" maxlength="80" placeholder="e.g. 3rd Floor">
                        </label>
                        <label>
                            Room / Area
                            <input type="text" name="shared_room" id="ams-shared-room" maxlength="160" placeholder="e.g. 302">
                        </label>
                        <label class="full">
                            Full office address
                            <input type="text" name="shared_full_address" id="ams-shared-full-address" maxlength="500" placeholder="Complete office / site address">
                        </label>
                        <input type="hidden" name="shared_department" id="ams-shared-department" value="">
                    </div>

                    <label>
                        Asset category *
                        <select name="asset_category" id="ams-request-category" required>
                            <option value="">Select category</option>
                        </select>
                        <small class="ams-field-hint" id="ams-request-category-hint">Categories match your department.</small>
                    </label>

                    <label class="full" id="ams-other-category-wrap" hidden>
                        Specify other category
                        <input type="text" name="asset_category_other" id="ams-request-category-other" maxlength="160" placeholder="Type the category when Other is selected">
                    </label>

                    <label class="full">
                        Asset / product name *
                        <input type="text" name="asset_name" id="ams-request-asset-name" maxlength="191" placeholder="Type the exact asset / product name" required>
                    </label>

                    <label>
                        Quantity / seats *
                        <input type="number" name="quantity" min="1" max="1000" value="1" required>
                    </label>

                    <label>
                        Priority
                        <select name="priority">
                            <option value="low">Low</option>
                            <option value="normal" selected>Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </label>

                    <label>
                        Required by
                        <input type="date" name="required_by" id="ams-required-by">
                    </label>

                    <label data-physical-field>
                        Usage / delivery location
                        <input type="text" name="usage_location" maxlength="191" placeholder="Office, branch, floor or work location">
                    </label>

                    <label data-digital-field hidden>
                        Access / subscription duration
                        <select name="digital_duration" id="ams-digital-duration">
                            <option value="">Not specified</option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="ams-request-form-section ams-request-form-section-last">
                <div class="ams-request-section-heading">
                    <span>Requirements &amp; justification</span>
                    <small>Give the approver enough context to make a decision</small>
                </div>

                <div class="ams-form-grid ams-request-form-grid">
                    <label class="full">
                        Requirements / specifications
                        <textarea name="asset_details" maxlength="5000" rows="3" placeholder="Model, configuration, software edition, platform, technical requirements or preferred specifications"></textarea>
                    </label>

                    <label class="full">
                        Business justification *
                        <textarea name="business_justification" maxlength="5000" rows="3" placeholder="Explain why this asset is required, what work it supports, and the impact if it is unavailable" required></textarea>
                    </label>
                </div>
            </div>
        </div>

        <footer class="ams-request-dialog-actions">
            <button type="button" class="ams-btn ams-btn-secondary" data-request-close>Cancel</button>
            <div class="ams-request-primary-actions">
                <button type="button" class="ams-btn ams-btn-secondary" id="ams-save-request-draft">
                    <span data-icon="save"></span>Save draft
                </button>
                <button type="submit" class="ams-btn ams-btn-primary" id="ams-submit-request">
                    <span data-icon="send"></span>Submit request
                </button>
            </div>
        </footer>
    </form>
</dialog>
