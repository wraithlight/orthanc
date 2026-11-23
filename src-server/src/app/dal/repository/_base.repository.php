<?php

abstract class BaseRepository
{
  protected PDO $_dbConnection;
  protected string $_tableName;

  public function __construct(
    PDO $connection,
    string $tableName
  ) {
    $this->_dbConnection = $connection;
    $this->_tableName = $tableName;
  }

  protected function buildCreateQuery(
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

  protected function buildUpdateQuery(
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
