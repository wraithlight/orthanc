ALTER TABLE `Migration`
ADD CONSTRAINT `FK_Migration_MigrationBatch` FOREIGN KEY (`migrationBatchId`) REFERENCES `MigrationBatch`(`id`);
