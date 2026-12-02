<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: logout ---------- */
function page_logout() {
if (is_post()) {
    check_csrf();
    session_unset();
    session_regenerate_id(true);
    flash('You have been logged out.');
}

redirect('admin.php?p=login');
}
