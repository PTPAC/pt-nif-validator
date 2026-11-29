<?php

declare(strict_types=1);

use Ptpac\NifValidator\NifValidator;

require_once __DIR__ . '/NifValidator.php';

/**
 * 1. Validação no checkout clássico do WooCommerce.
 *    Só aplica o algoritmo português quando o país de faturação é PT.
 */
add_action('woocommerce_checkout_process', static function (): void {
    $rawNif  = isset($_POST['billing_nif']) ? sanitize_text_field(wp_unslash($_POST['billing_nif'])) : '';
    $country = isset($_POST['billing_country']) ? sanitize_text_field(wp_unslash($_POST['billing_country'])) : 'PT';

    // Se o campo for opcional, não bloqueia quando vem vazio.
    if ($rawNif === '') {
        return;
    }

    if (!NifValidator::isValidForCountry($rawNif, $country)) {
        $message = ($country === 'PT')
            ? 'O NIF indicado não é válido. Verifique os 9 dígitos (com ou sem prefixo PT).'
            : 'O número fiscal indicado contém caracteres inválidos.';

        wc_add_notice($message, 'error');
    }
});

/**
 * 2. Gravação normalizada na encomenda (compatível com HPOS).
 *    Guarda sempre 9 dígitos limpos para PT (ou altera para true se o ERP exigir "PTxxxxxxxxx").
 */
add_action('woocommerce_checkout_create_order', static function (\WC_Order $order): void {
    $rawNif  = isset($_POST['billing_nif']) ? sanitize_text_field(wp_unslash($_POST['billing_nif'])) : '';
    $country = $order->get_billing_country() ?: 'PT';

    if ($rawNif === '') {
        return;
    }

    if ($country === 'PT') {
        $normalized = NifValidator::formatPt($rawNif, withCountryPrefix: false);
    } else {
        $normalized = NifValidator::sanitize($rawNif);
    }

    if ($normalized !== null && $normalized !== '') {
        $order->update_meta_data('_billing_nif', $normalized);
    }
});
