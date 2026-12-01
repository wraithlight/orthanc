SET @batch_id = UUID();
SET @operation_id = UUID();
-- TODO: Move to initial data once User table is ready.
SET @technical_user_id = '646271ac-f278-4d91-9274-06e1a2c90bd9';

INSERT INTO MigrationBatch (
  `id`,
  `fromVersion`,
  `toVersion`,
  `endStatus`,
  `createdAtUtc`,
  `updatedAtUtc`,
  `createdById`
)
VALUES (
  @batch_id,
  '0.0.0',
  '1.0.0',
  'SUCCESS',
  NOW(2),
  NOW(2),
  @technical_user_id
);

INSERT INTO Migration(
  `id`,
  `migrationBatchId`,
  `operationId`,
  `version`,
  `migrationFileName`,
  `migrationName`,
  `eventType`,
  `message`,
  `createdAtUtc`
)
VALUES (
  UUID(),
  @batch_id,
  @operation_id,
  '1.0.0',
  'initial-migration.sql',
  'Initial Migration',
  'MIGRATION_END_SUCCESS',
  'INITIAL MIGRATION',
  NOW(2)
);
