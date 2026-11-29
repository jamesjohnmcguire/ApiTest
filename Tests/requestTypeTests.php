<?php

/**
 * Request payload, header, and page response type tests.
 *
 * @package   APITest
 * @author    James John McGuire <jamesjohnmcguire@gmail.com>
 * @copyright 2023 - 2026 James John McGuire <jamesjohnmcguire@gmail.com>
 * @license   MIT https://opensource.org/licenses/MIT
 * @version   1.9.44
 * @link      https://github.com/jamesjohnmcguire/ApiTest
 */

declare(strict_types=1);

namespace DigitalZenWorks\ApiTest\Tests;

use DigitalZenWorks\ApiTest\APITester;
use DigitalZenWorks\ApiTest\PageTester;
use DigitalZenWorks\ApiTest\TestOptions;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Http\Message\RequestInterface;

// phpcs:disable Squiz.Classes.ClassFileName.NoMatch -- camelCase filename.
/**
 * Verify supported request values and response contracts without networking.
 */
final class RequestTypeTests extends AbstractTestBase
{
	// phpcs:enable Squiz.Classes.ClassFileName.NoMatch

	/**
	 * JSON arrays preserve nested values and scalar types.
	 *
	 * @return void
	 */
	#[Group('request-types')]
	#[Test]
	public function jsonPayloadPreservesMixedValues() : void
	{
		$tester = new APITester('https://example.test');
		$response = new Response(200, [], '{"success":true}');
		$handler = new MockHandler([$response]);
		$options = $this->createOptions($handler);
		$options->requestDataType = 'json';
		$data =
		[
			'count'    => 3,
			'enabled'  => true,
			'metadata' => ['ids' => [1, 2], 'note' => null]
		];

		$tester->apiEndPointTest('POST', '/json', $data, $options);

		$request = $handler->getLastRequest();
		$this->assertInstanceOf(RequestInterface::class, $request);
		$body = (string) $request->getBody();
		$decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
		$this->assertSame($data, $decoded);
	}

	/**
	 * Null headers retain the configured User-Agent.
	 *
	 * @return void
	 */
	#[Group('request-types')]
	#[Test]
	public function nullHeadersUseConfiguredUserAgent() : void
	{
		$tester = new APITester('https://example.test');
		$response = new Response(200, [], '{"success":true}');
		$handler = new MockHandler([$response]);
		$options = $this->createOptions($handler);
		$options->guzzleAdditionalOptions['headers'] = null;

		$tester->apiEndPointTest('GET', '/headers', null, $options);

		$request = $handler->getLastRequest();
		$this->assertInstanceOf(RequestInterface::class, $request);
		$this->assertSame(
			$options->userAgent,
			$request->getHeaderLine('User-Agent'));
	}

	/**
	 * Malformed header containers are rejected before a request is sent.
	 *
	 * @param string|integer|boolean $headers The invalid header option.
	 *
	 * @return void
	 */
	#[Group('request-types')]
	#[Test]
	#[TestWith(['invalid'])]
	#[TestWith([7])]
	#[TestWith([false])]
	public function invalidHeadersAreRejected(string | int | bool $headers) : void
	{
		$tester = new APITester('https://example.test');
		$response = new Response(200, [], '{"success":true}');
		$handler = new MockHandler([$response]);
		$options = $this->createOptions($handler);
		$options->guzzleAdditionalOptions['headers'] = $headers;
		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessageMatches('/headers must be an array/');

		try
		{
			$tester->apiEndPointTest('GET', '/headers', null, $options);
		}
		finally
		{
			$this->assertNull($handler->getLastRequest());
		}
	}

	/**
	 * HTML page responses are strings, including optional empty bodies.
	 *
	 * @param string $body The response body.
	 *
	 * @return void
	 */
	#[Group('request-types')]
	#[Test]
	#[TestWith(['<html><body>Success</body></html>'])]
	#[TestWith([''])]
	public function pageResponsesAreStrings(string $body) : void
	{
		$tester = new PageTester('https://example.test', 'text/html', 'text/html');
		$response = new Response(200, [], $body);
		$handler = new MockHandler([$response]);
		$options = $this->createOptions($handler);
		if ($body === '')
		{
			$options->contentRequired = false;
		}

		$content = $tester->webPageTest('GET', '/page', null, $options);

		$this->assertSame($body, $content);
	}

	/**
	 * Create options using a deterministic response handler.
	 *
	 * @param MockHandler $handler The handler to use.
	 *
	 * @return TestOptions
	 */
	private function createOptions(MockHandler $handler) : TestOptions
	{
		$options = new TestOptions();
		$options->guzzleAdditionalOptions = ['handler' => $handler];

		return $options;
	}
}
