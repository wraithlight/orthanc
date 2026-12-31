<?php

class MigrationManager
{

  private $databaseService;
  private $sqlFileService;
  private $migrationService;
  private $migrationBatchService;

  public function __construct()
  {
    $this->databaseService = new DatabaseService();
    $this->sqlFileService = new SqlFileService();
    $this->migrationService = new MigrationService();
    $this->migrationBatchService = new MigrationBatchService();
  }

  public function migrate(string $targetVersion): PostDatabaseMigrateResponsePayload
  {
    // TODO: Move to const once User table is ready.
    $userId = "646271ac-f278-4d91-9274-06e1a2c90bd9";
    $upwardVersions = [1,2,4,4];          // TODO: Replace with actual upward migration versions
    $successfulDownwardVersions = [];

    /**
     * TODO
     * Instead of checking the latest successful version, simply get the latest version
     * then check its status. If it was successful in any case, continue.
     * If it was not successful return NON-OK response.
     */

    $result = new PostDatabaseMigrateResponsePayload();
    $currentMigrationStatus = $this->migrationBatchService->getLatestMigrationSuccessfulBatch();
    $currentMigrationBatch = $this->migrationBatchService->createMigrationBatch(
      $currentMigrationStatus->toVersion,
      $targetVersion,
      $userId
    );

    $successfulUpwardVersions = $this->applyVersions($upwardVersions, $currentMigrationBatch->id);
    
    $hadUpwardsError = count($successfulUpwardVersions) !== count($upwardVersions);
    if ($hadUpwardsError) {
      $successfulDownwardVersions = $this->applyVersions($successfulUpwardVersions, $currentMigrationBatch->id);
    }

    $hadDownwardsError = count($successfulDownwardVersions) !== count($successfulUpwardVersions);

    if ($hadDownwardsError && $hadUpwardsError) {
      $this->migrationBatchService->markMigrationBatchAsRollbackFailed($currentMigrationBatch->id);
    }

    if ($hadDownwardsError && !$hadUpwardsError) {
      $this->migrationBatchService->markMigrationBatchAsFailed($currentMigrationBatch->id);
    }

    if (!$hadDownwardsError && $hadUpwardsError) {
      $this->migrationBatchService->markMigrationBatchAsRollbackSucceeded($currentMigrationBatch->id);
    }

    if (!$hadDownwardsError && !$hadUpwardsError) {
      $this->migrationBatchService->markMigrationBatchAsSucceeded($currentMigrationBatch->id);
    }

    $result->currentVersion = $targetVersion;
    return $result;
  }

  /**
   * @param string[] $versions
   * @param string $currentMigrationBatchId
   * @return string[]
   */
  private function applyVersions(
    array $versions,
    string $currentMigrationBatchId
  ): array {
    $successfulVersions = [];
    foreach ($versions as $version) {
      $operationId = generateGuidV4();
      $filename = '';
      $migrationSql = $this->sqlFileService->getSQLFromFile($filename);
      $this->migrationService->createMigrationStart(
        $currentMigrationBatchId,
        $operationId,
        $version,
        $filename,
        $filename
      );
      $migrationResult = $this->databaseService->runSql($migrationSql);
      if (!$migrationResult->isSucceess) {
        $this->migrationService->createMigrationEndFail(
          $currentMigrationBatchId,
          $operationId,
          $version,
          $filename,
          $filename
        );
        break;
      }

      array_unshift($successfulVersions, $version);
      $this->migrationService->createMigrationEndSuccess(
        $currentMigrationBatchId,
        $operationId,
        $version,
        $filename,
        $filename
      );
    }
    return $successfulVersions;
  }
}
