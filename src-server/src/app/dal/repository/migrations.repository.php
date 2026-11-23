<?php

class MigrationRepository extends BaseRepository {

  public function __construct() {
    parent::__construct(DbConnection::getInstance(), 'migrations');
  }

  public function createMigration(
    MigrationDbo $migration
  ): MigrationDbo {
    $tableName = $this->_tableName;
    $ignoreProperties = [];
    $createData = $this->buildCreateQuery($migration, $ignoreProperties);
    $query = "INSERT INTO $tableName " . $createData['query'];
    $stmt = $this->_dbConnection->prepare($query);
    $stmt->execute($createData['params']);
    return $this->findByIdCore($migration->id);
  }

  public function findById(
    string $id
  ): ?MigrationDbo {
    return $this->findByIdCore($id);
  }

  public function updateMigration(
    string $id,
    MigrationDbo $migration
  ): MigrationDbo {
    $tableName = $this->_tableName;
    $ignoreProperties = [
      'id',
    ];
    $updateData = $this->buildUpdateQuery($migration, $ignoreProperties);
    $query = "UPDATE $tableName " . $updateData['query'] . " WHERE id = '$id'";
    $stmt = $this->_dbConnection->prepare($query);
    $stmt->execute($updateData['params']);
    return $this->findByIdCore($id);
  }

  /**
   * @return MigrationDbo[]
   */
  public function listMigrations(): array {
    $tableName = $this->_tableName;
    $query = "SELECT * FROM $tableName";
    $stmt = $this->_dbConnection->query($query);
    $stmt->setFetchMode(PDO::FETCH_CLASS, MigrationDbo::class);
    return $stmt->fetchAll();
  }

  private function findByIdCore(string$id): ?MigrationDbo {
    $tableName = $this->_tableName;
    $query = "SELECT * FROM $tableName WHERE id = '$id'";
    $stmt = $this->_dbConnection->query($query);
    $stmt->setFetchMode(PDO::FETCH_CLASS, MigrationDbo::class);
    return $stmt->fetch();
  }

}
