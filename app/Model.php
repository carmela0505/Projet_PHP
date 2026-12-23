<?php

abstract class Model
{
    protected $_connexion;

    public $table;
    public $id;

    abstract public function update(int $id, string $nom);
    abstract public function delete(int $id);
    abstract public function insert(string $nom);

   private function loadEnv(): void
{
    $envFile = ROOT . '.env';

    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);

            $key = trim($key);

            if (getenv($key) === false) {
                putenv($key . '=' . trim($value));
            }
        }
    }
}

   public function getConnection()
{
    $this->loadEnv();

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $dbName = getenv('DB_NAME') ?: 'niwa6713_u625238609_sdbm';
    $user = getenv('DB_USER') ?: 'root';
    $password = getenv('DB_PASSWORD');

    if ($password === false) {
        $password = '';
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ];

    // Connexion sécurisée à TiDB Cloud
if (str_ends_with($host, '.tidbcloud.com')) {
    $sslCa = getenv('DB_SSL_CA') ?: '/etc/secrets/isrgrootx1.pem';

    if (PHP_VERSION_ID >= 80500) {
        $options[\Pdo\Mysql::ATTR_SSL_CA] = $sslCa;
        $options[\Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT] = true;
    } else {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }
}

    try {
        $this->_connexion = new PDO(
            "mysql:host=$host;port=$port;dbname=$dbName;charset=utf8mb4",
            $user,
            $password,
            $options
        );

    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        die("Erreur de connexion à la base de données.");
    }
}

    public function getOne()
    {
        $cle_recherchee = "";
        $tab_cles = [];

        foreach ($this->id as $key => $value) {
            $tab_cles[] = $key . "=" . $value;
        }

        $cle_recherchee = implode(" AND ", $tab_cles);

        $sql = "SELECT * FROM " . $this->table . " WHERE " . $cle_recherchee;
        $query = $this->_connexion->prepare($sql);
        $query->execute();

        return $query->fetch();
    }

    public function getAll(string $ordre_tri = "")
    {
        $sql = "SELECT * FROM " . $this->table;

        if ($ordre_tri != "") {
            $sql .= " ORDER BY " . $ordre_tri;
        }

        $query = $this->_connexion->prepare($sql);
        $query->execute();

        return $query->fetchAll();
    }
}