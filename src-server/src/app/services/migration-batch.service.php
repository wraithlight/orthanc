<?php

class MigrationBatchService {

  private MigrationBatchRepository $_migrationBatchRepository;

  public function __construct() {
    $this->_migrationBatchRepository = new MigrationBatchRepository();
  }

  public function createMigrationBatch(
    string $fromVersion,
    string $toVersion,
    string $creatorId
  ): MigrationBatchDbo {
    $id = generateGuidV4();
    $migrationBatch = new MigrationBatchDbo(
      $id,
      $fromVersion,
      $toVersion,
      null,
      new DateTime('now', new DateTimeZone('UTC')),
      null,
      $creatorId
    );
    return $this->_migrationBatchRepository->createMigrationBatch($migrationBatch);
  }

  public function getMigrationBatchById(string $id): ?MigrationBatchDbo {
    return $this->_migrationBatchRepository->findMigrationBatchById($id);
  }

  public function getLatestMigrationBatch(): ?MigrationBatchDbo {
    return $this->_migrationBatchRepository->findLatestMigrationBatch();
  }

  public function getLatestMigrationSuccessfulBatch(): ?MigrationBatchDbo {
    return $this->_migrationBatchRepository->findLatestMigrationSuccessfulBatch();
  }

  /**
   * @return MigrationBatchDbo[]
   */
  public function listMigrationBatches(): array {
    return $this->_migrationBatchRepository->listAllMigrationBatch();
  }

  public function markMigrationBatchAsFailed(string $id): MigrationBatchDbo {
    $migrationBatch = $this->_migrationBatchRepository->findMigrationBatchById($id);
    $migrationBatch->endStatus = MigrationBatchEndStatus::FAIL;
    return $this->_migrationBatchRepository->updateMigrationBatch($id, $migrationBatch);
  }

  public function markMigrationBatchAsSucceeded(string $id): MigrationBatchDbo {
    $migrationBatch = $this->_migrationBatchRepository->findMigrationBatchById($id);
    $migrationBatch->endStatus = MigrationBatchEndStatus::SUCCESS;
    return $this->_migrationBatchRepository->updateMigrationBatch($id, $migrationBatch);
  }

  public function markMigrationBatchAsRollbackFailed(string $id): MigrationBatchDbo {
    $migrationBatch = $this->_migrationBatchRepository->findMigrationBatchById($id);
    $migrationBatch->endStatus = MigrationBatchEndStatus::ROLLBACK_FAIL;
    return $this->_migrationBatchRepository->updateMigrationBatch($id, $migrationBatch);
  }

  public function markMigrationBatchAsRollbackSucceeded(string $id): MigrationBatchDbo {
    $migrationBatch = $this->_migrationBatchRepository->findMigrationBatchById($id);
    $migrationBatch->endStatus = MigrationBatchEndStatus::ROLLBACK_SUCCESS;
    return $this->_migrationBatchRepository->updateMigrationBatch($id, $migrationBatch);
  }

}
