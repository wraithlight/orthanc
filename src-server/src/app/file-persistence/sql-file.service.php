<?php

class SQLFileService extends BaseIOService {

  protected string $filePath;
  private string $envPath;

  public function __construct()
  {
    $this->envPath = getenv("DATABASE_MIGRATIONS_FOLDER") ?: "/../../";
  }

  public function getSQLFromFile(
    string $sqlFileName
  ): string
  {
    $this->filePath = __DIR__ . $this->envPath . $sqlFileName;
    $readResult = $this->readText();
    return $readResult;
  }

}
