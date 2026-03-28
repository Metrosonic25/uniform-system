<?php
// includes/auth.php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
function set_flash($m,$t='success'){ $_SESSION['flash']=['msg'=>$m,'type'=>$t]; }
function get_flash(){ if(!empty($_SESSION['flash'])){ $f=$_SESSION['flash']; unset($_SESSION['flash']); return $f; } return null; }
