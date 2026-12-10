<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Be\Exception;

use Be\Framework\Attribute\Message;
use DomainException;

/**
 * Raised when an admin attempts to update a mail template by an id
 * that does not exist in dtb_mail_template.
 *
 * The resource layer maps this to 404. An update never creates a row;
 * doCreateMailTemplate does.
 */
#[Message([
    'en' => 'Mail template not found.',
    'ja' => 'メールテンプレートが見つかりませんでした。',
])]
final class MailTemplateNotFoundException extends DomainException
{
}
