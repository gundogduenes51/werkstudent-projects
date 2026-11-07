<?php $uploadedFileName = $this->getUploadedFileName(4);

$isInvalid = false;

if (!is_string($uploadedFileName) || $uploadedFileName === '' || is_null($uploadedFileName) || substr_count($uploadedFileName, '.') > 1) {
    $isInvalid = true;
} else {
    $ext = strtolower(pathinfo($uploadedFileName, PATHINFO_EXTENSION));
    if ($ext !== 'asc') {
        $isInvalid = true;
    }
}
?>
<?php if ($isInvalid): ?>
<div class="container">
    <div class="alert alert-danger" role="alert">
        Nur <strong>.asc</strong>-Dateien sind erlaubt. Bitte laden Sie eine gültige Datei hoch.
    </div>
</div>
<?php elseif(!empty($uploadedFileName)): ?>
<div class="container">
    <div class="alert alert-warning" role="alert">
        <h2>Daten Bestätigen</h2>
        <form name="confirmStep4" id="confirmStep4" method="post" action="">
            <?php if (!empty($uploadedFileName)): ?>
            <div class="row">
                <div class="col">
                    <h4>Uploaded File:</h4>
                    <p><?php echo htmlspecialchars($uploadedFileName); ?></p>
                </div>
            </div>
            <?php endif; ?>
            <div class="row" style="margin-top: 10px">




                <div class="col" style="text-align: center">
                    <button type="submit" name="submitButton" value="step4Done" id="step4Done" class="btn btn-success single-click">
                        Fortfahren
                    </button>
                </div>
            </div>
            <input type="hidden" name="formName" value="frmConfirmStep4">
            <input type="hidden" name="action" value="step5"/>
        </form>
    </div>
</div>
<?php endif; ?>
