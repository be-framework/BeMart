<?php

declare(strict_types=1);

namespace MyVendor\BeMart\Resource\App;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;

/**
 * What a product view is built from besides its own row: the category, tag and class names, and which class name each class category belongs to
 *
 * Writers of those purge this URI; every product view depends on it.
 */
class ProductMaster extends ResourceObject
{
    public function onGet(): static
    {
        $this->code = Code::OK;

        return $this;
    }
}
