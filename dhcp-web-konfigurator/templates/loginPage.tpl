<?php $errors = $this->getStorageValue('loginErrors'); ?>
<form class="form-signin" action="" method="post">
    <h1 class="h3 mb-3 font-weight-normal">Login DHCP Konfiguration</h1>

    <?php if (strtolower((string)getenv('APP_ENV') ?: 'demo') === 'demo'): ?>
    <div class="alert alert-info py-2 small">Demo-Modus mit fiktiven Daten<br>Login: <b>adm</b> / <b>demo</b></div>
    <?php endif; ?>

    <?php if (count($errors) > 0) { ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach ($errors as $text) {
            echo $text . "<br/>";
        } ?>
    </div>
    <?php } ?>
    <label for="inputLogin" class="sr-only">Kürzel</label>
    <input type="text" name="inputLogin" id="inputLogin" class="form-control" placeholder="Benutzername" required
           autofocus autocomplete="no"/>
    <label for="inputPassword" class="sr-only">Passwort</label>
    <input type="password" name="inputPassword" id="inputPassword" class="form-control" placeholder="Passwort" required
           autocomplete="no"/>
    <input type="submit" name="send" value="Anmelden" class="btn btn-lg btn-primary btn-block"/>
    <input type="hidden" name="page" value="login"/>
    <input type="hidden" name="action" value="login"/>

    <p class="mt-5 mb-3 text-muted">&copy;<?php echo date('Y'); ?> Portfolio-Demo</p>
</form>
