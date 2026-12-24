<?php
namespace verbb\doxter\models;

use craft\base\Model;
use craft\web\twig\AllowedInSandbox;

class Toc extends Model
{
    // Properties
    // =========================================================================

    #[AllowedInSandbox]
    public ?string $id = null;

    #[AllowedInSandbox]
    public ?string $text = null;

    #[AllowedInSandbox]
    public ?int $level = null;

    private ?string $_hash = null;
    private ?string $_uid = null;


    // Public Methods
    // =========================================================================

    /**
     * @return string
     */
    #[AllowedInSandbox]
    public function getHash(): string
    {
        if ($this->_hash === null) {
            $this->_hash = sprintf('#%s', $this->id);
        }

        return $this->_hash;
    }

    /**
     * @return string
     */
    #[AllowedInSandbox]
    public function getUid(): string
    {
        if ($this->_uid === null) {
            $this->_uid = md5(time() . $this->id);
        }

        return $this->_uid;
    }
}
