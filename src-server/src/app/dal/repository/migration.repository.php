<?php

class MigrationRepository extends BaseRepository {

  public function __construct() {
    parent::__construct(
      DbConnection::getInstance(),
      'Migration',
      MigrationDbo::class
    );
  }

  public function createMigration(
    MigrationDbo $migration
  ): MigrationDbo {
    return $this->create($migration);
  }

  public function findMigrationById(
    string $id
  ): ?MigrationDbo {
    return $this->findByIdCore($id);
  }

  /**
   * @return MigrationDbo[]
   */
  public function listMigrationsByBatchId(string $batchId): array {
    return $this->list(['batchId' => $batchId]);
  }

}
