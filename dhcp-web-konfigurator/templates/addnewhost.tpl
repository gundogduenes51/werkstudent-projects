<?php $dataobj = $this->getStorageValue('AddHostData');?>
<?php $errors = $this->getStorageValue('hostEntityErrors', array());?>
<?php $formSubmitted = $_SERVER['REQUEST_METHOD'] == 'POST'; ?>

<div class="container mb-5">
    <div class="card container-card" id="newhost">

        <div class="card-body">
            <div class="row">
                <div class="col-3">
                    <h5 class="card-title">Neuen Host Hinzufügen</h5>
                </div>
                <div class="col-9">
                    <div id="serverRanges" style="color: #0038FF">IP-Range (<?php echo $this->getStorageValue('selectedDbTitle')?>): <?php echo $this->showSubnets();?></div>
                </div>
            </div>
            <form name="frmAddHost" id="frmAddHost" method="post" class="gy-2 gx-3 align-items-center">
                <div class="row">
                    <div class="col-3">
                        <label for="inp_dhcp_identifier" class="form-label">DHCP Identifier (MAC-Addresse):</label>
                        <input type="text"
                               class="form-control <?php !$formSubmitted ?: $this->printStorageValue('hostEntityError_mac', 'is-valid'); ?>"
                               aria-describedby="inp_dhcp_identifier_Feedback" required name="dhcp_identifier"
                               id="inp_dhcp_identifier" placeholder="AA:BB:CC:DD:EE:FF"
                               value="<?php echo $dataobj->mac; ?>"/>
                        <?php if(array_key_exists('mac', $errors)) { ?>
                        <div id="inp_dhcp_identifier_Feedback" class="invalid-feedback">
                            <?php echo $errors['mac']; ?>
                        </div>
                        <?php } ?>
                    </div>
                    <div class="col-3">

                        <label for="inp_ipv4_address" class="form-label">IPv4-Addresse:</label>
                        <input type="text"
                               class="form-control <?php !$formSubmitted ?: $this->printStorageValue('hostEntityError_ip', 'is-valid'); ?>"
                               aria-describedby="inp_ipv4_address_Feedback" required name="ipv4_address"
                               id="inp_ipv4_address" placeholder="123.45.67.89" oninput="checkrange(this);"
                               value="<?php echo $dataobj->ip; ?>"/>
                        <?php if(array_key_exists('ip', $errors)) { ?>
                        <div id="inp_ipv4_address_Feedback" class="invalid-feedback">
                            <?php echo $errors['ip']; ?>
                        </div>
                        <?php } ?>
                    </div>
                    <div class="col-3">
                        <label for="inp_hostname" class="form-label">Hostname:</label>
                        <input type="text"
                               class="form-control <?php !$formSubmitted ?: $this->printStorageValue('hostEntityError_hostname', 'is-valid'); ?>"
                               aria-describedby="inp_hostname_Feedback" required name="hostname" id="inp_hostname"
                               placeholder="client-des-grauens" value="<?php echo $dataobj->hostname; ?>">
                        <?php if(array_key_exists('hostname', $errors)) { ?>
                        <div id="inp_hostname_Feedback" class="invalid-feedback">
                            <?php echo $errors['hostname']; ?>
                        </div>
                        <?php } ?>
                    </div>

                    <div class="col-3">
                        <label for="addNewHostSubmit" class="form-label">&nbsp;</label>
                        <button type="submit" name="submitButton" value="AddHostSubmit" id="addNewHostSubmit"
                                class="btn btn-primary">Speichern <i class="bi bi-file-earmark-plus"></i></button>

                    </div>
                </div>

                <input type="hidden" name="action" value="addNewHost"/>
                <input type="hidden" name="page" value="host"/>
                <input type="hidden" name="formName" value="frmAddHost"/>
            </form>
        </div>

    </div>
</div>