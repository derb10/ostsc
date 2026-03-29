<?php
require_once '../config/config.php';
require_once '../config/language.php';

$lang = $_GET['lang'] ?? 'en';
Lang::set($lang);

echo json_encode(['success' => true, 'lang' => Lang::get()]);
