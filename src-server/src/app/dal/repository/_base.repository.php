<?php

abstract class BaseRepository
{
  protected PDO $_dbConnection;
  protected string $_tableName;
  protected string $_className;

  public function __construct(
    PDO $connection,
    string $tableName,
    string $className
  ) {
    $this->_dbConnection = $connection;
    $this->_tableName = $tableName;
    $this->_className = $className;
  }

  protected function findByIdCore(
    string $id,
  ): ?object {
    $tableName = $this->_tableName;
    $query = "SELECT * FROM $tableName WHERE id = '$id'";
    $stmt = $this->_dbConnection->query($query);
    $stmt->setFetchMode(PDO::FETCH_CLASS, $this->_className);
    return $stmt->fetch();
  }

  public function find(
    array $filters = [],
    array $orderBy = [],
    int $limit = 1
  ): ?object {
    $tableName = $this->_tableName;
    $query = "SELECT * FROM $tableName";

    $conditions = [];
    foreach ($filters as $column => $value) {
      $conditions[] = "$column = :$column";
    }

    if ($conditions) {
      $query .= ' WHERE ' . implode(' AND ', $conditions);
    }

    if ($orderBy) {
      $orderParts = [];
      foreach ($orderBy as $column => $direction) {
        $orderParts[] = "$column $direction";
      }
      $query .= ' ORDER BY ' . implode(', ', $orderParts);
    }

    if ($limit) {
      $query .= " LIMIT $limit";
    }

    $stmt = $this->_dbConnection->prepare($query);
    foreach ($filters as $column => $value) {
      $stmt->bindValue(":$column", $value);
    }
    $stmt->execute();
    $stmt->setFetchMode(PDO::FETCH_CLASS, $this->_className);
    return $stmt->fetch();
  }

  protected function list(array $filters = []): array {
    $tableName = $this->_tableName;
    $query = "SELECT * FROM $tableName";

    $conditions = [];
    foreach ($filters as $column => $value) {
      $conditions[] = "$column = :$column";
    }

    if ($conditions) {
      $query .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $stmt = $this->_dbConnection->prepare($query);

    foreach ($filters as $column => $value) {
      $stmt->bindValue(":$column", $value);
    }

    $stmt->execute();
    $stmt->setFetchMode(PDO::FETCH_CLASS, $this->_className);

    return $stmt->fetchAll();
  }

  protected function create(
    object $object,
    array $ignoreProperties = []
  ): object {
    $tableName = $this->_tableName;
    $createData = $this->buildCreateQuery($object, $ignoreProperties);
    $query = "INSERT INTO $tableName " . $createData['query'];
    $stmt = $this->_dbConnection->prepare($query);
    $stmt->execute($createData['params']);
    return $this->findByIdCore($object->id);
  }

  protected function update(
    string $id,
    object $object,
    array $ignoreProperties = []
  ): object {
    $tableName = $this->_tableName;
    $updateData = $this->buildUpdateQuery($object, $ignoreProperties);
    $query = "UPDATE $tableName " . $updateData['query'] . " WHERE id = '$id'";
    $stmt = $this->_dbConnection->prepare($query);
    $stmt->execute($updateData['params']);
    return $this->findByIdCore($id);
  }

  private function buildCreateQuery(
    object $object,
    array $ignoreProperties = []
  ) {
    $reflection = new ReflectionClass($object);
    $properties = $reflection->getProperties();

    $columns = [];
    $params = [];

    foreach ($properties as $property) {
      $propertyName = $property->getName();

      if (in_array($propertyName, $ignoreProperties, true)) {
        continue;
      }

      $property->setAccessible(true);
      $value = $property->getValue($object);

      $columns[] = $propertyName;
      $params[$propertyName] = $value;
    }

    return [
      'query' => '(' . implode(', ', $columns) . ') VALUES (:' . implode(', :', $columns) . ')',
      'params' => $params
    ];
  }

  private function buildUpdateQuery(
    object $object,
    array $ignoreProperties = []
  ) {
    $reflection = new ReflectionClass($object);
    $properties = $reflection->getProperties();

    $setParts = [];
    $params = [];

    foreach ($properties as $property) {
      $propertyName = $property->getName();

      if (in_array($propertyName, $ignoreProperties, true)) {
        continue;
      }

      $property->setAccessible(true);
      $value = $property->getValue($object);

      $setParts[] = "$propertyName = :$propertyName";
      $params[$propertyName] = $value;
    }
    return [
      'query' => 'SET ' . implode(', ', $setParts),
      'params' => $params
    ];
  }

}
