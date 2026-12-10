<?php

class MigrationBatchRepository extends BaseRepository {

  public function __construct() {
    parent::__construct(
      DbConnection::getInstance(),
      'MigrationBatch',
      MigrationBatchDbo::class
    );
  }

  public function createMigrationBatch(
    MigrationBatchDbo $dbo
  ): MigrationBatchDbo {
    return $this->create($dbo);
  }

  public function findMigrationBatchById(
    string $id
  ): ?MigrationBatchDbo {
    return $this->findByIdCore($id);
  }

  public function findLatestMigrationBatch(): ?MigrationBatchDbo {
    return $this->find(['endStatus' => null], ['createdAt' => 'DESC']);
  }

  /**
   * @return : MigrationBatchDbo[]
   */
  public function listAllMigrationBatch(): array {
    return $this->list();
  }

  public function updateMigrationBatch(
    string $id,
    MigrationBatchDbo $dbo
  ): MigrationBatchDbo {
    return $this->update($id, $dbo, ['id']);
  }

};
