<?php
// Heading
$_['heading_title']        = 'CryptoPayr';

// Text
$_['text_extension']       = 'Extensions';
$_['text_success']         = 'Success: You have modified CryptoPayr payment details!';
$_['text_edit']            = 'Edit CryptoPayr';
$_['text_home']            = 'Home';
$_['text_payment']         = 'Payments';
$_['text_enabled']         = 'Enabled';
$_['text_disabled']        = 'Disabled';
$_['text_none']            = 'None';
$_['text_signup']          = 'Don\'t have an account yet? Create one at cryptopayr.com &raquo;';
$_['text_callback_help']   = 'Reference only — the plugin sends this callback URL with every payment automatically.';
$_['text_api_key_help']    = 'Your secret API key from Dashboard &rarr; Developers. Used as a Bearer token and to verify webhook signatures.';
$_['text_underpaid_status_help'] = 'Status for a payment CryptoPayr accepted short (within your underpayment tolerance). "None" keeps the awaiting-payment status. Either way the order is not marked paid and a history note says how much arrived.';
$_['text_complete_underpaid_help'] = 'Off (recommended): an underpaid order is not marked paid, so nothing ships until you decide. On: it is marked paid as if paid in full, with the amount received in the history note.';
$_['text_yes']             = 'Yes';
$_['text_no']              = 'No';
$_['text_url_help']        = 'The CryptoPayr base URL. Leave as https://cryptopayr.com unless you use a white-label domain.';

// Entry
$_['entry_api_key']        = 'API key';
$_['entry_url']            = 'Gateway URL';
$_['entry_title']          = 'Method title';
$_['entry_callback']       = 'Callback (webhook) URL';
$_['entry_order_status']   = 'Awaiting-payment status';
$_['entry_paid_status']    = 'Paid status';
$_['entry_refunded_status']= 'Refunded status';
$_['entry_underpaid_status'] = 'Underpaid (review) status';
$_['entry_complete_underpaid'] = 'Complete underpaid orders';
$_['entry_status']         = 'Status';
$_['entry_sort_order']     = 'Sort order';

// Button
$_['button_save']          = 'Save';
$_['button_cancel']        = 'Back';

// Error
$_['error_permission']     = 'Warning: You do not have permission to modify CryptoPayr payment!';
$_['error_api_key']        = 'API key required!';
