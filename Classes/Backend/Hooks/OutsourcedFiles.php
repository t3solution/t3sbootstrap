<?php
declare(strict_types=1);

namespace T3SBS\T3sbootstrap\Backend\Hooks;

use T3SBS\T3sbootstrap\Domain\Model\Config;
use T3SBS\T3sbootstrap\Domain\Repository\ConfigRepository;
use T3SBS\T3sbootstrap\Service\AssetPathService;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Service\CacheService;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;


/**
 * Writes the TypoScript constants/setup and the scss derived from a configuration
 * record - the record is the source, the files below typo3temp/assets/ are the cache.
 * Entry points: the DataHandler hook (SC_OPTIONS processDatamapClass) and
 * ensureFilesExist() for the middleware; no network, so regenerating in a request is safe.
 */
final readonly class OutsourcedFiles
{
	private const TABLE = 'tx_t3sbootstrap_domain_model_config';

	public function __construct(
		private CacheService $cacheService,
		private ConfigRepository $configRepository,
		private FlashMessageService $flashMessageService,
		private SiteFinder $siteFinder,
		private AssetPathService $assetPathService,
	) {
	}

	/**
	 * DataHandler hook entry point: fires after a record has been written to the DB.
	 */
	public function processDatamap_afterDatabaseOperations(
		string $status,
		string $table,
		int|string $id,
		array $fieldArray,
		DataHandler $dataHandler,
	): void {
		if ($table !== self::TABLE) {
			return;
		}

		// Resolve UID for both new (NEW...) and existing records
		$uid = (int)(is_string($id) && str_starts_with($id, 'NEW')
			? ($dataHandler->substNEWwithIDs[$id] ?? 0)
			: $id);

		if ($uid <= 0) {
			return;
		}

		$record = BackendUtility::getRecord(self::TABLE, $uid);
		if ($record === null) {
			return;
		}

		$pid = (int)$record['pid'];
		$rootConfig = $this->configRepository->findOneBy(['pid' => $pid]);
		if (!$rootConfig instanceof Config) {
			return;
		}

		$this->writeOutsourcedFiles($rootConfig, $pid);
	}

	/**
	 * Rewrites the derived files for a root page unconditionally. For callers that
	 * write into the table directly (UpgradeWizard, CLI import), which neither the
	 * hook nor ensureFilesExist() covers - stale constants render without a symptom.
	 */
	public function rewriteFiles(int $rootPageId): void
	{
		$rootConfig = $this->configRepository->findOneBy(['pid' => $rootPageId]);

		if (!$rootConfig instanceof Config) {
			return;
		}

		$this->writeOutsourcedFiles($rootConfig, $rootPageId);
	}

	/**
	 * Rewrites the derived files for a root page when they are missing.
	 *
	 * Called from the frontend middleware. Returns silently when the files are
	 * present or when no configuration record exists - both are normal states.
	 */
	public function ensureFilesExist(int $rootPageId): void
	{
		// Runs on every frontend request, before the page cache lookup. The marker
		// keeps the steady state at one is_file() instead of an Extbase query per hit;
		// it lives in typo3temp, so clearing the assets or saving the record drops it.
		if (is_file($this->getVerifiedMarkerPath($rootPageId))) {
			return;
		}

		$rootConfig = $this->configRepository->findOneBy(['pid' => $rootPageId]);

		if (!$rootConfig instanceof Config) {
			return;
		}

		if (!$this->filesAreMissing($rootConfig, $rootPageId)) {
			$this->writeVerifiedMarker($rootPageId);

			return;
		}

		$this->writeOutsourcedFiles($rootConfig, $rootPageId);
		$this->writeVerifiedMarker($rootPageId);
	}


	private function getVerifiedMarkerPath(int $rootPageId): string
	{
		return $this->assetPathService->getTypoScriptPath() . '.verified-' . $rootPageId;
	}


	private function writeVerifiedMarker(int $rootPageId): void
	{
		GeneralUtility::writeFile(
			$this->getVerifiedMarkerPath($rootPageId),
			"Generated files for root page {$rootPageId} were found complete.\n"
			. "Safe to delete - it only saves a database query per frontend request.\n",
			true
		);
	}


	private function removeVerifiedMarkers(): void
	{
		foreach ((array)glob($this->assetPathService->getTypoScriptPath() . '.verified-*') as $marker) {
			if (is_string($marker) && is_file($marker)) {
				unlink($marker);
			}
		}
	}

	/**
	 * The TypoScript pair is global, the scss is per root page - so both have to
	 * be checked. Looking at the TypoScript alone would let the first site that
	 * is requested satisfy the guard and leave every other site without its scss.
	 */
	private function filesAreMissing(Config $rootConfig, int $rootPageId): bool
	{
		$typoScriptPath = $this->assetPathService->getTypoScriptPath();

		if (!is_file($typoScriptPath . 't3sbconstants.typoscript')
			|| !is_file($typoScriptPath . 't3sbsetup.typoscript')
		) {
			return true;
		}

		$scssPath = $this->assetPathService->getScssPath();

		if (!empty($rootConfig->getCustomVariablesScss())
			&& !is_file($scssPath . 'custom-variables-' . $rootPageId . '.scss')
		) {
			return true;
		}

		if (!empty($rootConfig->getCustomScss())
			&& !is_file($scssPath . 'custom-' . $rootPageId . '.scss')
		) {
			return true;
		}

		return false;
	}

	private function writeOutsourcedFiles(Config $rootConfig, int $currentUid): void
	{
		// the files are about to change - every "verified" verdict is stale now
		$this->removeVerifiedMarkers();

		[$configurations, $siterootCount] = $this->collectConfigurations();

		$setup = $this->buildSetup($rootConfig);
		$constants = $this->buildConstants($configurations, $siterootCount);

		// derived from the configuration record, restorable at any time
		$customPath = $this->assetPathService->getTypoScriptPath();

		$this->writeFile($customPath, 't3sbconstants.typoscript', $constants);
		$this->writeFile($customPath, 't3sbsetup.typoscript', $setup);

		// Update outsourced custom SCSS (if present)
		if (!empty($rootConfig->getCustomVariablesScss()) || !empty($rootConfig->getCustomScss())) {
			// Editable SCSS sources belong into the default file storage (fileadmin/),
			// the service creates the directory itself.
			$scssPath = $this->assetPathService->getScssPath();

			$this->writeCustomScssFile(
				$scssPath,
				'custom-variables-' . $currentUid . '.scss',
				(string)$rootConfig->getCustomVariablesScss(),
			);
			$this->writeCustomScssFile(
				$scssPath,
				'custom-' . $currentUid . '.scss',
				(string)$rootConfig->getCustomScss(),
			);

			$this->cacheService->clearPageCache();
		}
	}

	/**
	 * Bootstrap's own breakpoints, as a last resort.
	 *
	 * The widths normally come from the site settings, where the set
	 * "T3sbootstrapOptional" defines them. A site that does not include that set
	 * has no settings.bootstrap.navbar.breakpoint at all, and an empty width used
	 * to travel all the way into the frontend: BodyTag.typoscript then skips the
	 * data-navbar-breakpointWidth attribute, MainAssets falls back to 99999, and
	 * every viewport counts as narrower than the breakpoint. The dropdown
	 * animation was switched off permanently that way - see Navbar/Assets.
	 */
	private const DEFAULT_BREAKPOINT_WIDTHS = [
		'sm'  => 576,
		'md'  => 768,
		'lg'  => 992,
		'xl'  => 1200,
		'xxl' => 1400,
	];

	private function resolveBreakpointWidth(Config $rootConfig, int $currentUid): string
	{
		$key = $rootConfig->getNavbarBreakpoint();

		// "no" means the navbar never collapses, so there is no width to report.
		if ($key === 'no') {
			return '';
		}

		$fallback = (string)(self::DEFAULT_BREAKPOINT_WIDTHS[$key] ?? '');

		try {
			$site = $this->siteFinder->getSiteByPageId($currentUid);
		} catch (SiteNotFoundException $e) {
			$this->addFlashMessage(
				sprintf('No site config found for page %d: %s', $currentUid, $e->getMessage()),
				'Warning',
				ContextualFeedbackSeverity::WARNING,
			);
			return $fallback;
		}

		$siteConfig = $site->getConfiguration();
		$breakpoints = $siteConfig['settings']['bootstrap']['navbar']['breakpoint'] ?? [];

		return (string)($breakpoints[$key] ?? $fallback);
	}

	/**
	 * @return array{0: array<int, Config>, 1: int}
	 */
	private function collectConfigurations(): array
	{
		$configurations = [];
		$siterootCount = 0;

		foreach ($this->configRepository->findAll() as $config) {
			$page = BackendUtility::getRecord('pages', $config->getPid());
			if ($page === null) {
				continue;
			}

			// tinyint values may arrive as int OR string depending on the driver
			$isHidden = !empty($page['hidden']);
			$isDeleted = !empty($page['deleted']);
			$isSiteroot = !empty($page['is_siteroot']);

			if ($isHidden || $isDeleted || !$isSiteroot) {
				continue;
			}

			$configurations[$config->getPid()] = $config;
			$siterootCount++;
		}

		return [$configurations, $siterootCount];
	}

	private function buildSetup(Config $rootConfig): string
	{
		$setup = '';

		// the same keys getConstants() writes - a key without a constant would stay in
		// the file as the literal {$bootstrap.config.x}
		foreach ($this->getConstantNames($rootConfig) as $key) {
			$setup .= 'page.10.settings.config.' . $key . ' = {$bootstrap.config.' . $key . '}' . PHP_EOL;
		}

		// the width is a constant like every other key - the constants file sets it per
		// site, a literal here would be the same value for all of them
		$setup .= 'page.10.settings.config.navbarBreakpointWidth = {$bootstrap.config.navbarBreakpointWidth}' . PHP_EOL;

		return $setup;
	}

	/**
	 * @param array<int, Config> $configurations
	 */
	private function buildConstants(array $configurations, int $siterootCount): string
	{
		$filecontent = '';

		foreach ($configurations as $config) {
			if ($siterootCount === 0 || (int)$config->getPid() !== (int)$config->getHomepageUid()) {
				continue;
			}

			// every site gets the width of ITS own record - taking it from the record
			// being saved wrote the same width into every block, so the last save won
			$breakpointWidth = $this->resolveBreakpointWidth($config, (int)$config->getPid());

			if ($siterootCount === 1) {
				$filecontent .= $this->getConstants($config);
				$filecontent .= 'bootstrap.config.navbarBreakpointWidth = ' . $breakpointWidth . PHP_EOL;
			} else {
				$filecontent .= '[site("rootPageId") == ' . $config->getPid() . ']' . PHP_EOL;
				$filecontent .= $this->getConstants($config);
				$filecontent .= 'bootstrap.config.navbarBreakpointWidth = ' . $breakpointWidth . PHP_EOL;
				$filecontent .= '[END]' . PHP_EOL . PHP_EOL;
			}
		}

		return $filecontent;
	}

	private function getConstants(Config $config): string
	{
		$constants = 'bootstrap.config.uid = ' . $config->getUid() . PHP_EOL;
		$tcaColumns = $GLOBALS['TCA'][self::TABLE]['columns'] ?? [];

		foreach (array_keys($tcaColumns) as $tcaField) {
			$field = GeneralUtility::underscoredToLowerCamelCase($tcaField);
			$getter = 'get' . GeneralUtility::underscoredToUpperCamelCase($field);

			if (!method_exists($config, $getter)) {
				continue;
			}

			$rawValue = $config->$getter();
			$value = empty($rawValue) && $rawValue !== 0 && $rawValue !== '0' ? 0 : $rawValue;

			if ($field === 'customScss' || $field === 'customVariablesScss') {
				$value = !empty($rawValue) ? 1 : 0;
			}

			if (is_scalar($value)) {
				// A line break in a free text field would inject further constants into the
				// generated file, up to overwriting an asset path - so the value stays on one line.
				$value = str_replace(["\r", "\n"], ' ', (string)$value);
				$constants .= 'bootstrap.config.' . $field . ' = ' . $value . PHP_EOL;
			}

		}

		return $constants;
	}

	/**
	 * The constants getConstants() produces, by name. Both files are built from the
	 * TCA columns, so setup and constants cannot drift apart.
	 *
	 * @return list<string>
	 */
	private function getConstantNames(Config $config): array
	{
		$names = ['uid'];

		foreach (array_keys($GLOBALS['TCA'][self::TABLE]['columns'] ?? []) as $tcaField) {
			$field = GeneralUtility::underscoredToLowerCamelCase($tcaField);
			$getter = 'get' . GeneralUtility::underscoredToUpperCamelCase($field);

			if (method_exists($config, $getter) && is_scalar($config->$getter())) {
				$names[] = $field;
			}
		}

		return $names;
	}

	private function writeFile(string $path, string $filename, string $content): void
	{
		$this->ensureDirectoryExists($path);
		$fullPath = $path . $filename;

		if (!$this->writeAtomically($fullPath, $content)) {
			$this->addFlashMessage(sprintf('File "%s" could not be written.', $fullPath), 'ERROR');
		}
	}

	private function writeCustomScssFile(string $path, string $filename, string $content): void
	{
		$fullPath = $path . $filename;

		if (!$this->writeAtomically($fullPath, $content)) {
			$this->addFlashMessage(sprintf('SCSS file "%s" could not be written.', $fullPath), 'ERROR');
		}
	}

	/**
	 * Writes to a temporary file next to the target and renames it into place. rename()
	 * is atomic, so a parallel request reads either the old or the new file. Deleting
	 * first left a window in which the @import resolved to nothing - silently, and that
	 * result went into the TypoScript and page caches.
	 */
	private function writeAtomically(string $fullPath, string $content): bool
	{
		$temporaryPath = $fullPath . '.' . getmypid() . '.tmp';

		if (GeneralUtility::writeFile($temporaryPath, $content, true) === false) {
			return false;
		}

		if (!@rename($temporaryPath, $fullPath)) {
			@unlink($temporaryPath);

			return false;
		}

		return true;
	}

	private function ensureDirectoryExists(string $path): void
	{
		if (is_dir($path)) {
			return;
		}

		if (!mkdir($path, 0755, true) && !is_dir($path)) {
			$this->addFlashMessage(sprintf('Directory "%s" was not created', $path), 'ERROR');
		}
	}

	private function addFlashMessage(
		string $text,
		string $header,
		ContextualFeedbackSeverity $severity = ContextualFeedbackSeverity::ERROR,
	): void
	{
		$message = GeneralUtility::makeInstance(
			FlashMessage::class,
			$text,
			$header,
			$severity,
			true,
		);
		$this->flashMessageService->getMessageQueueByIdentifier()->enqueue($message);
	}
}
