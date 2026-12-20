<?php

declare(strict_types=1);

defined('TYPO3') || die();

(static function (): void {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['routing']['enhancers']['RestdocPlugin'] = \Causal\Restdoc\Routing\Enhancer\RestdocPluginEnhancer::class;
})();
