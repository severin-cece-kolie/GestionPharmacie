<?php


class Database
{

        private $serverName = 'localhost\SQLEXPRESS';
        private $database = 'GestionPharmacie';

        private $username = 'Diddy';
        private $password = 'Diddy1234';


        public function getConnection()
        {
                try {
                        if (!in_array('sqlsrv', PDO::getAvailableDrivers(), true)) {
                                throw new RuntimeException("Le pilote PDO SQL Server (pdo_sqlsrv) n'est pas active.");
                        }

                        $dsn = "sqlsrv:Server={$this->serverName};Database={$this->database};TrustServerCertificate=true";

                        if ($this->username === null || $this->username === '') {
                                $conn = new PDO($dsn);
                        } else {
                                $conn = new PDO($dsn, $this->username, $this->password);
                        }

                        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                        $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                        return $conn;
                } catch (RuntimeException $exception) {
                        throw $exception;
                } catch (Throwable $exception) {
                        throw new RuntimeException("Connexion SQL Server impossible. Verifiez config/database.php, SQL Server et la base GestionPharmacie.");
                }
        }
}
