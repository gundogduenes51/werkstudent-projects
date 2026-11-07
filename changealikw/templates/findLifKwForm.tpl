<?php
// Die Daten werden vom Controller nach findLifKw ausgefüllt
$kw_data = $this->getStorageValue('kw_data', []); // KW list: [['ali_kw' => 'AA', 'count' => 10], ...]
$lifn = $this->getStorageValue('lifn');

if ($this->getStorageValue('updateResult')) {
$updateResult = $this->getStorageValue('updateResult');
}

$lifnError = $this->getStorageValue('error');
$updateError = $this->getStorageValue('update_error');
?>
<div style="width: 100%; text-align: center; margin-bottom: 20px;">
    <h3 style="font-size: 1.2rem; font-weight: 500; color: #333;">
        Diese Seite ermöglicht das Aktualisieren der ALI‑KW‑Werte eines Lieferanten.
    </h3>
</div>
<div style="height: 200px; width: 100%; align-items: center">
    <div class="container mt-3" >
        <form class="row gy-2 gx-3 align-items-center justify-content-center" method="post" name="frmFindLifKw" >
            <div class="col-auto" >
                <label for="inp_lifn" class="form-label">
                <?php
                    if(!empty($lifnError)){
                        echo "<a style='color: red;'>" . $lifnError . "</a>";
                    }else{
                    echo "LIFN:";
                    }
                ?>
                </label>
                <input type="text" class="form-control" id="inp_lifn" name="lifn" placeholder="90000" minlength="5"
                       value="<?php $this->printStorageValue('lifn'); ?>" required>
            </div>

            <div class="col-auto">
                <label for="newSearch" class="form-label" style="margin-top: 32px">&nbsp;</label>
                <button type="submit" name="submitButton" value="NewSearch" id="newSearch"
                        class="btn btn-primary single-click">Suchen </button>
            </div>

            <input type="hidden" name="action" value="findLifKw"/>
            <input type="hidden" name="formName" value="frmFindLifKw"/>
        </form>



        <?php if (!empty($updateResult)): ?>
        <div style="width: 100%; text-align: center; margin-top: 40px;">
            <div class="alert alert-info" role="alert" style="display: inline-block; font-size: 1.2rem; font-weight: 500;">
                <strong><?php echo htmlspecialchars($updateResult); ?></strong>
            </div>
        </div>
        <?php elseif (($total_count ?? 0) > 0 && !empty($lifn) && $this->getStorageValue('action') == 'findLifKw') : ?>
        <div style="width: 100%; text-align: center; margin-top: 40px;">
            <div class="alert alert-success" role="alert" style="display: inline-block; font-size: 1.2rem; font-weight: 500;">
                **<?php echo $total_count; ?>** Stück KW gefunden.
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

