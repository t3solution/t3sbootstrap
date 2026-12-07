<?php

defined('TYPO3') || die();

use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

$extconf = GeneralUtility::makeInstance(ExtensionConfiguration::class)->get('t3sbootstrap');

if (empty($extconf['aiLabel'])) {
    return;
}

$dbModel = 't3sbootstrap.db:tx_t3sbootstrap_domain_model_config';

/**
 * How a picture came about belongs to the picture, not to one of its uses - so the
 * field sits on the metadata, and a file reference may override it for one place.
 */
ExtensionManagementUtility::addTCAcolumns('sys_file_metadata', [
    'tx_t3sbootstrap_ai_label' => [
        'exclude' => 1,
        // How a picture came about does not change with the language, so the value of
        // the default language counts everywhere. Without this a picture labelled after
        // its metadata were translated would carry no label on the translated pages.
        'l10n_mode' => 'exclude',
        'label' => $dbModel . '.t3sbootstrapSysfileAilabel',
        'description' => $dbModel . '.t3sbootstrapSysfileAilabel.file.description',
        'config' => [
            'type' => 'select',
            'renderType' => 'selectSingle',
            'items' => [
                ['label' => $dbModel . '.t3sbootstrapSysfileAilabel.item2', 'value' => ''],
                ['label' => $dbModel . '.t3sbootstrapSysfileAilabel.item3', 'value' => 'basic'],
                ['label' => $dbModel . '.t3sbootstrapSysfileAilabel.item4', 'value' => 'generated'],
                ['label' => $dbModel . '.t3sbootstrapSysfileAilabel.item5', 'value' => 'modified'],
            ],
            'default' => '',
        ],
    ],
]);

// The position is set in Backend\EventListener\TCA\TcaCompilation, after the
// compilation: EXT:filemetadata replaces the whole 'showitem' of every type in
// its own override, and which of the two runs last is not ours to decide.
