<div class="row">
    <div class="col-md-12">
        <input type="checkbox" id="checkboxExcel" name="checkboxExcel" onclick="toggleExcelInputs()"
               style="margin-bottom: 15px"<?php if(isset($_POST['checkboxExcel'])) echo 'checked'; ?>>
        <label for="checkboxExcel" style="cursor: pointer;">Es gibt noch Pakete, die entfernt werden müssen.</label>


        <div id="excelTable" style="display: <?php echo isset($_POST['checkboxExcel']) ? 'block' : 'none'; ?>;">
            <div class="d-flex justify-content-between align-items-center">
                <h5>Excel-Daten Eintragen:</h5>
                <div style="margin-bottom: 20px">
                    <button type="button" class="btn btn-primary mt-3" onclick="addTableRowExcel()">Neue Zeile</button>
                    <button type="button" class="btn btn-danger mt-3" onclick="removeSelectedRowsExcel()">Markierte
                        Zeilen Löschen
                    </button>
                </div>
            </div>
            <table class="table table-bordered">
                <thead>
                <tr>
                    <th><input type="checkbox" id="selectAllExcel" onclick="toggleAllCheckboxesExcel()"></th>
                    <th>Kürzel</th>
                    <th>LSN</th>
                    <th style="text-align: center"><i class="bi bi-trash"></i></th>
                </tr>
                </thead>
                <tbody id="tableBodyExcel">
                <?php
                            if (isset($_POST['excelKuerzel'])):
                                foreach ($_POST['excelKuerzel'] as $key => $kuerzel):
                ?>
                <tr>
                    <td><input type="checkbox" class="rowCheckboxExcel"></td>
                    <td><input type="text" class="form-control" name="excelKuerzel[]"
                               value="<?php echo htmlspecialchars($kuerzel); ?>" required
                               placeholder="guo">
                    </td>
                    <td><input type="text" class="form-control" name="excelLSN[]"
                               value="<?php echo htmlspecialchars($_POST['excelLSN'][$key]); ?>" required
                               placeholder="740288846">
                    </td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)"><i
                                    class="bi bi-trash"></i></button>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>

        </div>
    </div>
</div>