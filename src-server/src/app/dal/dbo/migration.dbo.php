<?php

class MigrationDbo {
  public string $id;
  public string $version;
  public string $status;
  public string $migrationFromVersion;
  public string $migrationToVersionRequest;
  public string $migrationToVersionActual;
  public string $migrationStartUtc;
  public string $migrationEndUtc;
  public string $migrationMessage;

  public function __construct(
    string $id,
    string $version,
    string $status,
    string $migrationFromVersion,
    string $migrationToVersionRequest,
    string $migrationToVersionActual,
    string $migrationStartUtc,
    string $migrationEndUtc,
    string $migrationMessage
  ) {
    $this->id = $id;
    $this->version = $version;
    $this->status = $status;
    $this->migrationFromVersion = $migrationFromVersion;
    $this->migrationToVersionRequest = $migrationToVersionRequest;
    $this->migrationToVersionActual = $migrationToVersionActual;
    $this->migrationStartUtc = $migrationStartUtc;
    $this->migrationEndUtc = $migrationEndUtc;
    $this->migrationMessage = $migrationMessage;
  }
}
