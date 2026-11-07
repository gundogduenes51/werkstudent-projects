<form name="frmStep4" id="frmStep4" method="post" action="" enctype="multipart/form-data">
    <ol>
        <li>linux2 <br>
            to-zeiten2zeiterf_to.ltb Zeiten.asc</li>
        <li>f2linux2 <br>
            zeiterf_monabschl.ltb &lt;Monat&gt; &lt;Jahr&gt;</li>
    </ol>

    <?php if (defined('ENVIRONMENT') && ENVIRONMENT === 'demo'): ?>
    <div class="alert alert-info py-2 small">Demo: <a href="demo_asc.php">Beispiel-Zeitendatei (.asc) für den Vormonat herunterladen</a></div>
    <?php endif; ?>
    <div class="mb-3">
        <label for="formFile2" class="form-label">Zeiten Datei (Nur .asc Dateien sind erlaubt)</label>
        <input class="form-control" type="file" id="formFile2" name="formFile2" required>
    </div>


    <div class="text-center mt-4">
        <button type="submit" class="btn btn-secondary" name="submitButton" value="Step4Submit" id="step4Submit">Validieren</button>
        <input type="hidden" name="action" value="showInputsKrank"/>
    </div>


    <input type="hidden" name="formName" value="frmStep4">
    <input type="hidden" name="action" value="confirmStep4">


</form>
