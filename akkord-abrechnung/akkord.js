
function cancelConfirmation() {
    // Hide the confirmation template
    document.querySelector('.alert').style.display = 'none';
    // Optionally, you can reset any visible inputs or take any other actions here
}
function toggleKrankInputs() {
    const checked = document.getElementById("checkbox").checked;

    const krankTable = document.getElementById("krankTable");
    const btnsWithKrank = document.getElementById("btnsWithKrank");
    const btnsNoKrank   = document.getElementById("btnsNoKrank");

    krankTable.style.display   = checked ? "block" : "none";
    btnsWithKrank.style.display = checked ? "block" : "none";
    btnsNoKrank.style.display   = checked ? "none"  : "block";

    // disable/enable inputs in sections that are hidden
    setDisabled("#krankTable input, #krankTable select, #krankTable textarea", !checked);
    // nothing to disable in btnsNoKrank except if you had extra hidden fields
}

function setDisabled(selector, disabled) {
    document.querySelectorAll(selector).forEach(el => { el.disabled = !!disabled; });
}


function toggleExcelInputs() {
    const checked   = document.getElementById("checkboxExcel").checked;
    const excelTable = document.getElementById("excelTable");
    const btnsWith   = document.getElementById("btnsWithExcel");
    const btnsNo     = document.getElementById("btnsNoExcel");

    excelTable.style.display = checked ? "block" : "none";
    btnsWith.style.display   = checked ? "block" : "none";
    btnsNo.style.display     = checked ? "none"  : "block";

    // Prevent hidden inputs from submitting
    setDisabled("#excelTable input, #excelTable select, #excelTable textarea", !checked);
}

// Ensure correct state on page load
document.addEventListener("DOMContentLoaded", function() {
    toggleKrankInputs();
    toggleExcelInputs();

    document.querySelectorAll('button.single-click').forEach(btn => {
        btn.addEventListener("click", function() {
            this.style.pointerEvents = 'none';
            this.style.opacity = '0.6';
            const form = this.closest("form");
            if (form) form.submit();
        });
    });
});

function addTableRowKrank() {
    var tableBody = document.getElementById("tableBodyKrank");

    var newRowKrank = tableBody.insertRow();

    var cell1Krank = newRowKrank.insertCell(0);
    var cell2Krank = newRowKrank.insertCell(1);
    var cell3Krank = newRowKrank.insertCell(2);
    var cell4Krank = newRowKrank.insertCell(3);
    var cell5Krank = newRowKrank.insertCell(4);

    cell1Krank.innerHTML = '<input type="checkbox" class="rowCheckboxKrank">';
    cell2Krank.innerHTML = '<input type="text" class="form-control" name="krankDatumAnfang[]" required placeholder="2017-02-15">';
    cell3Krank.innerHTML = '<input type="text" class="form-control" name="krankDatumEnde[]" required placeholder="2017-02-20">';
    cell4Krank.innerHTML = '<input type="text" class="form-control" name="krankKuerzel[]" required placeholder="guo">';
    cell5Krank.innerHTML = '<button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)" ><i class="bi bi-trash"></i></button>';
}

function addTableRowExcel() {
    var tableBody = document.getElementById("tableBodyExcel");

    var row = tableBody.insertRow();
    row.insertCell(0).innerHTML = '<input type="checkbox" class="rowCheckboxExcel">';
    row.insertCell(1).innerHTML = '<input type="text" class="form-control" name="excelKuerzel[]" required placeholder="guo">';
    row.insertCell(2).innerHTML = '<input type="text" class="form-control" name="excelLSN[]" required placeholder="740288846">';
    row.insertCell(3).innerHTML = '<button type="button" class="btn btn-danger btn-sm" onclick="removeRow(this)"><i class="bi bi-trash" style="align-content: center"></i></button>';

}

function removeRow(button) {
    var row = button.closest("tr");
    row.remove();
}

function removeSelectedRowsKrank() {
    var checkboxes = document.querySelectorAll('.rowCheckboxKrank:checked');

    checkboxes.forEach(function (checkbox) {
        var row = checkbox.closest("tr");
        row.remove();
    });
}

function removeSelectedRowsExcel() {
    var checkboxes = document.querySelectorAll('.rowCheckboxExcel:checked');
    checkboxes.forEach(function (checkbox) {
        var row = checkbox.closest("tr");
        row.remove();
    });
}

function toggleAllCheckboxesExcel() {
    var selectAllCheckbox = document.getElementById("selectAllExcel");
    var rowCheckboxes = document.querySelectorAll('.rowCheckboxExcel');
    rowCheckboxes.forEach(function (checkbox) {
        checkbox.checked = selectAllCheckbox.checked;
    });
}

function toggleAllCheckboxesKrank() {
    var selectAllCheckbox = document.getElementById("selectAllKrank");
    var rowCheckboxes = document.querySelectorAll('.rowCheckboxKrank');
    rowCheckboxes.forEach(function (checkbox) {
        checkbox.checked = selectAllCheckbox.checked;
    });
}


