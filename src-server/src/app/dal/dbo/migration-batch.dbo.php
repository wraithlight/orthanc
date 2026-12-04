<?php

class MigrationBatchDbo {
  public string $id;
  public string $fromVersion;
  public string $toVersion;
  public string $endStatus;
  public DateTime $createdAtUtc;
  public ?DateTime $updatedAtUtc;
  public string $createdById;

  public function __construct(
    string $id,
    string $fromVersion,
    string $toVersion,
    string $endStatus,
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
