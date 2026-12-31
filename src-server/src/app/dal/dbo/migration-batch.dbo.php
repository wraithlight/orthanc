<?php

enum MigrationBatchEndStatus: string {
  case SUCCESS = 'SUCCESS';
  case FAIL = 'FAIL';
  case ROLLBACK_SUCCESS = 'ROLLBACK_SUCCESS';
  case ROLLBACK_FAIL = 'ROLLBACK_FAIL';
}

class MigrationBatchDbo {
  public string $id;
  public string $fromVersion;
  public string $toVersion;
  public ?MigrationBatchEndStatus $endStatus;
  public DateTime $createdAtUtc;
  public ?DateTime $updatedAtUtc;
  public string $createdById;

  public function __construct(
    string $id,
    string $fromVersion,
    string $toVersion,
    ?MigrationBatchEndStatus $endStatus,
    DateTime $createdAtUtc,
    ?DateTime $updatedAtUtc,
    string $createdById,
  ) {
    $this->id = $id;
    $this->fromVersion = $fromVersion;
    $this->toVersion = $toVersion;
    $this->endStatus = $endStatus;
    $this->createdAtUtc = $createdAtUtc;
    $this->updatedAtUtc = $updatedAtUtc;
    $this->createdById = $createdById;
  }
}
