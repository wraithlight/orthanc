CREATE TABLE MigrationBatch (
  `id` CHAR(36) NOT NULL,
  `fromVersion` CHAR(11),
  `toVersion` CHAR(11),
  `endStatus` ENUM (
    'SUCCESS',
    'FAIL',
    'ROLLBACK_SUCCESS',
    'ROLLBACK_FAIL'
  ) NULL,
  `createdAtUtc` DATETIME(2),
  `updatedAtUtc` DATETIME(2),
  `createdById` CHAR(36),
  PRIMARY KEY (id)
);
