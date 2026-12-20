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

namespace Causal\Restdoc\Tests\Functional\Updates;

use Causal\Restdoc\Updates\PluginCTypeUpdateWizard;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class PluginCTypeUpdateWizardTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['install'];

    protected array $testExtensionsToLoad = ['causal/restdoc'];

    private PluginCTypeUpdateWizard $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $connection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('tt_content');
        if (!$connection->createSchemaManager()->introspectTable('tt_content')->hasColumn('list_type')) {
            // TYPO3 v14 does not define it anymore, but the column of an upgraded database still exists
            $connection->executeStatement("ALTER TABLE tt_content ADD list_type VARCHAR(255) DEFAULT '' NOT NULL");
        }
        $this->subject = $this->get(PluginCTypeUpdateWizard::class);
    }

    private function insertContent(int $uid, string $cType, string $listType, int $deleted = 0): void
    {
        GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('tt_content')->insert('tt_content', [
            'uid' => $uid,
            'pid' => 1,
            'CType' => $cType,
            'list_type' => $listType,
            'deleted' => $deleted,
            'pi_flexform' => '<T3FlexForms/>',
        ]);
    }

    /**
     * @return array<string, mixed>|false
     */
    private function fetchContent(int $uid): array|false
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tt_content');
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder->select('*')->from('tt_content')
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid)))
            ->executeQuery()->fetchAssociative();
    }

    #[Test]
    public function isNotNecessaryWithoutLegacyPlugin(): void
    {
        $this->insertContent(1, 'text', '');
        $this->insertContent(2, 'list', 'other_plugin');

        self::assertFalse($this->subject->updateNecessary());
    }

    #[Test]
    public function migratesPluginsAndKeepsTheOthers(): void
    {
        $this->insertContent(1, 'list', 'restdoc_pi1');
        $this->insertContent(2, 'list', 'restdoc_pi1', 1);
        $this->insertContent(3, 'list', 'other_plugin');
        $this->insertContent(4, 'text', '');

        self::assertTrue($this->subject->updateNecessary());
        self::assertTrue($this->subject->executeUpdate());

        foreach ([1, 2] as $uid) {
            $row = $this->fetchContent($uid);
            self::assertSame('restdoc_pi1', $row['CType']);
            self::assertSame('', $row['list_type']);
            self::assertSame('<T3FlexForms/>', $row['pi_flexform']);
        }
        self::assertSame(['list', 'other_plugin'], [$this->fetchContent(3)['CType'], $this->fetchContent(3)['list_type']]);
        self::assertSame('text', $this->fetchContent(4)['CType']);
        self::assertFalse($this->subject->updateNecessary());
    }

    #[Test]
    public function migratesPermissionsOfBackendGroups(): void
    {
        $connection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('be_groups');
        $connection->insert('be_groups', [
            'uid' => 1,
            'title' => 'Editors',
            'explicit_allowdeny' => 'tt_content:CType:text:ALLOW,tt_content:list_type:restdoc_pi1:ALLOW,tt_content:list_type:other:ALLOW',
        ]);

        self::assertTrue($this->subject->updateNecessary());
        $this->subject->executeUpdate();

        $groups = $connection->select(['explicit_allowdeny'], 'be_groups', ['uid' => 1])->fetchOne();
        self::assertSame('tt_content:CType:text:ALLOW,tt_content:CType:restdoc_pi1:ALLOW,tt_content:list_type:other:ALLOW', $groups);
        self::assertFalse($this->subject->updateNecessary());
    }
}
