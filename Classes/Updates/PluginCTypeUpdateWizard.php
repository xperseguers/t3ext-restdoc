<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 CMS project.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with TYPO3 source code.
 *
 * The TYPO3 project - inspiring people to share!
 */

namespace Causal\Restdoc\Updates;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Install\Attribute\UpgradeWizard;
use TYPO3\CMS\Install\Updates\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Install\Updates\UpgradeWizardInterface;

/**
 * Migrates the plugin (content element "General Plugin" with list_type = "restdoc_pi1") to the dedicated content type
 * "restdoc_pi1" (mandatory in TYPO3 v14, which does not know "list_type" anymore) and adapts the permissions of the
 * backend groups accordingly.
 */
#[UpgradeWizard('restdocPluginCType')]
final class PluginCTypeUpdateWizard implements UpgradeWizardInterface
{
    private const CTYPE = 'restdoc_pi1';

    public function __construct(private readonly ConnectionPool $connectionPool) {}

    public function getTitle(): string
    {
        return '[EXT:restdoc] Migrate plugin to dedicated CType';
    }

    public function getDescription(): string
    {
        return 'This update wizard migrates the Sphinx Documentation Viewer plugins to the dedicated CType "'
            . self::CTYPE . '" and adapts be_groups permissions accordingly.';
    }

    public function updateNecessary(): bool
    {
        return $this->countPlugins() > 0 || $this->findGroups() !== [];
    }

    public function executeUpdate(): bool
    {
        $this->migrateContentElements();
        $this->migrateBackendGroupPermissions();

        return true;
    }

    /**
     * @return string[]
     */
    public function getPrerequisites(): array
    {
        return [
            DatabaseUpdatedPrerequisite::class,
        ];
    }

    /**
     * The field "list_type" does not exist anymore in the schema of TYPO3 v14, but the column of an upgraded
     * database remains as long as it has not been removed (e.g. with the Database Analyzer).
     */
    private function hasListTypeColumn(): bool
    {
        $schemaManager = $this->connectionPool->getConnectionForTable('tt_content')->createSchemaManager();

        return $schemaManager->introspectTable('tt_content')->hasColumn('list_type');
    }

    private function countPlugins(): int
    {
        if (!$this->hasListTypeColumn()) {
            return 0;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $queryBuilder->getRestrictions()->removeAll();

        return (int)$queryBuilder
            ->count('*')
            ->from('tt_content')
            ->where(
                $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter('list')),
                $queryBuilder->expr()->eq('list_type', $queryBuilder->createNamedParameter(self::CTYPE)),
            )
            ->executeQuery()
            ->fetchOne();
    }

    private function migrateContentElements(): void
    {
        if (!$this->hasListTypeColumn()) {
            return;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tt_content');
        $queryBuilder->getRestrictions()->removeAll();

        // Every record is migrated: deleted, hidden or versioned (workspaces) ones as well
        $queryBuilder
            ->update('tt_content')
            ->set('CType', self::CTYPE)
            ->set('list_type', '')
            ->set('tstamp', (int)($GLOBALS['EXEC_TIME'] ?? time()))
            ->where(
                $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter('list')),
                $queryBuilder->expr()->eq('list_type', $queryBuilder->createNamedParameter(self::CTYPE)),
            )
            ->executeStatement();
    }

    /**
     * @return array<int, array{uid: int, explicit_allowdeny: string}>
     */
    private function findGroups(): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('be_groups');
        $queryBuilder->getRestrictions()->removeAll();

        /** @var array<int, array{uid: int, explicit_allowdeny: string}> $groups */
        $groups = $queryBuilder
            ->select('uid', 'explicit_allowdeny')
            ->from('be_groups')
            ->where(
                $queryBuilder->expr()->like(
                    'explicit_allowdeny',
                    $queryBuilder->createNamedParameter('%tt_content:list_type:' . self::CTYPE . '%')
                )
            )
            ->executeQuery()
            ->fetchAllAssociative();

        return $groups;
    }

    private function migrateBackendGroupPermissions(): void
    {
        $connection = $this->connectionPool->getConnectionForTable('be_groups');
        foreach ($this->findGroups() as $group) {
            $connection->update('be_groups', [
                'explicit_allowdeny' => str_replace(
                    'tt_content:list_type:' . self::CTYPE,
                    'tt_content:CType:' . self::CTYPE,
                    $group['explicit_allowdeny']
                ),
                'tstamp' => (int)($GLOBALS['EXEC_TIME'] ?? time()),
            ], ['uid' => $group['uid']]);
        }
    }
}
