<?php

class MigrationService {

  private MigrationRepository $_migrationRepository;

  public function __construct() {
    $this->_migrationRepository = new MigrationRepository();
  }

  public function createMigrationStart(
    string $batchId,
    string $operationId,
    string $version,
    string $fileName,
    string $name
  ): MigrationDbo {
    return $this->createMigrationCore(
      $batchId,
      $operationId,
      $version,
      $fileName,
      $name,
      MigrationEventType::MIGRATION_START
    );
  }

  public function createMigrationEndSuccess(
    string $batchId,
    string $operationId,
    string $version,
    string $fileName,
    string $name,
    string $message = ''
  ): MigrationDbo {
    return $this->createMigrationCore(
      $batchId,
      $operationId,
      $version,
      $fileName,
      $name,
      MigrationEventType::MIGRATION_END_SUCCESS,
      $message
    );
  }

  public function createMigrationEndFail(
    string $batchId,
    string $operationId,
    string $version,
    string $fileName,
    string $name,
    string $message = ''
  ): MigrationDbo {
    return $this->createMigrationCore(
      $batchId,
      $operationId,
      $version,
      $fileName,
      $name,
      MigrationEventType::MIGRATION_END_FAIL,
      $message
    );
  }

  public function getMigrationById(string $id): ?MigrationDbo {
    return $this->_migrationRepository->findMigrationById($id);
  }

  /**
   * @return MigrationDbo[]
   */
  public function getAllMigrationByBatchId(string $batchId): array {
    return $this->_migrationRepository->listMigrationsByBatchId($batchId);
  }

  private function createMigrationCore(
    string $batchId,
    string $operationId,
    string $version,
    string $fileName,
    string $name,
    MigrationEventType $eventType,
    string $message = ''
  ): MigrationDbo {
    $id = generateGuidV4();
    $dbo = new MigrationDbo(
      $id,
      $batchId,
      $operationId,
      $version,
      $fileName,
      $name,
      $message,
      $eventType,
      new DateTime('now', new DateTimeZone('UTC'))
    );
    return $this->_migrationRepository->createMigration($dbo);
  }

}
