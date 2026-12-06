<?php

enum MigrationEventType: string {
  case MIGRATION_START = 'MIGRATION_START';
  case MIGRATION_END_SUCCESS = 'MIGRATION_END_SUCCESS';
  case MIGRATION_END_FAIL = 'MIGRATION_END_FAIL';
}

class MigrationDbo {
  public string $id;
  public string $migrationBatchId;
  public string $operationId;
  public string $version;
  public string $migrationFileName;
  public string $migrationName;
  public string $message;
  public MigrationEventType $eventType;
  public DateTime $createdAtUtc;


  public function __construct(
    string $id,
    string $migrationBatchId,
    string $operationId,
    string $version,
    string $migrationFileName,
    string $migrationName,
    string $message,
    MigrationEventType $eventType,
    DateTime $createdAtUtc
  ) {
    $this->id = $id;
    $this->migrationBatchId = $migrationBatchId;
    $this->operationId = $operationId;
    $this->version = $version;
    $this->migrationFileName = $migrationFileName;
    $this->migrationName = $migrationName;
    $this->message = $message;
    $this->eventType = $eventType;
    $this->createdAtUtc = $createdAtUtc;
  }
}
