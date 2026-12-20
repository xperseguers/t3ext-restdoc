<?php

defined('TYPO3') || die();

// Initialize static extension templates
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile(
    'restdoc',
    'Configuration/TypoScript/',
    'Sphinx Documentation Viewer: Base'
);

\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile(
    'restdoc',
    'Configuration/TypoScript/Bootstrap5/',
    'Sphinx Documentation Viewer: Bootstrap 5.x'
);
