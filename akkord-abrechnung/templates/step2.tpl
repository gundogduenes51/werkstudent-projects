<form name="frmStep2" id="frmStep2" method="post" action="">

    <input type="checkbox" id="checkboxOffen" name="checkboxOffen" onclick="toggleConfirmButton()" style="margin-bottom: 15px">
    <label for="checkboxOffen" style="cursor: pointer;"><strong>Ich bin mir sicher, dass es keine offene Buchungen mehr gibt</strong> </label>


    <div style="text-align: center">
        <button type="submit" name="submitButton" value="step2Done" id="step2Done" class="btn btn-success single-click" disabled>
            Bestätigen
        </button>
    </div>


    <input type="hidden" name="formName" value="frmStep2">
    <input type="hidden" name="action" value="step3">
</form>
<script type="text/javascript">
    function toggleConfirmButton() {
        var checkbox = document.getElementById("checkboxOffen");
        var confirmButton = document.getElementById("step2Done");
        var retryButton = document.getElementById("retryButton");


        if (checkbox.checked) {
            confirmButton.disabled = false; // Enable the button
            retryButton.style.display = "none";
        } else {
            confirmButton.disabled = true; // Disable the button
            retryButton.style.display = "true";
        }
    }

    function cancelConfirmation() {
        document.querySelector('.alert').style.display = 'none';
    }
    function retryScript() {
        // Reload the page and re-run the process
        window.location.reload();  // This will reload the page and re-execute the process
    }


</script>