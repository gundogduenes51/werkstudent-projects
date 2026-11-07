<form name="frmAkkord" id="frmAkkord" method="post" class="gy-2 gx-3 align-items-center" enctype="multipart/form-data">

    <div class="row">
        <div class="col-md-12">
            <input type="checkbox" id="checkbox" name="checkbox" onclick="toggleKrankInputs()" style="margin-bottom: 15px" <?php if(isset($_POST['checkbox'])) echo 'checked'; ?>>
            <label for="checkbox" style="cursor: pointer;">Gab es Mitarbeiter*innen, die an Kranktagen Pakete abgefertigt haben?</label>


            <!-- Tarih girişi alanı burada yer alacak -->
            <div id="krankTable" style="display: <?php echo isset($_POST['checkbox']) ? 'block' : 'none'; ?>;">
                <div class="d-flex justify-content-between align-items-center" >
                    <h5>Kranktage Eintragen:</h5>
                    <div style="margin-bottom: 20px">
                        <button type="button" class="btn btn-primary mt-3" onclick="addTableRowKrank()">Neue Zeile</button>
                        <button type="button" class="btn btn-danger mt-3" onclick="removeSelectedRowsKrank()">Markierte Zeilen Löschen</button>
                    </div>
                </div>
                <table class="table table-bordered">
                    <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAllKrank" onclick="toggleAllCheckboxesKrank()"> </th>
                        <th>Datum-Anfang (YYYY-MM-DD)</th>
                        <th>Datum-Ende (YYYY-MM-DD)</th>
                        <th>Kürzel</th>
                        <th style="text-align: center"><i class="bi bi-trash"></i></th>
                    </tr>
                    </thead>
                    <tbody id="tableBodyKrank">
                        <?php
                            if (isset($_POST['krankDatumAnfang'])):
                                foreach ($_POST['krankDatumAnfang'] as $key => $datumAnfang):
                        ?>
                    <tr>
                        <td><input type="checkbox" class="rowCheckboxKrank"></td>
                        <td><input type="text" class="form-control" name="krankDatumAnfang[]" value="<?php echo htmlspecialchars($datumAnfang); ?>" required placeholder="2017-02-15"></td>
                        <td><input type="text" class="form-control" name="krankDatumEnde[]" value="<?php echo htmlspecialchars($_POST['krankDatumEnde'][$key]); ?>" required placeholder="2017-02-20"></td>
                        <td><input type="text" class="form-control" name="krankKuerzel[]" value="<?php echo htmlspecialchars($_POST['krankKuerzel'][$key]); ?>" required placeholder="guo"></td>
                        <td><button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)" ><i class="bi bi-trash"></i></button></td>
                    </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>

            </div>
        </div>
    </div>

    <div class="text-center mt-4">
        <!-- When checkbox is checked -> show VALIDIEREN -->
        <div id="btnsWithKrank" style="display: <?php echo isset($_POST['checkbox']) ? 'block' : 'none'; ?>;">
            <button type="submit" class="btn btn-secondary"
                    name="action" value="showInputsKrank" id="akkordSubmit">
                Validieren
            </button>
        </div>

        <!-- When checkbox is NOT checked -> show SKIP -->
        <div id="btnsNoKrank" style="display: <?php echo isset($_POST['checkbox']) ? 'none' : 'block'; ?>;">
            <button type="submit" class="btn btn-success single-click"
                    name="action" value="skipKrank" id="skipKrankBtn">
                Ohne Kranktage weiter
            </button>
        </div>
    </div>
    <?php  $message= $this->getStorageValue('message');
    if ($message): ?>
    <div class="alert alert-danger" role="alert" style="margin-top: 10px"><strong><?php echo $message; ?></strong></div>
    <?php endif; ?>

    <input type="hidden" name="formName" value="frmAkkord"/>

</form>

<style>
    .row {
        display: flex;
        justify-content: space-between;
    }
    .col-md-6 {
        flex: 0 0 48%;
        margin-right: 2%;
    }
    .form-control {
        width: 100%; 
    }

    
    .d-flex {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .d-flex h5 {
        margin-right: 20px;
    }

</style>
