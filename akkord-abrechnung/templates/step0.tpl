<form name="frmStep0" id="frmStep0" method="post" class="gy-2 gx-3 align-items-center" enctype="multipart/form-data">
    <?php if (defined('ENVIRONMENT') && ENVIRONMENT === 'demo'): ?>
    <div class="alert alert-info py-2 small">Demo: <a href="demo_asc.php">Beispiel-Zeitendatei (.asc) für den Vormonat herunterladen</a></div>
    <?php endif; ?>
    <div class="mb-3">
        <label for="formFile" class="form-label">Zeiten Datei (Nur .asc Dateien sind erlaubt)</label>
        <input class="form-control" type="file" id="formFile" name="formFile" required>
    </div>

    <div class="text-center mt-4">
        <button type="submit" class="btn btn-secondary" name="submitButton" value="Step0Submit" id="step0Submit">Validieren</button>
        <input type="hidden" name="action" value="showInputsKrank"/>
    </div>


    <input type="hidden" name="formName" value="frmStep0">
    <input type="hidden" name="action" value="confirmStep0">

</form>