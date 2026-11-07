<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="author" content="Enes Gündogdu">
    <meta name="version" content="0.1">

    <title>AKKORDABRECHNUNG</title>
    <!-- external resources -->
    <link rel="stylesheet" type="text/css"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css"
          integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <link rel="stylesheet" type="text/css"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.0/font/bootstrap-icons.css">
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4"
            crossorigin="anonymous"></script>
    <!--link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script -->
    <script>
        var step = <?php echo isset($_SESSION['step']) ? $_SESSION['step'] : 0; ?>;
        var upload_done = <?php echo isset($_SESSION['fileUploaded']) && $_SESSION['fileUploaded'] ? 'true' : 'false'; ?>;

        function activate_area(number) {

            var areas = document.getElementsByClassName('accordion-item');
            var allCollapses = document.querySelectorAll('.accordion-collapse');


            Array.prototype.forEach.call(areas, function(el) {
                el.classList.add('disabled');
            });


            Array.prototype.forEach.call(allCollapses, function(el) {
                el.classList.remove('show');
                el.classList.add('collapse');
            });

            // aktiv area
            var activeArea = document.getElementById('collapse' + number);
            var activeAccordionItem = document.getElementById('heading' + number);

            if (activeAccordionItem) {
                var closestAccordionItem = activeAccordionItem.closest('.accordion-item');
                closestAccordionItem.classList.remove('disabled');
            }

            if (activeArea) {
                activeArea.classList.remove('collapse');
                activeArea.classList.add('show');
            }
        }

        function pageStart(){
            var area;

            if (typeof step === 'undefined' || typeof upload_done === "undefined") {
                area = 0; // Default to Step 0 if no step is defined
            } else {
                if (step == 0) {

                    area = 0;
                } else if (step == 1) {
                    area = 1;
                } else if (step == 2) {
                    area = 2;
                }else if (step == 3) {
                    area = 3;
                }else if (step == 4) {
                    area = 4;
                }else if (step == 5) {
                    area = 5;
                }else if (step == 6) {
                    area = 6;
                } else {
                    // handle out of range step
                    console.log("out of step range");
                }
            }
            // Activate the area based on the current step
            activate_area(area);
        }



        document.addEventListener("DOMContentLoaded", function(event) {
            pageStart();
        });
    </script>




</head>
<body >
<div class="container">
    <!-- navi-template -->
    <!--nav class="navbar navbar-expand-lg bg-body-tertiary">
        <div class="container-fluid" >
            <a class="navbar-brand" href="<?php echo $this->getUrl(); ?>?page=">Akkordabrechnung Maschine</a>
            <a>Current Step: <?php echo $_SESSION["step"]; ?> </a>
            <form name="frmDeleteFile" method="post">
                <button type="submit" id="deleteFile">Lösche Datei</button>
                <input type="hidden" name="action" value="deleteFile">
            </form>

            <div class="collapse navbar-collapse" id="navbarNavDropdown">
                <ul class="navbar-nav flex-row flex-wrap ms-md-auto">

                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $this->getUrl(); ?>?page=logout">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav-->

    <nav class="navbar navbar-expand-lg bg-body-tertiary">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo $this->getUrl(); ?>?page=">Akkordabrechnung Maschine</a>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="#">Current Step: <?php echo $_SESSION["step"]; ?></a>
                    </li>
                    <li class="nav-item">
                        <form class="d-flex" name="frmDeleteFile" method="post">
                            <button class="btn btn-outline-danger" type="submit" id="deleteFile" style="display: <?php echo (defined('ENVIRONMENT') && in_array(ENVIRONMENT, ['TEST', 'demo'], true)) ? 'block' : 'none'; ?>">Datei Löschen</button>
                            <input type="hidden" name="action" value="deleteFile">
                        </form>
                    </li>
                </ul>
                <div class="collapse navbar-collapse" id="navbarNavDropdown">
                    <ul class="navbar-nav flex-row flex-wrap ms-md-auto">

                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $this->getUrl(); ?>?page=logout">Logout</a>
                        </li>
                    </ul>
                </div>

            </div>
        </div>
    </nav>
</div>


<div class="container">
    <div class="container-fluid">
        <div class="row">
            <div class="col min-vh-100 py-3" >


