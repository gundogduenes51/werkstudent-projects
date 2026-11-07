<?php
$kw_data = $this->getStorageValue('kw_data', []);
$lifn = $this->getStorageValue('lifn');
$total_count = $this->getStorageValue('count', 0);
$zeilenError = $this->getStorageValue('zeilen_error');
$kwError = $this->getStorageValue('kw_error');
?>

<div class="container mt-3">
    <hr class="mt-4 mb-4"/>

    <form class="row gy-3 gx-3" method="post" name="frmUpdateKw" >
        <input type="hidden" name="action" value="updateKw"/>
        <input type="hidden" name="formName" value="frmUpdateKw"/>

        <div class="col-12 text-center mb-4">
            <h4>Ergebnisse für LIFN: <strong style="color: brown"><?php echo htmlspecialchars($lifn); ?></strong></h4>
            <p>Insgesamt **<?php echo $total_count; ?>** Zeilen gefunden.</p>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <strong>1. Zu aktualisierende KWs auswählen:
                    <?php
                    if(!empty($zeilenError)){
                        echo "<a style='color: red;'>" . $zeilenError . "</a>";
                        }
                    ?>
                    </strong>
                </div>
                <div class="card-body" id="kwCheckboxContainer" style="height: 300px; overflow-y: scroll;">
                    <?php foreach ($kw_data as $data): ?>
                    <?php
                    $kw_value = htmlspecialchars($data['ali_kw']);
                    $kw_display = empty($kw_value) ? '(Leer)' : $kw_value;
                    ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="selected_kws[]"
                               value="<?php echo $kw_value; ?>" id="kw_<?php echo $kw_value; ?>">
                        <label class="form-check-label" for="kw_<?php echo $kw_value; ?>">
                            <?php echo $kw_display; ?> :  <?php echo $data['count']; ?>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6" id="updateOptionsColumn">
            <div class="card shadow-sm" id="updateOptionsCard">
                <div class="card-header bg-light">
                    <strong>2. Neue KW festlegen:
                        <?php
                        if(!empty($kwError)){
                        echo "<a style='color: red;'>" . $kwError . "</a>";
                        }
                        ?>
                    </strong>
                </div>
                <div class="card-body">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="update_mode" id="mode_leer" value="leer" required>
                        <label class="form-check-label" for="mode_leer">
                            Leer setzen (KW wird zu '' (leerer String) aktualisiert)
                        </label>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="update_mode" id="mode_input" value="input" required>
                        <label class="form-check-label" for="mode_input">
                            Neuer KW-Wert festlegen:
                        </label>
                    </div>

                    <div class="input-group mb-3">
                        <input type="text" class="form-control" name="kw_text_neu" id="kw_text_neu_input" placeholder="Neuer KW-Wert (z.b. 99 oder XX)" >
                    </div>
                    <div class="alert alert-info" role="alert">
                        Info: Dieser Prozess kann nicht rückgängig gemacht werden.
                    </div>
                    <button type="submit" name="submitButton" value="UpdateKw" id="updateKwButton"
                            class="btn btn-warning mt-3 single-click w-100" >
                        Ausgewählte KWs aktualisieren
                    </button>
                </div>
            </div>
        </div>

    </form>
</div>