<?php
// includes/functions.php
function redirect($path){ $b=rtrim(constant('BASE_URL'),'/'); header('Location: '.$b.'/'.ltrim($path,'/')); exit; }
function is_post(){ return $_SERVER['REQUEST_METHOD']==='POST'; }
function sanitize($v){ return trim($v ?? ''); }
function require_login(){ if(session_status()!==PHP_SESSION_ACTIVE) session_start(); if(empty($_SESSION['user'])) redirect('index.php'); }
function require_admin(){ if(session_status()!==PHP_SESSION_ACTIVE) session_start(); if(empty($_SESSION['user'])||$_SESSION['user']['role']!=='admin'){ http_response_code(403); echo "Forbidden"; exit; } }
function h($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
