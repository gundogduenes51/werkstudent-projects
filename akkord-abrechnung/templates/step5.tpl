

<form name="frmStep5" id="frmStep5" method="post" action="" enctype="multipart/form-data">
    <div style="display: flex; align-items: center; margin-bottom: 10px;">
        <label for="checkboxMonat" style="cursor: pointer;">
            <strong>Ich will den Monat abschließen und bin mir sicher.</strong>
        </label>
        <input type="checkbox" id="checkboxMonat" name="checkboxMonat" onclick="toggleMonatButton()" style="margin-left: 10px;">
    </div>

    <div class="col" style="text-align: center">
        <button type="submit" name="submitButton" value="step5Done" id="step5Done" class="btn btn-success single-click" disabled>
            Monat Abschließen
        </button>
    </div>


    <input type="hidden" name="formName" value="frmStep5">
    <input type="hidden" name="action" value="step6">


</form>
<script type="text/javascript">
    function toggleMonatButton() {
        let checkbox = document.getElementById("checkboxMonat");
        let button = document.getElementById("step5Done");

        button.disabled = !checkbox.checked;
    }

    function cancelConfirmation() {
        document.querySelector('.alert')?.remove();
    }
</script>