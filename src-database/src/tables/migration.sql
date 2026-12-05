CREATE TABLE Migration (
  `id` CHAR(36) NOT NULL,
  `migrationBatchId` CHAR(36) NOT NULL,
  `operationId` CHAR(36) NOT NULL,
  `version` CHAR(11),
  `migrationFileName` VARCHAR(255),
  `migrationName` VARCHAR(255),
  `eventType` ENUM (
    'MIGRATION_START',
    'MIGRATION_END_SUCCESS',
    'MIGRATION_END_FAIL'
  ) NOT NULL,
  `message` TEXT,
  `createdAtUtc` DATETIME(2),
  PRIMARY KEY (id)
);
