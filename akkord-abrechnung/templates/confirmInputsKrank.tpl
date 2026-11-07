<?php $krankArray = $this->getStorageValue('krankArray'); ?>
<?php $uploadedFileName = $this->getUploadedFileName(1);

$hasInvalidKrank = false;
if (!empty($krankArray)) {
    foreach ($krankArray as $row) {
        if (stripos($row[0], '<strong>') !== false || stripos($row[1], '<strong>') || stripos($row[2], '<strong>') !== false) {
            $hasInvalidKrank = true;
            break;
        }
    }
}
?>
<?php if(!empty($uploadedFileName)): ?>
<div class="container" style="margin-top: 10px">
    <div class="alert alert-warning" role="alert">
        <h2>Daten Bestätigen</h2>
        <form name="confirmInputsKrank" id="confirmInputsKrank" method="post" action="">
            <div class="row">
                <?php if(!empty($krankArray)): ?>
                <div class="col-md-12">
                    <h3>KRANK INPUTS</h3>
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>Datum-Anfang (YYYY-MM-DD)</th>
                            <th>Datum-Ende (YYYY-MM-DD)</th>
                            <th>Kürzel</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($krankArray as $row):  ?>
                        <tr>
                            <td><?php echo $row[0]; ?></td>
                            <td><?php echo $row[1]; ?></td>
                            <td><?php echo $row[2]; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <div class="row" style="margin-top: 10px">
                <div class="col" style="text-align: center">
                    <button type="submit" name="submitButton" value="ConfirmSubmit" id="ConfirmSubmit" class="btn btn-success single-click" <?php echo $hasInvalidKrank ? 'disabled' : ''; ?>>
                        Bestätigen
                    </button>
                </div>

            </div>
            <input type="hidden" name="formName" value="frmConfirmInputsKrank">
            <input type="hidden" name="action" value="executeInputsKrank"/>
            <input type="hidden" name="action2" value="step2"/>
        </form>
    </div>
</div>
<?php endif; ?>