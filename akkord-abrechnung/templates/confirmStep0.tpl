<?php $uploadedFileName = $this->getUploadedFileName(1);
$isInvalidFile = false;
if (is_array($uploadedFileName) || substr_count($uploadedFileName, '.') > 1) {
    $isInvalidFile = true;
} else {
    $fileExtension = strtolower(pathinfo($uploadedFileName, PATHINFO_EXTENSION));
    if ($fileExtension !== 'asc') {
        $isInvalidFile = true;
    }
}

if ($isInvalidFile): ?>
    <div class="alert alert-danger" role="alert">
        Nur <strong>.asc</strong> Dateien sind erlaubt! Bitte laden Sie eine gültige Datei hoch.
    </div>
<?php elseif(!empty($uploadedFileName)): ?>
<div class="container">
    <div class="alert alert-warning" role="alert">
        <h2>Daten Bestätigen</h2>
        <form name="confirmStep0" id="confirmStep0" method="post" action="">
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
                    <button type="submit" name="submitButton" value="step0Done" id="step0Done" class="btn btn-success single-click">
                        Fortfahren
                    </button>
                </div>
            </div>
            <input type="hidden" name="formName" value="frmConfirmStep0">
            <input type="hidden" name="action" value="step1"/>
        </form>
    </div>
</div>
<?php endif; ?>
