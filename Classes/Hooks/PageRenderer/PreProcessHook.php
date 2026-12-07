<?php
declare(strict_types=1);

namespace T3SBS\T3sbootstrap\Hooks\PageRenderer;

use TYPO3\CMS\Core\Page\PageRenderer;
use T3SBS\T3sbootstrap\Service\CompileService;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Log\LogManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class PreProcessHook
{

    /**
     * @var \T3SBS\T3sbootstrap\Service\CompileService
     */
    protected $compileService;

    /**
     * Files already noted, so the log gets one line per file and request.
     *
     * @var array<string, true>
     */
    private static array $noted = [];


    /**
     * @param array $params
     * @param PageRenderer $pagerenderer
     */
    public function execute(&$params, &$pagerenderer): void
    {
        if (!($GLOBALS['TYPO3_REQUEST'] ?? null) instanceof ServerRequestInterface ||
            !ApplicationType::fromRequest($GLOBALS['TYPO3_REQUEST'])->isFrontend()) {
            return;
        }

        foreach (['cssLibs', 'cssFiles'] as $key) {
            $files = [];
            if (is_array($params[$key] ?? null)) {
                foreach ($params[$key] as $file => $settings) {
                    try {
                        $compiledFile = $this->getCompileService()->getCompiledFile($GLOBALS['TYPO3_REQUEST'], $file);
                    } catch (\Throwable $exception) {
                        // Invalid scss or a missing @import must not end the request.
                        GeneralUtility::makeInstance(LogManager::class)
                            ->getLogger(__CLASS__)
                            ->error('Could not compile "' . $file . '": ' . $exception->getMessage(), ['exception' => $exception]);

                        // A .scss reference is dropped - the browser cannot use the source
                        // anyway. Anything else is kept: it is usable css, and a failure
                        // somewhere else is no reason to throw it away. Dropping it took
                        // whole pages down to no styling at all.
                        if (!str_ends_with(strtolower((string)(parse_url($file, PHP_URL_PATH) ?: $file)), '.scss')) {
                            $files[$file] = $settings;
                        }

                        continue;
                    }

                    if ($compiledFile !== null) {
                        $settings['file'] = $compiledFile;
                        $files[$compiledFile] = $settings;
                    } else {
                        $this->noteUncompiledScss($file);
                        $files[$file] = $settings;
                    }
                }
                $params[$key] = $files;
            }
        }
    }



    /**
     * A scss file we do not compile is handed on unchanged - which is right, it belongs to
     * someone else. But if nobody else compiles it either, the browser gets scss and
     * silently ignores it. Up to 5.3.59 t3sbootstrap compiled every scss of the page, so
     * this is the one case where the change is noticeable. One line per file and request
     * turns a silent failure into something findable.
     */
    private function noteUncompiledScss(string $file): void
    {
        $path = (string)(parse_url($file, PHP_URL_PATH) ?: $file);

        if (!str_ends_with(strtolower($path), '.scss') || isset(self::$noted[$file])) {
            return;
        }

        self::$noted[$file] = true;
        GeneralUtility::makeInstance(LogManager::class)
            ->getLogger(__CLASS__)
            ->notice(
                'Passed on uncompiled: "' . $file . '" is not below the t3sbootstrap asset '
                . 'directory, so another extension has to compile it - or name its directory '
                . 'in the extension configuration "additionalScssDirs".'
            );
    }

    /**
     * Get the compile service
     */
    protected function getCompileService(): CompileService
    {
        if ($this->compileService === null) {
            $this->compileService = GeneralUtility::makeInstance(CompileService::class);
        }
        return $this->compileService;
    }
}
