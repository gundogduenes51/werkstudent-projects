<div class="accordion" id="accordionExample">
    <div class="accordion-item">
        <h2 class="accordion-header" id="heading0">
            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse0" aria-expanded="true" aria-controls="collapse0">
                Zeiten-Datei Hochladen
            </button>
        </h2>
        <div id="collapse0" class="accordion-collapse collapse show" aria-labelledby="heading0" data-bs-parent="#accordionExample">
            <div class="accordion-body">
                <?php include('step0.tpl'); ?>
                <?php if ($this->getStorageValue('action') == "confirmStep0"): ?>
                <?php include('confirmStep0.tpl'); ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="accordion-item">
        <h2 class="accordion-header" id="heading1">
            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse1" aria-expanded="true" aria-controls="collapse1">
                Kranktage und Einarbeitung erfassen
            </button>
        </h2>
        <div id="collapse1" class="accordion-collapse collapse show" aria-labelledby="heading1" data-bs-parent="#accordionExample">
            <div class="accordion-body">
                <?php include('akkordForm.tpl'); ?>
                <?php if ($this->getStorageValue('action') == "showInputsKrank"): ?>
                <?php include('confirmInputsKrank.tpl'); ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="accordion-item">
        <h2 class="accordion-header" id="heading2">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse2" aria-expanded="false" aria-controls="collapse2">
                Überprüfen auf Unstimmigkeiten
            </button>
        </h2>
        <div id="collapse2" class="accordion-collapse collapse" aria-labelledby="heading2" data-bs-parent="#accordionExample">
            <div class="accordion-body">
                <?php
                    // These will render from cache if available, or show the friendly “no cache” message.
                    $this->modelClass->bashWorkflowStep6($this->modelClass->checkStep2to5Done(), true);
                    $this->modelClass->bashWorkflowStep7($this->modelClass->checkStep2to5Done(), true);
                ?>
                <?php include('step2.tpl'); ?>
            </div>
        </div>
    </div>

    <div class="accordion-item">
        <h2 class="accordion-header" id="heading3">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse3" aria-expanded="false" aria-controls="collapse3">
                Pakete Entfernen
            </button>
        </h2>
        <div id="collapse3" class="accordion-collapse collapse" aria-labelledby="heading3" data-bs-parent="#accordionExample">
            <div class="accordion-body">
                <ol>
                    <li>mysql logistik < pro_pra_upd_7_pakete_raus_f2_z.sql <strong>(TODO)</strong></li>
                    <li>mysql -h linux2 wws < pro_pra_upd_7_pakete_raus_f2_z.sql <strong>(TODO)</strong></li>
                </ol>

                <?php include('step3.tpl'); ?>
                <?php if ($this->getStorageValue('action') == "showInputsExcel"): ?>
                <?php include('confirmInputsExcel.tpl'); ?>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <div class="accordion-item">
        <h2 class="accordion-header" id="heading4">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse4" aria-expanded="false" aria-controls="collapse4">
                Finale Zeiten-Datei Hochladen
            </button>
        </h2>
        <div id="collapse4" class="accordion-collapse collapse" aria-labelledby="heading4" data-bs-parent="#accordionExample">
            <div class="accordion-body">
                <?php include('step4.tpl'); ?>
                <?php if ($this->getStorageValue('action') == "confirmStep4"): ?>
                <?php include('confirmStep4.tpl'); ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
    <div class="accordion-item">
        <h2 class="accordion-header" id="heading5">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse5" aria-expanded="false" aria-controls="collapse5">
                Monat abschließen
            </button>
        </h2>
        <div id="collapse5" class="accordion-collapse collapse" aria-labelledby="heading5" data-bs-parent="#accordionExample">
            <div class="accordion-body">
                <?php include('step5.tpl'); ?>

            </div>
        </div>
    </div>
    <div class="accordion-item">
        <h2 class="accordion-header" id="heading6">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse6" aria-expanded="false" aria-controls="collapse6">
                Fertig!
            </button>
        </h2>
        <div id="collapse6" class="accordion-collapse collapse" aria-labelledby="heading6" data-bs-parent="#accordionExample">
            <div class="accordion-body">
                <?php include('step6.tpl'); ?>
            </div>
        </div>
    </div>
</div>

    <style>

        .disabled {
            opacity: 0.3;  /* Makes the accordion visually look disabled */
            pointer-events: none;  /* Prevents any user interaction */
            border-color: gray;
        }

    </style>


