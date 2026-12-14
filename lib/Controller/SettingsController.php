<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2025 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\FilesGCS\Controller;

use OCA\FilesGCS\AppInfo\Application;
use OCA\FilesGCS\AuditLog\Operation;
use OCA\FilesGCS\ConfigLexicon;
use OCA\FilesGCS\Service\BucketService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\AppFramework\Services\IAppConfig;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IRequest;

/**
 * @psalm-api
 */
class SettingsController extends OCSController {

	public function __construct(
		IRequest $request,
		private IAppConfig $appConfig,
		private BucketService $bucketService,
		private IEventDispatcher $eventDispatcher,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Get the app config
	 *
	 * @return DataResponse<Http::STATUS_OK, array<string, mixed>, array{}>
	 *
	 * 200: Settings returned
	 */
	#[ApiRoute(verb: 'GET', url: '/config')]
	public function getConfig(): DataResponse {
		return new DataResponse([
			'autoclassEnabled' => $this->appConfig->getAppValueBool(ConfigLexicon::AUTOCLASS_ENABLED),
			'terminalStorageClass' => $this->appConfig->getAppValueString(ConfigLexicon::TERMINAL_STORAGE_CLASS),
			'credentialsExist' => !empty($this->appConfig->getAppValueString(ConfigLexicon::CREDENTIALS)),
			'buckets' => $this->bucketService->getBuckets(),
		]);
	}

	/**
	 * Set the app config
	 *
	 * @param bool $autoclassEnabled GCS autoclass parameter for buckets
	 * @param string $terminalStorageClass GCS terminal storage class for buckets
	 *
	 * @return DataResponse<Http::STATUS_OK, array<string, mixed>, array{}>
	 *
	 * 200: Settings returned
	 */
	#[ApiRoute(verb: 'PUT', url: '/config')]
	public function setConfig(bool $autoclassEnabled, string $terminalStorageClass): DataResponse {
		$this->appConfig->setAppValueBool(ConfigLexicon::AUTOCLASS_ENABLED, $autoclassEnabled);
		$this->appConfig->setAppValueString(ConfigLexicon::TERMINAL_STORAGE_CLASS, $terminalStorageClass);
		$this->eventDispatcher->dispatchTyped(Operation::SettingsUpdated->event(
			'GCS settings were updated: autoclass enabled %s, terminal storage class %s',
			[
				'autoclassEnabled' => $autoclassEnabled ? 'true' : 'false',
				'terminalStorageClass' => $terminalStorageClass,
			],
		));

		return new DataResponse([
			'success' => true,
			'autoclassEnabled' => $autoclassEnabled,
			'terminalStorageClass' => $terminalStorageClass
		]);
	}

	/**
	 * Set the GCS credentials
	 *
	 * @return DataResponse<Http::STATUS_OK, array<string, mixed>, array{}>
	 *
	 * 200: Saved credentials state returned
	 */
	#[ApiRoute(verb: 'POST', url: '/config/credentials')]
	public function setCredentials(): DataResponse {
		$credentials = $this->request->getUploadedFile('credentials');
		if (!isset($credentials['tmp_name'])) {
			return new DataResponse([
				'success' => true,
				'credentialsExist' => false,
			]);
		}

		if (!is_string($credentials['tmp_name'])) {
			return new DataResponse([
				'success' => true,
				'credentialsExist' => false,
			]);
		}

		$contents = file_get_contents($credentials['tmp_name']);
		if ($contents === false) {
			return new DataResponse([
				'success' => false,
				'credentialsExist' => false
			]);
		}

		$this->appConfig->setAppValueString(ConfigLexicon::CREDENTIALS, $contents);
		$this->eventDispatcher->dispatchTyped(Operation::CredentialsUpdated->event('GCS service account credentials were updated'));

		return new DataResponse([
			'success' => true,
			'credentialsExist' => true
		]);
	}

	/**
	 * Set the autoclass value
	 *
	 * @param string $name The name of the bucket
	 * @param bool $enabled Whether autoclass should be enabled or not
	 *
	 * @return DataResponse<Http::STATUS_OK, array<string, bool>, array{}>
	 *
	 * 200: Autoclass status returned
	 */
	#[ApiRoute(verb: 'POST', url: '/config/autoclass')]
	public function setAutoclassForBucket(string $name, bool $enabled): DataResponse {
		return new DataResponse([
			'autoclass' => $this->bucketService->setAutoclassForBucket($name, $enabled),
		]);
	}
}
