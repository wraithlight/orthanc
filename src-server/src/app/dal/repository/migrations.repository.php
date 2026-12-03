<?php

class MigrationRepository extends BaseRepository {

  public function __construct() {
    parent::__construct(
      DbConnection::getInstance(),
      'migrations',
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

  public function updateMigration(
    string $id,
    MigrationDbo $migration
  ): MigrationDbo {
    return $this->update($id, $migration, ['id']);
  }

  /**
   * @return MigrationDbo[]
   */
  public function listMigrations(): array {
    return $this->list();
  }

}
