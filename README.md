# pt-nif-validator

Validador e normalizador leve de **NIF português (PT)** em PHP 8+, sem dependências externas, pronto para **WooCommerce (HPOS)** e integrações com sistemas de faturação e ERPs.

## Problemas que resolve

A maioria dos validadores rápidos de NIF falha em produção por quatro motivos:

1. **Prefixo `PT` e formatação:** rejeita entradas legítimas como `PT 500 051 070` ou `500-051-070`.
2. **Prefixos oficiais de 2 dígitos:** ignora séries válidas da Autoridade Tributária como `45` (singulares não residentes) e `70–79`.
3. **Uso de `is_numeric()`:** aceita inadvertidamente decimais ou notação científica.
4. **Encomendas internacionais:** aplica o algoritmo português a clientes fora de Portugal, bloqueando vendas no checkout.

## Utilização

### PHP autónomo

```php
use Ptpac\NifValidator\NifValidator;

require_once __DIR__ . '/NifValidator.php';

// Aceita 9 dígitos ou formato com prefixo PT, espaços e hífens
NifValidator::isValidPt('500051070');        // true
NifValidator::isValidPt('PT 500 051 070');   // true
NifValidator::isValidPt('123456789');        // false

// Normalização para gravar na base de dados ou enviar para ERP / SAF-T
NifValidator::formatPt('pt 500-051-070');        // "500051070"
NifValidator::formatPt('500 051 070', true);     // "PT500051070"

// Validação sensível ao país de faturação
NifValidator::isValidForCountry('PT500051070', 'PT'); // true (Módulo 11 + prefixos AT)
NifValidator::isValidForCountry('ESB12345678', 'ES'); // true (validação estrutural)
