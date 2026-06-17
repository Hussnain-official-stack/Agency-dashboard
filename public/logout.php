<?php
require_once dirname(__DIR__).'/app/config/config.php';
logoutUser();
redirect(APP_URL.'/login.php');
