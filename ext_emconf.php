<?php

/***************************************************************
 * Extension Manager/Repository config file for ext "restdoc".
 ***************************************************************/

$EM_CONF[$_EXTKEY] = [
    'title' => 'Sphinx Documentation Viewer Plugin',
    'description' => 'Seamlessly embeds Sphinx/reStructuredText-based documentation into your TYPO3 website. Instead of publishing your various manual, in-house documents, guides, references, ... solely as PDF, render them as JSON and use this extension to show them as part of your website to enhance the overall user experience and Search Engine Optimization (SEO). Lets you merge the chapter structure with the breadcrumb menu and much more. Documentation styles automatically inherit from your corporate design.',
    'category' => 'plugin',
    'author' => 'Xavier Perseguers',
    'author_company' => 'Causal Sàrl',
    'author_email' => 'xavier@causal.ch',
    'state' => 'stable',
    'version' => '2.2.0 (-dev)',
    'constraints' => [
        'depends' => [
            'php' => '8.2.0-8.6.99',
            'typo3' => '13.4.0-14.3.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
    'autoload' => [
        'psr-4' => ['Causal\\Restdoc\\' => 'Classes']
    ],
];
