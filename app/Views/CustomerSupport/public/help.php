<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Customer Help</title>
</head>
<body>
    <h1>Customer Help</h1>
    <?php if (!empty($notice)): ?><p><?= esc($notice) ?></p><?php endif; ?>
    <?php if (!empty($ticketNumber)): ?><p>Ticket number: <?= esc($ticketNumber) ?></p><?php endif; ?>

    <h2>View Help</h2>
    <form method="get" action="<?= esc(site_url('customer-support/help')) ?>">
        <input type="search" name="q" value="<?= esc(isset($query) ? $query : '') ?>" placeholder="Search published help">
        <button type="submit">Search</button>
    </form>
    <div id="csPublicHelpArticles">
    <?php if (!empty($publicHelpEndpoint)): ?>
        <p>Loading published help...</p>
    <?php elseif (empty($articles)): ?>
        <p>No published help articles matched.</p>
    <?php else: foreach ($articles as $article): ?>
        <p><strong><?= esc($article['title']) ?></strong><br><?= esc($article['summary']) ?></p>
    <?php endforeach; endif; ?>
    </div>

    <h2>Ask a Question</h2>
    <form method="post" action="<?= esc(site_url('customer-support/help/question')) ?>">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <input type="hidden" name="submission_id" value="">
        <input name="subject" placeholder="Subject">
        <textarea name="description" required></textarea>
        <?php $helpPriority = isset($defaultPriority) ? (string) $defaultPriority : 'Medium'; ?>
        <select name="priority"><?php foreach (array('Low', 'Medium', 'High', 'Critical') as $priorityOption): ?><option <?= $helpPriority === $priorityOption ? 'selected' : '' ?>><?= esc($priorityOption) ?></option><?php endforeach; ?></select>
        <button type="submit">Send question</button>
    </form>

    <h2>Raise a Complaint</h2>
    <form method="post" action="<?= esc(site_url('customer-support/help/complaint')) ?>">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <input type="hidden" name="submission_id" value="">
        <input name="subject" placeholder="Subject">
        <textarea name="description" required></textarea>
        <button type="submit">Send complaint</button>
    </form>

    <h2>Give Feedback</h2>
    <form method="post" action="<?= esc(site_url('customer-support/help/feedback')) ?>">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>
        <input type="hidden" name="submission_id" value="">
        <input name="subject" placeholder="Subject">
        <textarea name="description" required></textarea>
        <button type="submit">Send feedback</button>
    </form>
    <?php if (!empty($publicHelpEndpoint)): ?>
    <script>
    fetch(<?= json_encode((string) $publicHelpEndpoint) ?>, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'}).then(function (response) {
        return response.json().then(function (body) {
            if (!response.ok || !body.success) throw new Error((body && body.message) || 'Unable to load help.');
            return body.data || {};
        });
    }).then(function (data) {
        var host = document.getElementById('csPublicHelpArticles');
        var articles = data.articles || [];
        if (!host) return;
        if (!articles.length) { host.innerHTML = '<p>No published help articles matched.</p>'; return; }
        host.innerHTML = articles.map(function (article) {
            var node = document.createElement('p');
            var strong = document.createElement('strong');
            strong.textContent = article.title || '';
            node.appendChild(strong);
            node.appendChild(document.createElement('br'));
            node.appendChild(document.createTextNode(article.summary || ''));
            return node.outerHTML;
        }).join('');
        var priority = document.querySelector('select[name="priority"]');
        if (priority && data.defaultPriority) {
            Array.prototype.forEach.call(priority.options, function (option) { option.selected = option.text === data.defaultPriority; });
        }
    }).catch(function (error) {
        var host = document.getElementById('csPublicHelpArticles');
        if (host) host.textContent = error.message || 'Unable to load help.';
    });
    </script>
    <?php endif; ?>
    <script>
    document.querySelectorAll('form[method="post"]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var field = form.querySelector('[name="submission_id"]');
            if (field && !field.value) {
                field.value = 'help-' + Date.now() + '-' + Math.floor(Math.random() * 100000);
            }
        });
    });
    </script>
</body>
</html>
