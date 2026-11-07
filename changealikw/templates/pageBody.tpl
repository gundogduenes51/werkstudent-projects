<div style="height: 200px; width: 100%;border: thin solid red; align-items: center">
    <div class="container mt-3" >
        <form class="row gy-2 gx-3 align-items-center" method="post" name="frmFindLifKw">
            <div class="col-auto">
                <label for="inp_lifn" class="form-label">LIFN:</label>
                <input type="text" class="form-control" id="inp_lifn" name="lifn" placeholder="93000"
                       value="<?php echo $dataobj->lifn; ?>">
            </div>

            <div class="col-auto">
                <label for="inp_kw" class="form-label">KW:</label>
                <input type="text" class="form-control" id="inp_kw" name="kw" placeholder="99"
                       value="<?php echo $dataobj->kw; ?>">
            </div>

            <div class="col-auto">
                <div class="form-check" style="margin-top: 32px; margin-right: 10px">
                    <input class="form-check-input" type="checkbox" id="scales" name="scales">
                    <label class="form-check-label" for="scales">AA</label>
                </div>
            </div>
            <div class="col-auto">
                <div class="form-check" style="margin-top: 32px; margin-right: 10px">
                    <input class="form-check-input" type="checkbox" id="scales" name="scales">
                    <label class="form-check-label" for="scales">DL</label>
                </div>
            </div>
            <div class="col-auto">
                <div class="form-check" style="margin-top: 32px; margin-right: 10px">
                    <input class="form-check-input" type="checkbox" id="scales" name="scales">
                    <label class="form-check-label" for="scales">ES</label>
                </div>
            </div>
            <div class="col-auto">
                <div class="form-check" style="margin-top: 32px; margin-right: 10px">
                    <input class="form-check-input" type="checkbox" id="scales" name="scales">
                    <label class="form-check-label" for="scales">GH</label>
                </div>
            </div>
            <div class="col-auto">
                <div class="form-check" style="margin-top: 32px; margin-right: 10px">
                    <input class="form-check-input" type="checkbox" id="scales" name="scales">
                    <label class="form-check-label" for="scales">LB</label>
                </div>
            </div>
            <div class="col-auto">
                <div class="form-check" style="margin-top: 32px; margin-right: 10px">
                    <input class="form-check-input" type="checkbox" id="scales" name="scales">
                    <label class="form-check-label" for="scales">QM</label>
                </div>
            </div>
            <div class="col-auto">
                <div class="form-check" style="margin-top: 32px; margin-right: 10px">
                    <input class="form-check-input" type="checkbox" id="scales" name="scales">
                    <label class="form-check-label" for="scales">XX</label>
                </div>
            </div>
            <div class="col-auto">
                <label for="newSearch" class="form-label" style="margin-top: 32px">&nbsp;</label>
                <button type="submit" name="submitButton" value="NewSearch" id="newSearch"
                        class="btn btn-primary">Prüfen </button>

            </div>
        </form>
    </div>


</div>



<div style="margin-top: 500px">
Lifn[ @LIFN  ]  zu sperrende KWs [ @KW  ] AA[x] DL[ ] ES[x] GH[ ] LB[x] QM[ ] XX[x] [prüfen]

        []                        []        []    []     []    []    []    []    []   []
</div>