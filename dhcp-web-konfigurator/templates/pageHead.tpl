<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="author" content="Enes Gündogdu">
    <meta name="version" content="0.1">

    <title>inDaHouse DHCP Konfiguration</title>

        <!-- external resources -->
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- DataTables 1.13.8 + Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

    <!-- Buttons eklentisi (1.13.x ile uyumlu) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>





    <!-- local resources -->
    <link rel="stylesheet" type="text/css" href="dhcp.css">


</head>
<body style="border: 1px solid #000;">
<div class="container">


    <!-- navi-template -->
    <nav class="navbar navbar-expand-lg bg-body-tertiary">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo $this->getUrl(); ?>?page=host">inDaHouse DHCP Konfigurator</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavDropdown"
                    aria-controls="navbarNavDropdown" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNavDropdown">
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
                           aria-expanded="false">
                            ausgewählter Server: <?php echo $this->getStorageValue('selectedDbTitle'); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <?php $this->showServerAuswahl(); ?>
                        </ul>
                    </li>
                </ul>

                <ul class="navbar-nav flex-row flex-wrap">
                    <li class="nav-item">
                        <form id="configForm" method="GET" action="#">
                            <input type="hidden" name="page" value="host">
                            <input type="hidden" name="submitButton" value="ReadConfig">
                            <input type="hidden" name="action" value="readConfig">
                            <input type="hidden" name="selectedDb"
                                   value="<?php echo $this->getStorageValue('selectedDb'); ?>">
                            <a class="nav-link"
                               href="?page=host&action=readConfig&selectedDb=<?php echo $this->getStorageValue('selectedDb')?>"
                               role="button" aria-expanded="false" aria-controls="collapseExample" style="margin-left: 605px">
                                Config
                            </a>
                        </form>

                        <div class="collapse" id="collapseExample">
                            <div class="card card-body">
                                <?php echo $this->getStorageValue('configContent');?>
                            </div>
                        </div>
                    </li>
                </ul>
                <!--
                <ul class="navbar-nav flex-row flwx-wrap">
                    <li class="nav-item">
                        <form name="frmReadLog" id="logForm" method="GET" action="#">
                            <input type="hidden" name="action" value="readLog">
                            <input type="hidden" name="submitButton" value="ReadLog">

                            <a class="nav-link" href="?page=host&action=readLog&selectedDb=<?php echo $this->getStorageValue('selectedDb')?>"
                               role="button" aria-expanded="false" aria-controls="collapseExample">Log</a>
                        </form>

                    </li>
                </ul>
                -->

                <ul class="navbar-nav flex-row flex-wrap ms-md-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $this->getUrl(); ?>?page=logout">Logout</a>
                    </li>

                </ul>


            </div>
        </div>
    </nav>

    <?php if(!empty($this->getStorageValue('configContent'))){ ?>
    <div class="alert alert-info" role="alert">
        <pre><?php echo $this->getStorageValue('configContent');?></pre>
    </div>
    <?php } ?>
</div>


<div class="container">
    <div class="container-fluid">
        <div class="row">
            <div class="col min-vh-100 py-3">


