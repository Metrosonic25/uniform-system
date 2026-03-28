<?php
if (!isset($page_title)) $page_title = "AAFC Uniform System";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold text-white" href="../dashboard.php">
            <img src="../../uploads/logo.png" alt="Logo" width="30" height="30" class="d-inline-block align-text-top me-2">
            AAFC Uniform System
        </a>
    </div>
</nav>

<div class="container-fluid py-3">
