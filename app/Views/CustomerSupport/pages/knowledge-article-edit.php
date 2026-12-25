<?php
$can = isset($kbPermissions) && is_array($kbPermissions) ? $kbPermissions : array();
$csKbEditJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csKbEditJson !== '') {
    $csKbAuth = isset($authorization) && is_array($authorization) ? $authorization : array();
    $csKbPerms = isset($csKbAuth['permissions']) && is_array($csKbAuth['permissions']) ? $csKbAuth['permissions'] : array();
    $csKbAll = !empty($csKbAuth['compatibility_mode']) || !empty($csKbPerms['__all__']);
    $can = array(
        'view' => $csKbAll || !empty($csKbPerms['kb.view']),
        'create' => $csKbAll || !empty($csKbPerms['kb.create']),
        'edit' => $csKbAll || !empty($csKbPerms['kb.edit']),
        'review' => $csKbAll || !empty($csKbPerms['kb.review']),
        'publish' => $csKbAll || !empty($csKbPerms['kb.publish']),
        'archive' => $csKbAll || !empty($csKbPerms['kb.archive']),
        'manage_categories' => $csKbAll || !empty($csKbPerms['kb.manage_categories']),
        'analytics' => $csKbAll || !empty($csKbPerms['kb.analytics'])
    );
}
$article = isset($kbArticle) && is_array($kbArticle) ? $kbArticle : array();
$articleId = !empty($article['id']) ? (int) $article['id'] : 0;
$isNew = $articleId <= 0;
$tagsText = isset($kbArticleTagsText) ? (string) $kbArticleTagsText : '';
$productIds = isset($kbArticleProductIds) && is_array($kbArticleProductIds) ? $kbArticleProductIds : array();
$relatedIds = isset($kbArticleRelatedIds) && is_array($kbArticleRelatedIds) ? $kbArticleRelatedIds : array();
$versions = isset($kbVersions) && is_array($kbVersions) ? $kbVersions : array();
$version = isset($kbVersion) && is_array($kbVersion) ? $kbVersion : null;
$categories = isset($kbCategories) && is_array($kbCategories) ? $kbCategories : array();
$sectionsByCategory = isset($kbSectionsByCategory) && is_array($kbSectionsByCategory) ? $kbSectionsByCategory : array();
$products = isset($kbProducts) && is_array($kbProducts) ? $kbProducts : array();
$picker = isset($kbPickerArticles) && is_array($kbPickerArticles) ? $kbPickerArticles : array();
$success = isset($customer_support_success) ? $customer_support_success : session()->getFlashdata('customer_support_success');
$error = isset($customer_support_error) ? $customer_support_error : session()->getFlashdata('customer_support_error');

