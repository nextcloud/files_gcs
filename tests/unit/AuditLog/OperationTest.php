<?php

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace OCA\FilesGCS\Tests\AuditLog;

use OCA\FilesGCS\AuditLog\Operation;
use PHPUnit\Framework\Attributes\DataProvider;
use Test\TestCase;

final class OperationTest extends TestCase {
	public static function operationProvider(): array {
		return array_map(static fn (Operation $operation): array => [$operation], Operation::cases());
	}

	#[DataProvider('operationProvider')]
	public function testOperationMatchesFormat(Operation $operation): void {
		$this->assertMatchesRegularExpression('/^[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/', $operation->value);
		$this->assertStringStartsWith('files_gcs.', $operation->value);
	}

	public function testEventCarriesMessageParametersAndOperation(): void {
		$event = Operation::BucketAutoclassUpdated->event('Autoclass of GCS bucket %s was set to %s', ['bucketName' => 'bucket', 'enabled' => 'true']);

		$this->assertSame('Autoclass of GCS bucket %s was set to %s', $event->getLogMessage());
		$this->assertSame(['bucketName' => 'bucket', 'enabled' => 'true'], $event->getParameters());
		$this->assertFalse($event->getObfuscateParameters());
		$this->assertSame('files_gcs.bucket_autoclass.updated', $event->getOperation());
	}

	public function testEventReplacesNullParametersWithEmptyStrings(): void {
		$event = Operation::SettingsUpdated->event('%s %s', ['autoclassEnabled' => null, 'terminalStorageClass' => 'Archive']);

		$this->assertSame(['autoclassEnabled' => '', 'terminalStorageClass' => 'Archive'], $event->getParameters());
	}
}
