<?php
$m = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($m->connect_error) {
    fwrite(STDERR, $m->connect_error . PHP_EOL);
    exit(1);
}

echo "=== hrms_users (linked) ===\n";
$r = $m->query(
    "SELECT id, brand_id, factor_user_id, external_user_id, display_name, email, can_login, status
     FROM hrms_users
     WHERE factor_user_id IN (177, 184, 2, 1002)
        OR external_user_id IN (177, 184, 2)
     ORDER BY factor_user_id"
);
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . PHP_EOL;
}

echo "\n=== recent direct threads ===\n";
$r = $m->query(
    "SELECT id, brand_id, thread_type, direct_key, title, status, last_message_at
     FROM hrms_message_threads
     WHERE thread_type='direct' OR thread_type='group'
     ORDER BY id DESC LIMIT 15"
);
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . PHP_EOL;
}

echo "\n=== members for latest threads ===\n";
$r = $m->query(
    "SELECT m.thread_id, m.factor_user_id, m.role, m.unread_count, m.is_pinned, m.is_muted, m.is_archived, m.last_read_message_id
     FROM hrms_message_thread_members m
     ORDER BY m.thread_id DESC, m.id DESC LIMIT 40"
);
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . PHP_EOL;
}
