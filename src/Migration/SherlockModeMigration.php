<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;

/**
 * v1 stored the environment in "sherlock_mode" (DEV/PROD). v2 uses Isotope's
 * own "debug" flag: DEV becomes test mode.
 */
class SherlockModeMigration extends AbstractMigration
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['tl_iso_payment'])) {
            return false;
        }

        $columns = $schemaManager->listTableColumns('tl_iso_payment');

        if (!isset($columns['sherlock_mode'], $columns['debug'])) {
            return false;
        }

        return (int) $this->connection->fetchOne("SELECT COUNT(*) FROM tl_iso_payment WHERE type = 'sherlock' AND sherlock_mode != ''") > 0;
    }

    public function run(): MigrationResult
    {
        $this->connection->executeStatement("UPDATE tl_iso_payment SET debug = 1 WHERE type = 'sherlock' AND sherlock_mode = 'DEV'");
        $this->connection->executeStatement("UPDATE tl_iso_payment SET sherlock_mode = '' WHERE type = 'sherlock'");

        return $this->createResult(true);
    }
}
