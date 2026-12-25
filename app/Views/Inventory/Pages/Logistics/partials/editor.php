<div data-editor>
    <div class="ilg-panel-head">
        <div>
            <h2>New Handover</h2>
            <p>Choose the approved outward, who receives it, and the quantity being handed over.</p>
        </div>
        <button type="button" class="ilg-btn ilg-back" data-go-page="logistics-handovers"><i data-lucide="arrow-left"></i> Back</button>
    </div>
    <form class="ilg-form" data-form>
        <label><span>Outward</span><select data-outward required><option value="">Select an approved outward</option></select></label>
        <label><span>Movement</span>
            <select data-type required>
                <option value="internal_employee|temporary_custody">Employee temporary custody</option>
                <option value="internal_employee|permanent_issue">Employee permanent issue</option>
                <option value="department|consumption">Department consumption</option>
                <option value="customer_pickup|customer_collection">Customer pickup</option>
            </select>
        </label>
        <input type="hidden" data-purpose value="temporary_custody">
        <label><span>Receiver</span><input data-receiver-label readonly value="Company employee"></label>
        <label class="full" data-employee-field>
            <span>Employee</span>
            <input data-receiver-search placeholder="Search name or email" autocomplete="off">
            <div class="ilg-results" data-receiver-results hidden></div>
            <input type="hidden" data-receiver-id value="">
            <small data-receiver-picked></small>
        </label>
        <label class="full" data-name-field hidden><span>Receiver name</span><input data-receiver-name maxlength="160"></label>
        <label><span>Department</span><input data-department maxlength="160"></label>
        <label><span>Destination</span><input data-destination maxlength="200"></label>
        <label class="full"><span>Notes</span><textarea data-notes rows="2" maxlength="3000"></textarea></label>
        <div class="full ilg-table-wrap">
            <table>
                <thead><tr><th>Item</th><th>Available</th><th>Hand over</th><th data-scan-head hidden>Scan</th></tr></thead>
                <tbody data-line-rows><tr><td colspan="4" class="ilg-empty">Select an outward to load its quantities.</td></tr></tbody>
            </table>
        </div>
        <div class="full ilg-actions"><button type="submit" class="ilg-btn primary" data-save>Save handover</button></div>
    </form>
</div>
