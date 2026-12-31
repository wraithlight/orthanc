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
    $sql = $this->deployFileService->getDeploySQL();
    $this->databaseService->runSql($sql);
    $latestMigrationBatch = $this->migrationBatchService->getLatestMigrationBatch();

    return PostDatabaseDeployResponsePayload::withPayload($latestMigrationBatch ? $latestMigrationBatch->toVersion : null);
  }

  // TODO: Move to MigrationManager
  public function migrate(string $targetVersion): PostDatabaseMigrateResponsePayload
  {
    return PostDatabaseMigrateResponsePayload::withPayload($targetVersion);
  }
}
