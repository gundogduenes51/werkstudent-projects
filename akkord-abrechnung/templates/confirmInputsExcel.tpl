<?php $excelArray = $this->getStorageValue('excelArray');

$hasInvalidExcel = false;
if (!empty($excelArray)) {
    foreach ($excelArray as $row) {
        if (stripos($row[0], '<strong>') !== false || stripos($row[1], '<strong>') !== false)  {
            $hasInvalidExcel = true;
            break;
        }
    }
}
?>
<div class="container" style="margin-top: 10px">
    <div class="alert alert-warning" role="alert">
        <h2>Daten Bestätigen</h2>
        <form name="confirmInputsExcel" id="confirmInputsExcel" method="post" action="">
            <div class="row">
                <?php if(!empty($excelArray)): ?>
                <div class="col-md-12">
                    <h3>EXCEL INPUTS</h3>
                    <table class="table table-bordered">
                        <thead>
                        <tr>
                            <th>Kürzel</th>
                            <th>LSN</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($excelArray as $row):  ?>
                        <tr>
                            <td><?php echo $row[0]; ?></td>
                            <td><?php echo $row[1]; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <div class="row" style="margin-top: 10px">
                <div class="col" style="text-align: center">
                    <button type="submit" name="submitButton" value="ConfirmSubmitExcel" id="ConfirmSubmitExcel" class="btn btn-success single-click" <?php echo $hasInvalidExcel ? 'disabled' : ''; ?>>
                        Bestätigen
                    </button>
                </div>

            </div>
            <input type="hidden" name="formName" value="frmConfirmInputsExcel">
            <input type="hidden" name="action" value="executeInputsExcel">
            <input type="hidden" name="action2" value="step4">
            <input type="hidden" name="step" value="4">
        </form>
    </div>
</div>
