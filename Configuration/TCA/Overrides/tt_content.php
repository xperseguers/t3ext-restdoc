<?php

declare(strict_types=1);

defined('TYPO3') || die();

use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Schema\Struct\SelectItem;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

// Register the plugin as a dedicated content type (CType "restdoc_pi1")
(static function (): void {
    $cType = 'restdoc_pi1';
    $flexForm = 'FILE:EXT:restdoc/Configuration/FlexForms/Pi1.xml';
    $item = new SelectItem(
        'select',
        'LLL:EXT:restdoc/Resources/Private/Language/locallang.xlf:pi1_title',
        $cType,
        'extensions-restdoc-wizard',
        'plugins',
        'LLL:EXT:restdoc/Resources/Private/Language/locallang.xlf:pi1_plus_wiz_description'
    );

    if ((new Typo3Version())->getMajorVersion() >= 14) {
        ExtensionManagementUtility::addPlugin($item, $flexForm);
    } else {
        ExtensionManagementUtility::addPlugin($item, 'CType', 'restdoc');
        ExtensionManagementUtility::addPiFlexFormValue('*', $flexForm, $cType);
        ExtensionManagementUtility::addToAllTCAtypes(
            'tt_content',
            '--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:plugin, pi_flexform',
            $cType,
            'after:palette:headers'
        );
    }
})();

// Summary of the configuration in the page module
$GLOBALS['TCA']['tt_content']['types']['restdoc_pi1']['previewRenderer'] = \Causal\Restdoc\Preview\PluginPreviewRenderer::class;
