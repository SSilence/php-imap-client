<?php
namespace SSilence\ImapClient;

/**
 * Class IncomingMessageAttachment for all incoming message attachments.
 */
class IncomingMessageAttachment {
    /**
     * Name current attachment.
     *
     * @var string
     */
    public $name;

    /**
     * Body current attachment.
     *
     * @var string
     */
    public $body;

    /**
     * Incoming object.
     *
     * Incoming SSilence\ImapClient\Section object
     *
     * @var Section
     */
    private $_incomingObject;

    /**
     * The constructor.
     *
     * Set $this->name and $this->body
     *
     * @param Section $incomingObject
     *
     * @return IncomingMessageAttachment
     */
    public function __construct(Section $incomingObject) {
        $this->_incomingObject = $incomingObject;
        $this->getName();
        $this->getBody();
    }

    /**
     * Returns the name of the attachment along with file extension.
     *
     * @return string
     */
    protected function getName() {
        // Check for different types of inline attachments.
        if (is_object($this->_incomingObject->structure) &&
            property_exists($this->_incomingObject->structure, 'ifdparameters') &&
            $this->_incomingObject->structure->ifdparameters) {
            $extended = null;
            foreach ($this->_incomingObject->structure->dparameters as $param) {
                $attribute = strtolower($param->attribute);
                if ($attribute === 'filename') {
                    $this->name = $param->value;
                    if ($this->name !== '') {
                        return;
                    }
                }
                // RFC 2231 single-part UTF-8 filename, with optional language.
                if ($attribute === 'filename*' && preg_match("/^utf-8'[^']*'(.+)$/i", $param->value, $matches)) {
                    $name = rawurldecode($matches[1]);
                    if (preg_match('~^[^/\\\\:\x00-\x1f]+$~uD', $name) && $name !== '.' && $name !== '..') {
                        $extended = $name;
                    }
                }
            }
            $this->name = $extended ?? $this->name;
        } elseif (is_object($this->_incomingObject->structure) &&
            property_exists($this->_incomingObject->structure, 'ifparameters') &&
            $this->_incomingObject->structure->ifparameters) {
            foreach ($this->_incomingObject->structure->parameters as $param) {
                if (strtolower($param->attribute) === 'name') {
                    $this->name = $param->value;
                    break;
                }
            }
        }
    }

    /**
     * Returns the body of the e-mail.
     *
     * @return string
     */
    protected function getBody() {
        $this->body = $this->_incomingObject->body;
    }
}
