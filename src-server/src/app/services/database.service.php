<?php

class DatabaseService {

  private PDO $_dbConnection;

  public function __construct() {
    $this->_dbConnection = DbConnection::getInstance();
  }

  public function runSql(
    string $sql
  ): object {
    $originalErrorMode = $this->_dbConnection->getAttribute(
      PDO::ATTR_ERRMODE
    );

    try {
      $this->_dbConnection->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
      );

      $stmt = $this->_dbConnection->prepare($sql);
      $stmt->execute();

      return (object) [
        'isSuccess' => true,
        'message' => 'SQL query executed successfully.'
      ];
    } catch (PDOException $e) {
      return (object) [
        'isSuccess' => false,
        'message' => $e->getMessage()
      ];
    } finally {
      $this->_dbConnection->setAttribute(
        PDO::ATTR_ERRMODE,
        $originalErrorMode
      );
    }
  }
}
