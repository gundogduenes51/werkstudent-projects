<?php


class SshHelper {

    static private $ssh_connection = null;

    /**
     * Demo-Betrieb: keine echten SSH-Verbindungen. Alle Server liegen im selben
     * Docker-Netz bzw. in derselben Datenbank, Dateiuebertragungen werden simuliert.
     */
    static function isDemo(): bool {
        return defined('ENVIRONMENT') && ENVIRONMENT === 'demo';
    }

    static function connect($host, $user, $passfile_or_password, $port = 22, $methods = array()) {
        if (self::isDemo()) {
            AbrLogger::info("SSH (demo): connect to {$host} simuliert");
            self::$ssh_connection = 'demo';
            return true;
        }
        if(!function_exists('ssh2_connect')){
            die('ssh2_connect() not found');
        }

        if (file_exists($passfile_or_password)) {
            $pw = trim(file_get_contents($passfile_or_password));
        } else {
            $pw = $passfile_or_password;
        }

        if (empty($methods)) {
//            $methods = array(
//                'kex' => 'diffie-hellman-group1-sha1',
//                #'kex' => 'diffie-hellman-group-exchange-sha256',
//                'client_to_server' => array(
//                    'crypt' => '3des-cbc',
//                    'comp' => 'none'
//                ),
//                'server_to_client' => array(
//                    'crypt' => 'aes256-cbc,aes192-cbc,aes128-cbc',
//                    'comp' => 'none'
//                )
//            );
            $methods = array(
                'kex' => 'diffie-hellman-group14-sha1',
                'hostkey' => 'ssh-rsa',
                'client_to_server' => array(
                    'crypt' => 'aes256-ctr',
                    'comp' => 'none'
                ),
                'server_to_client' => array(
                    'crypt' => 'aes256-ctr',
                    'comp' => 'none'
                ),
            );
        }

            try {
            self::$ssh_connection = ssh2_connect($host, $port, $methods);
                if (!self::$ssh_connection) {
                    throw new Exception("Unable to connect to the SSH server.");
                }

            $ok = ssh2_auth_password(self::$ssh_connection, $user, $pw);

                if (!$ok) {
                    throw new Exception("SSH authentication failed.");
                }
                return self::$ssh_connection;
        } catch (Exception $e) {
            echo "error connecting to SSH" . $e->getMessage();
            return false;
        }
    }

    // Function to execute a command on the remote server via SSH
    static function executeSSHCommand($host, $command) {
        // todo: check variable $host

        if (self::isDemo()) {
            AbrLogger::info("SSH (demo): command simuliert: " . $command);
            return '';
        }
        try {
            if (!self::$ssh_connection) {
                throw new Exception("No SSH connection established.");
            }

            $stream = ssh2_exec(self::$ssh_connection, $command);

            if ($stream === false) {
                throw new Exception("Failed to execute the command.");
            }

            stream_set_blocking($stream, true);

            $output = stream_get_contents($stream);

            fclose($stream);

            return $output;
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    static function getUploadedFileName($uploadsDir = '/var/www/uploads/')
    {
//        if ([ENVIRONMENT] == 'TEST'){
//            $uploadsDir = '/var/www/uploads/';
//        }
        // Get the files in the uploads directory
        $files = scandir($uploadsDir);

        // Remove . and .. from the array (directories)
        $files = array_diff($files, array('.', '..'));

        // If there is at least one file in the directory
        if (count($files) > 0) {
            // Return the first file in the uploads directory
            return  $uploadsDir . reset($files);
        } else {
            // If no files are found, return an error message
            return ['error' => 'No files found.'];
        }
    }
    static  function ssh_download_file($source, $target)
    {

    }
    static function ssh_upload_file ($filename, $target_dir){
        if (self::isDemo()) {
            AbrLogger::info("SSH (demo): Upload von " . basename($filename) . " nach {$target_dir} simuliert");
            return file_exists($filename);
        }
        if(!function_exists('ssh2_connect')){
            die('ssh2_connect() not found');
        }
//        var_dump($filename);;

        // Check if the file exists locally
        if (!file_exists($filename)) {
//            die (PHP_EOL . __FILE__ . '@' . __FUNCTION__ . ':' . __LINE__ . ': File ' . $filename . ' not found' . PHP_EOL);
//            return false;  // If the file doesn't exist, return false
            $filename = SshHelper::getUploadedFileName();
//            var_dump($filename);;
//            echo "Aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa";
        }

//        echo self::$ssh_connection;;
        $ok = ssh2_scp_send(self::$ssh_connection, $filename, $target_dir, 0777);
//        var_dump($ok);
        if ($ok === false) {
            echo "File upload failed!" . PHP_EOL;
            return false;
        }else{
//            echo "File uploaded successfully to $target_dir" . PHP_EOL;
            return true;
        }


    }

    static function disconnect() {
        if (self::$ssh_connection && !self::isDemo()) {
            ssh2_disconnect(self::$ssh_connection);
        }
        self::$ssh_connection = null;
    }

}
