<?php
declare(strict_types=1);

namespace T3SBS\T3sbootstrap\ViewHelpers;

use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Extbase\Domain\Model\FileReference as ExtbaseFileReference;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * The ai label of a picture: the file reference wins, the file metadata is the
 * fallback. Returns '', 'none', 'basic', 'generated' or 'modified'.
 *
 * Not readable from Fluid directly: FileReference::getProperties() merges file and
 * reference and restores every reference value that is not null - an empty string
 * included. The option "like the file" would therefore erase the file's value
 * instead of inheriting it.
 */
final class AiLabelViewHelper extends AbstractViewHelper
{
    private const FIELD = 'tx_t3sbootstrap_ai_label';

    public function initializeArguments(): void
    {
        $this->registerArgument('file', 'object', 'File reference or file', true);
    }

    public function render(): string
    {
        $file = $this->arguments['file'];

        if ($file instanceof ExtbaseFileReference) {
            $file = $file->getOriginalResource();
        }

        if ($file instanceof FileReference) {
            $own = trim((string)($file->getReferenceProperties()[self::FIELD] ?? ''));

            if ($own !== '') {
                return $own;
            }

            $file = $file->getOriginalFile();
        }

        if ($file instanceof FileInterface) {
            return trim((string)($file->getProperty(self::FIELD) ?? ''));
        }

        return '';
    }
}
