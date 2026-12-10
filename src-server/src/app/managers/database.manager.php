<?php

class DatabaseManager
{

  private $databaseService;
  private $deployFileService;
  private $migrationBatchService;

  public function __construct()
  {
    $this->databaseService = new DatabaseService();
    $this->deployFileService = new DeployFileService();
    $this->migrationBatchService = new MigrationBatchService();
  }

  public function deploy(): PostDatabaseDeployResponsePayload
  {
    $result = new PostDatabaseDeployResponsePayload();

    $sql = $this->deployFileService->getDeploySQL();
    $this->databaseService->runSql($sql);
    $latestMigrationBatch = $this->migrationBatchService->getLatestMigrationBatch();

    $result->currentVersion = $latestMigrationBatch ? $latestMigrationBatch->toVersion : null;
    
    return $result;
  }

  // TODO: Move to MigrationManager
  public function migrate(string $targetVersion): PostDatabaseMigrateResponsePayload
  {
    $result = new PostDatabaseMigrateResponsePayload();
    $result->currentVersion = $targetVersion;
    return $result;
  }
}
