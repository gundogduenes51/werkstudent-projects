<?php $dataobj = $this->getStorageValue('hostsToDelete'); ?>
<div class="container">
    <div class="alert alert-warning" role="alert">
    <h2>Löschung Bestätigen</h2>
    <?php if (!empty($dataobj)): ?>
        <form name="frmDeleteHost" id="frmDeleteHost" method="post" action="">
        <?php foreach ($dataobj as $host): ?>
        <div class="container">
            <div class="row">
                <div class="col">
                    DHCP Identifier (MAC-Adresse):
                </div>
                <div class="col">
                    <strong><?php echo $host->mac ?></strong>
                </div>
            </div>
            <div class="row">
                <div class="col">
                    IPv4-Addresse:
                </div>
                <div class="col">
                    <strong><?php echo $host->ip ?></strong>
                </div>
            </div>
            <div class="row">
                <div class="col">
                    Hostname:
                </div>
                <div class="col">
                    <strong><?php echo $host->hostname ?></strong>
                </div>
            </div>
            <div class="row" style="margin-top: 10px">
                <div class="col">
                    <button type="submit" name="submitButton" value="DeleteSubmit" id="DeleteSubmit" class="btn btn-danger">
                        Bestätigen
                    </button>
                </div>
                <div class="col">
                    <button type="submit" name="submitButton" value="CancelSubmit" id="CancelSubmit" class="btn btn-secondary">
                        Abbrechen
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <input type="hidden" name="formName" value="frmDeleteHost">
        <input type="hidden" name="action" value="delete">
        <?php foreach ($dataobj as $rowId): ?>
        <input type="hidden" name="delete_row[]" value="<?php echo $rowId->id ?>">
        <?php endforeach; ?>
    </form>
    </div>
    <?php else: ?>
    <p>Keine Hosts zum Löschen ausgewählt.</p>
    <?php endif; ?>
</div>


