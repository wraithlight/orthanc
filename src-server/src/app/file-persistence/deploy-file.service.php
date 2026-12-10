<?php

class DeployFileService extends BaseIOService {

  protected string $filePath;

  public function __construct()
  {
    $envPath = getenv("DATABASE_DEPLOY_FILE_PATH") ?: "/../..";
    $this->filePath = __DIR__ . $envPath . "/database.sql";
  }

  public function getDeploySQL(): string
  {
    $readResult = $this->readText();
    return $readResult;
  }

}
