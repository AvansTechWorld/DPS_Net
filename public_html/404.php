<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
render_error_page('Page not found', 'That address does not exist on DPS Net.', 404);
