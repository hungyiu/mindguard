<?php
/**
 * Prevent directory browsing
 * Redirect to homepage if someone tries to access this directory
 */

header('Location: /');
exit;
?>
