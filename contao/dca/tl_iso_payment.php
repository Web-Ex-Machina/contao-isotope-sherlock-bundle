<?php

declare(strict_types=1);

$GLOBALS['TL_DCA']['tl_iso_payment']['palettes']['sherlock'] = '{type_legend},type,name,label;{note_legend:hide},note;{checkout_legend},processing_status,paid_status,failed_status;{config_legend},shipping_modules,rule;{sherlock_legend},sherlock_merchant_id,sherlock_key_secret,sherlock_key_version,sherlock_transaction_reference;{sherlock_test_legend},sherlock_test_merchant_id,sherlock_test_key_secret,sherlock_test_key_version;{price_legend:hide},price,tax_class;{enabled_legend},enabled,debug';

$encrypted = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 255, 'decodeEntities' => true, 'tl_class' => 'w50'],
    'load_callback' => [['plenta.encryption', 'decrypt']],
    'save_callback' => [['plenta.encryption', 'encrypt']],
    'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
];

foreach (['sherlock_', 'sherlock_test_'] as $prefix) {
    $GLOBALS['TL_DCA']['tl_iso_payment']['fields'][$prefix.'merchant_id'] = $encrypted;
    $GLOBALS['TL_DCA']['tl_iso_payment']['fields'][$prefix.'key_secret'] = array_replace_recursive($encrypted, ['eval' => ['hideInput' => true]]);
    $GLOBALS['TL_DCA']['tl_iso_payment']['fields'][$prefix.'key_version'] = $encrypted;
}

$GLOBALS['TL_DCA']['tl_iso_payment']['fields']['sherlock_transaction_reference'] = [
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];

unset($encrypted, $prefix);