$title = $version && isset($version['title']) ? (string) $version['title'] : (isset($article['title']) ? (string) $article['title'] : '');
$summary = $version && isset($version['summary']) ? (string) $version['summary'] : (isset($article['summary']) ? (string) $article['summary'] : '');
$content = $version && isset($version['content']) ? (string) $version['content'] : (isset($article['content']) ? (string) $article['content'] : '');
$categoryId = isset($article['category_id']) ? (int) $article['category_id'] : 0;
$sectionId = isset($article['section_id']) ? (int) $article['section_id'] : 0;
$visibility = isset($article['visibility']) ? (string) $article['visibility'] : 'PUBLIC';
$featured = !empty($article['featured']);
$displayOrder = isset($article['display_order']) ? (int) $article['display_order'] : 100;
$status = isset($article['status']) ? (string) $article['status'] : 'DRAFT';
$canEdit = $isNew ? !empty($can['create']) : !empty($can['edit']);
$sanitizer = new \App\Services\CustomerSupport\KnowledgeContentSanitizer();
$content = $sanitizer->sanitize($content);
$sectionsJson = array();
foreach ($sectionsByCategory as $cid => $rows) {
    $sectionsJson[(string) $cid] = $rows;
}
?>
<style>
.cs-kb-wrap{max-width:1100px}
.cs-kb-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:14px;flex-wrap:wrap}
.cs-kb-title{margin:0;font-size:1.45rem;color:var(--cs-text)}
.cs-kb-card{background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:16px;padding:16px;margin-bottom:14px}
.cs-kb-field{margin-bottom:10px}
.cs-kb-field label{display:block;font-size:.82rem;color:var(--cs-text-muted);margin-bottom:4px}
.cs-kb-field input,.cs-kb-field select,.cs-kb-field textarea{width:100%;padding:9px 10px;border:1px solid #cbd5e1;border-radius:12px;font:inherit;background:var(--cs-surface)}
.cs-kb-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px}
.cs-kb-btn{display:inline-block;border:0;border-radius:12px;padding:9px 12px;background:var(--cs-brand);color:#fff;font-weight:600;cursor:pointer;text-decoration:none;font:inherit}
.cs-kb-btn.ghost{background:var(--cs-surface);border:1px solid #cbd5e1;color:#334155}
.cs-kb-btn.small{padding:6px 9px;font-size:.8rem}
.cs-kb-alert{padding:10px 12px;border-radius:12px;margin-bottom:12px}
.cs-kb-alert.ok{background:#ecfdf5;color:#065f46}
.cs-kb-alert.err{background:#fef2f2;color:#991b1b}
.cs-kb-toolbar{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px}
.cs-kb-toolbar .cs-kb-btn.is-active{background:var(--cs-brand-soft);border-color:var(--cs-brand-soft-2);color:var(--cs-brand-deep)}
.cs-kb-editor{min-height:280px;border:1px solid #cbd5e1;border-radius:12px;padding:14px 16px;background:var(--cs-surface);color:var(--cs-text);font:15px/1.65 Inter,Segoe UI,system-ui,sans-serif;outline:none}
.cs-kb-editor:focus{border-color:var(--cs-brand);box-shadow:0 0 0 3px var(--cs-brand-ring)}
.cs-kb-editor p{margin:0 0 .85em}
.cs-kb-editor h2{margin:1.1em 0 .45em;font-size:1.25rem;line-height:1.3}
.cs-kb-editor h3{margin:1em 0 .4em;font-size:1.08rem;line-height:1.35}
.cs-kb-editor ul,.cs-kb-editor ol{margin:0 0 1em;padding-left:1.35em}
.cs-kb-editor li{margin:.28em 0}
.cs-kb-editor a{color:var(--cs-brand);font-weight:600}
.cs-kb-editor code{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.9em;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:5px;padding:.1em .35em}
.cs-kb-editor pre{margin:1em 0;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;overflow:auto;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:13px;line-height:1.5}
.cs-kb-editor pre code{background:transparent;border:0;padding:0;display:block;white-space:pre}
.cs-kb-help{font-size:.82rem;color:var(--cs-text-muted)}
.cs-kb-chip{display:inline-block;padding:2px 8px;border-radius:999px;background:var(--cs-brand-soft-2);font-size:.74rem}
.cs-kb-checks{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:6px;max-height:180px;overflow:auto;border:1px solid #dfe5ee;border-radius:12px;padding:8px}
</style>
<div class="cs-kb-wrap">
    <div class="cs-kb-head">
        <div>
            <h1 class="cs-kb-title"><?= $isNew ? 'New Article' : 'Edit Article' ?></h1>
            <?php if (!$isNew): ?>
                <div class="cs-kb-help">Status: <span class="cs-kb-chip"><?= esc($status) ?></span> · Visibility: <?= esc($visibility) ?></div>
            <?php endif; ?>
        </div>
        <div>
            <a class="cs-kb-btn ghost" href="<?= site_url('customer-support/knowledge?tab=articles') ?>">Back to articles</a>
            <?php if (!$isNew): ?>
                <a class="cs-kb-btn ghost" href="<?= site_url('customer-support/knowledge/articles/' . $articleId . '/preview') ?>">Preview</a>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($success): ?><div class="cs-kb-alert ok"><?= esc($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="cs-kb-alert err"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($version): ?>
        <div class="cs-kb-alert">Showing historical version #<?= (int) $version['version_number'] ?>. Save to restore this wording as a new current version.</div>
    <?php endif; ?>
    <form method="post" action="<?= site_url('customer-support/knowledge/articles/save') ?>" onsubmit="return csKbSyncEditor();">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="csKbArticleId" value="<?= $csKbEditJson !== '' ? '' : $articleId ?>">
        <div class="cs-kb-card">
            <div class="cs-kb-field"><label>Title</label><input name="title" id="csKbTitle" required maxlength="255" value="<?= esc($csKbEditJson !== '' ? '' : $title) ?>" <?= $canEdit ? '' : 'readonly' ?>></div>
            <div class="cs-kb-field"><label>Summary</label><textarea name="summary" rows="2" <?= $canEdit ? '' : 'readonly' ?>><?= esc($summary) ?></textarea></div>
            <div class="cs-kb-field">
                <label>Content</label>
                <div class="cs-kb-toolbar" id="csKbToolbar" role="toolbar" aria-label="Article formatting">
                    <button class="cs-kb-btn small ghost" type="button" data-kb-cmd="bold" title="Bold" aria-label="Bold"><strong>B</strong></button>
                    <button class="cs-kb-btn small ghost" type="button" data-kb-cmd="italic" title="Italic" aria-label="Italic"><em>I</em></button>
                    <button class="cs-kb-btn small ghost" type="button" data-kb-cmd="insertUnorderedList" title="Bullet list" aria-label="Bullet list">• List</button>
                    <button class="cs-kb-btn small ghost" type="button" data-kb-cmd="insertOrderedList" title="Numbered list" aria-label="Numbered list">1. List</button>
                    <button class="cs-kb-btn small ghost" type="button" data-kb-block="h2" title="Heading 2" aria-label="Heading 2">H2</button>
                    <button class="cs-kb-btn small ghost" type="button" data-kb-block="h3" title="Heading 3" aria-label="Heading 3">H3</button>
                    <button class="cs-kb-btn small ghost" type="button" data-kb-action="code" title="Code" aria-label="Code">&lt;/&gt;</button>
                    <button class="cs-kb-btn small ghost" type="button" data-kb-action="link" title="Insert link" aria-label="Insert link">Link</button>
                </div>
                <div id="csKbEditor" class="cs-kb-editor" contenteditable="<?= $canEdit ? 'true' : 'false' ?>" spellcheck="true"><?= $csKbEditJson !== '' ? '<p>Loading article...</p>' : ($content !== '' ? $content : '<p><br></p>') ?></div>
                <textarea name="content" id="csKbContent" hidden><?= esc($content) ?></textarea>
                <div class="cs-kb-help">Write only the article body here. Category, section, title and status are set below — do not repeat them in the content. Unsafe HTML is stripped on save.</div>
            </div>
            <div class="cs-kb-row">
                <div class="cs-kb-field">
                    <label>Category</label>
                    <select name="category_id" id="csKbCategory" onchange="csKbFilterSections()">
                        <option value="0">Select category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cs-kb-field">
                    <label>Section</label>
                    <select name="section_id" id="csKbSection">
                        <option value="0">Select section</option>
                    </select>
                </div>
                <div class="cs-kb-field">
                    <label>Visibility</label>
                    <select name="visibility">
                        <option value="PUBLIC" <?= $visibility === 'PUBLIC' ? 'selected' : '' ?>>Public</option>
                        <option value="INTERNAL" <?= $visibility === 'INTERNAL' ? 'selected' : '' ?>>Internal</option>
                    </select>
                </div>
                <div class="cs-kb-field">
                    <label>Display order</label>
                    <input type="number" name="display_order" value="<?= $displayOrder ?>">
                </div>
            </div>
            <div class="cs-kb-field"><label><input type="checkbox" name="featured" value="1" <?= $featured ? 'checked' : '' ?>> Featured</label></div>
            <div class="cs-kb-field"><label>Tags (comma separated)</label><input name="tags_text" value="<?= esc($tagsText) ?>" placeholder="attendance, payroll"></div>
            <div class="cs-kb-field">
                <label>Products / modules</label>
                <div class="cs-kb-checks">
                    <?php foreach ($products as $product): $pid = (int) $product['id']; ?>
                        <label><input type="checkbox" name="product_ids[]" value="<?= $pid ?>" <?= in_array($pid, $productIds, true) ? 'checked' : '' ?>> <?= esc($product['product_name']) ?></label>
                    <?php endforeach; ?>
                    <?php if (empty($products)): ?><div class="cs-kb-help">No products in this workspace.</div><?php endif; ?>
                </div>
            </div>
            <div class="cs-kb-field">
                <label>Related articles</label>
                <div class="cs-kb-checks">
                    <?php foreach ($picker as $row): $rid = (int) $row['id']; ?>
                        <label><input type="checkbox" name="related_ids[]" value="<?= $rid ?>" <?= in_array($rid, $relatedIds, true) ? 'checked' : '' ?>> <?= esc($row['title']) ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if (!$isNew): ?>
                <div class="cs-kb-field"><label>Change reason (stored with the previous version)</label><input name="change_reason" maxlength="255" placeholder="Clarify attendance steps"></div>
            <?php endif; ?>
            <?php if ($canEdit): ?>
                <button class="cs-kb-btn" type="submit" id="csKbSave" <?= $csKbEditJson !== '' ? 'disabled' : '' ?>>Save article</button>
            <?php endif; ?>
        </div>
    </form>
    <?php if (!$isNew && !empty($versions)): ?>
        <div class="cs-kb-card">
            <h2 style="margin:0 0 10px;font-size:1.05rem">Version history</h2>
            <table class="cs-kb-table" style="width:100%;border-collapse:collapse;font-size:.88rem">
                <thead><tr><th>Version</th><th>When</th><th>By</th><th>Reason</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($versions as $row): ?>
                    <tr>
                        <td>#<?= (int) $row['version_number'] ?></td>
                        <td><?= esc($row['created_at']) ?></td>
                        <td><?= esc(isset($row['changed_by_id']) ? $row['changed_by_id'] : '') ?></td>
                        <td><?= esc(isset($row['change_reason']) ? $row['change_reason'] : '') ?></td>
                        <td><a href="<?= site_url('customer-support/knowledge/articles/' . $articleId . '/edit?version=' . (int) $row['id']) ?>">Open</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<script>
var csKbSections = <?= json_encode($sectionsJson) ?>;
var csKbSelectedSection = <?= (int) $sectionId ?>;
var csKbCanEdit = <?= $canEdit ? 'true' : 'false' ?>;

function csKbFilterSections(){
    var category=document.getElementById('csKbCategory');
    var section=document.getElementById('csKbSection');
    if(!category||!section){return;}
    var rows=csKbSections[String(category.value)]||[];
    section.innerHTML='<option value="0">Select section</option>';
    for(var i=0;i<rows.length;i++){
        var opt=document.createElement('option');
        opt.value=rows[i].id;
        opt.textContent=rows[i].name;
        if(parseInt(rows[i].id,10)===csKbSelectedSection){opt.selected=true;}
        section.appendChild(opt);
    }
}

function csKbEditor(){
    return document.getElementById('csKbEditor');
}

function csKbSelectionInsideEditor(){
    var editor=csKbEditor();
    var sel=window.getSelection();
    if(!editor||!sel||sel.rangeCount===0){return false;}
    var node=sel.anchorNode;
    while(node){
        if(node===editor){return true;}
        node=node.parentNode;
    }
    return false;
}

function csKbFocusEditor(){
    var editor=csKbEditor();
    if(editor){editor.focus();}
}

function csKbEscapeHtml(text){
    return String(text)
        .replace(/&/g,'&amp;')
        .replace(/</g,'&lt;')
        .replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;');
}

function csKbIsSafeUrl(url){
    var value=String(url||'').replace(/[\s\u0000-\u001F]+/g,'');
    if(value===''){return false;}
    var probe=value.toLowerCase();
    if(
        probe.indexOf('javascript:')===0
        || probe.indexOf('vbscript:')===0
        || probe.indexOf('data:')===0
        || probe.indexOf('file:')===0
    ){
        return false;
    }
    if(probe.indexOf('http://')===0 || probe.indexOf('https://')===0 || probe.indexOf('mailto:')===0){
        return true;
    }
    return /^(\/|\.\/|#|\?)[^\s]*$/.test(value);
}

function csKbExec(cmd,value){
    if(!csKbCanEdit){return false;}
    csKbFocusEditor();
    if(!csKbSelectionInsideEditor()){return false;}
    var ok=false;
    try{
        ok=document.execCommand(cmd,false,value||null);
    }catch(e){
        ok=false;
    }
    csKbUpdateToolbarState();
    return ok;
}

function csKbFormatBlock(tag){
    if(!csKbCanEdit){return;}
    csKbFocusEditor();
    if(!csKbSelectionInsideEditor()){return;}
    var applied=false;
    try{
        applied=document.execCommand('formatBlock',false,'<'+tag+'>');
    }catch(e){
        applied=false;
    }
    if(!applied){
        try{
            document.execCommand('formatBlock',false,tag);
        }catch(e2){}
    }
    csKbUpdateToolbarState();
}

function csKbWrapCode(){
    if(!csKbCanEdit){return;}
    csKbFocusEditor();
    var sel=window.getSelection();
    if(!sel||sel.rangeCount===0||!csKbSelectionInsideEditor()){return;}
    if(sel.isCollapsed){
        window.alert('Select the text you want to mark as code.');
        return;
    }
    var text=sel.toString();
    if(text===''){return;}
    var html;
    if(text.indexOf('\n')>=0){
        html='<pre><code>'+csKbEscapeHtml(text)+'</code></pre>';
    }else{
        html='<code>'+csKbEscapeHtml(text)+'</code>';
    }
    try{
        document.execCommand('insertHTML',false,html);
    }catch(e){
        var range=sel.getRangeAt(0);
        range.deleteContents();
        var temp=document.createElement('div');
        temp.innerHTML=html;
        var frag=document.createDocumentFragment();
        while(temp.firstChild){frag.appendChild(temp.firstChild);}
        range.insertNode(frag);
    }
    csKbUpdateToolbarState();
}

function csKbLink(){
    if(!csKbCanEdit){return;}
    csKbFocusEditor();
    var sel=window.getSelection();
    if(!sel||sel.rangeCount===0||!csKbSelectionInsideEditor()){return;}
    if(sel.isCollapsed || sel.toString()===''){
        window.alert('Select the text you want to turn into a link.');
        return;
    }
    var url=window.prompt('Link URL (https://, mailto:, or a site path such as /help)');
    if(url===null){return;}
    url=String(url).trim();
    if(url===''){return;}
    if(!csKbIsSafeUrl(url)){
        window.alert('That URL is not allowed. Use http, https, mailto, or a site-relative path.');
        return;
    }
    csKbExec('createLink',url);
}

function csKbCurrentBlockTag(){
    try{
        var value=String(document.queryCommandValue('formatBlock')||'').toLowerCase();
        return value.replace(/[<>]/g,'');
    }catch(e){
        return '';
    }
}

function csKbUpdateToolbarState(){
    var toolbar=document.getElementById('csKbToolbar');
    if(!toolbar){return;}
    var buttons=toolbar.querySelectorAll('button[data-kb-cmd],button[data-kb-block],button[data-kb-action]');
    var block=csKbCurrentBlockTag();
    for(var i=0;i<buttons.length;i++){
        var btn=buttons[i];
        var active=false;
        try{
            if(btn.getAttribute('data-kb-cmd')){
                active=document.queryCommandState(btn.getAttribute('data-kb-cmd'));
            }else if(btn.getAttribute('data-kb-block')){
                active=block===String(btn.getAttribute('data-kb-block')).toLowerCase();
            }else if(btn.getAttribute('data-kb-action')==='code'){
                active=block==='pre';
            }
        }catch(e){
            active=false;
        }
        if(active){btn.classList.add('is-active');}
        else{btn.classList.remove('is-active');}
    }
}

function csKbBindToolbar(){
    var toolbar=document.getElementById('csKbToolbar');
    var editor=csKbEditor();
    if(!toolbar||!editor){return;}

    /* Preserve the contenteditable selection: button mousedown would otherwise clear it. */
    toolbar.addEventListener('mousedown',function(event){
        var btn=event.target;
        while(btn && btn!==toolbar && btn.tagName!=='BUTTON'){btn=btn.parentNode;}
        if(!btn||btn.tagName!=='BUTTON'){return;}
        event.preventDefault();
    });

    toolbar.addEventListener('click',function(event){
        var btn=event.target;
        while(btn && btn!==toolbar && btn.tagName!=='BUTTON'){btn=btn.parentNode;}
        if(!btn||btn.tagName!=='BUTTON'){return;}
        event.preventDefault();
        var cmd=btn.getAttribute('data-kb-cmd');
        var block=btn.getAttribute('data-kb-block');
        var action=btn.getAttribute('data-kb-action');
        if(cmd){csKbExec(cmd);return;}
        if(block){csKbFormatBlock(block);return;}
        if(action==='code'){csKbWrapCode();return;}
        if(action==='link'){csKbLink();return;}
    });

    editor.addEventListener('keyup',csKbUpdateToolbarState);
    editor.addEventListener('mouseup',csKbUpdateToolbarState);
    editor.addEventListener('focus',csKbUpdateToolbarState);
}

function csKbSyncEditor(){
    var editor=csKbEditor();
    var field=document.getElementById('csKbContent');
    if(editor&&field){field.value=editor.innerHTML;}
    return true;
}

csKbFilterSections();
csKbBindToolbar();
<?php if ($csKbEditJson !== ''): ?>
(function () {
    var form = document.querySelector('form[action*="articles/save"]');
    if (form) form.addEventListener('submit', function (event) {
        if (!window.csKbEditorReady) event.preventDefault();
    });
    fetch(<?= json_encode($csKbEditJson) ?>, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            var editor = document.getElementById('csKbEditor');
            if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                if (editor) editor.textContent = (result.body && result.body.message) ? result.body.message : 'Unable to load this article.';
                return;
            }
            var data = result.body.data;
            var article = data.kbArticle || {};
            var version = data.kbVersion || null;
            var title = version && version.title ? version.title : (article.title || '');
            var summary = version && version.summary ? version.summary : (article.summary || '');
            var content = version && version.content ? version.content : (article.content || '<p><br></p>');
            var id = document.getElementById('csKbArticleId');
            if (id) id.value = article.id ? String(article.id) : '0';
            var titleInput = document.getElementById('csKbTitle');
            if (titleInput) titleInput.value = title;
            var summaryInput = document.querySelector('textarea[name="summary"]');
            if (summaryInput) summaryInput.value = summary;
            if (editor) editor.innerHTML = content || '<p><br></p>';
            var hidden = document.getElementById('csKbContent');
            if (hidden) hidden.value = editor ? editor.innerHTML : content;
            var category = document.getElementById('csKbCategory');
            if (category && data.kbCategories) {
                data.kbCategories.forEach(function (row) {
                    var option = document.createElement('option');
                    option.value = row.id;
                    option.textContent = row.name || '';
                    if (String(article.category_id) === String(row.id)) option.selected = true;
                    category.appendChild(option);
                });
            }
            if (typeof csKbFilterSections === 'function') csKbFilterSections();
            csKbSections = data.kbSectionsByCategory || csKbSections || {};
            window.csKbEditorReady = true;
            var save = document.getElementById('csKbSave');
            if (save) save.disabled = false;
        })
        .catch(function () {
            var editor = document.getElementById('csKbEditor');
            if (editor) editor.textContent = 'Unable to load this article.';
        });
})();
<?php endif; ?>
csKbUpdateToolbarState();
</script>
