<?php
session_start();
require_once 'config/routes.php';
session_unset();
session_destroy();
redirectRoute('login');
