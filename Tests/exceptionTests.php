<?php

/**
 * Request exception handling tests.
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
use DigitalZenWorks\ApiTest\TestOptions;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;

// phpcs:disable Squiz.Classes.ClassFileName.NoMatch -- camelCase filename.
/**
 * Verify HTTP error responses and transport failure handling.
 */
final class ExceptionTests extends AbstractTestBase
{
	// phpcs:enable Squiz.Classes.ClassFileName.NoMatch

	/**
	 * API tester used for mocked requests.
	 *
	 * @var APITester
	 */
	private APITester $apiTester;

	/**
	 * Expected HTTP exceptions retain their response and body.
	 *
	 * @return void
	 */
	#[Group('exceptions')]
	#[Test]
	public function expectedHttpExceptionReturnsResponseBody() : void
	{
		$options = new TestOptions();
		$options->errorExpected = true;
		$options->guzzleAdditionalOptions = ['http_errors' => true];
		$body = '{"error":"not found"}';
		$response = new Response(404, [], $body);
		$this->configureMockHandler($options, $response);
		$this->expectOutputRegex('/Exception code: 404/');

		$content = $this->apiTester->apiEndPointTest(
			'GET',
			'/missing',
			null,
			$options);

		$this->assertSame($body, $content);
		$this->assertSame($response, $this->apiTester->response);
	}

	/**
	 * Disabled assertions allow an unexpected HTTP error body to be read.
	 *
	 * @return void
	 */
	#[Group('exceptions')]
	#[Test]
	public function httpExceptionHonorsDisabledAssertions() : void
	{
		$options = new TestOptions();
		$options->tryBasicAsserts = false;
		$body = '<html>Server error</html>';
		$response = new Response(500, [], $body);
		$this->configureMockHandler($options, $response);
		$this->expectOutputRegex('/Exception code: 500/');

		$content = $this->apiTester->apiEndPointTest(
			'GET',
			'/failure',
			null,
			$options);

		$this->assertSame($body, $content);
		$this->assertSame($response, $this->apiTester->response);
	}

	/**
	 * A request exception with a response returns its complete body.
	 *
	 * @return void
	 */
	#[Group('exceptions')]
	#[Test]
	public function requestExceptionRetainsResponseBody() : void
	{
		$options = new TestOptions();
		$options->errorExpected = true;
		$body = '{"error":"bad request"}';
		$response = new Response(400, [], $body);
		$request = new Request('GET', 'https://example.test/failure');
		$exception = new RequestException('Bad request', $request, $response);
		$this->configureMockHandler($options, $exception);
		$this->expectOutputRegex('/Exception code: 400/');

		$content = $this->apiTester->apiEndPointTest(
			'GET',
			'/failure',
			null,
			$options);

		$this->assertSame($body, $content);
		$this->assertSame($response, $this->apiTester->response);
	}

	/**
	 * Unexpected HTTP errors still fail when basic assertions are enabled.
	 *
	 * @return void
	 */
	#[Group('exceptions')]
	#[Test]
	public function unexpectedHttpExceptionFailsAssertions() : void
	{
		$options = new TestOptions();
		$response = new Response(500, [], '{"error":"server failure"}');
		$this->configureMockHandler($options, $response);
		$this->expectException(ExpectationFailedException::class);

		$this->apiTester->apiEndPointTest('GET', '/failure', null, $options);
	}

	/**
	 * Request failures without responses propagate with any assertion flags.
	 *
	 * @param boolean $errorExpected   Whether an error is expected.
	 * @param boolean $tryBasicAsserts Whether to perform assertions.
	 *
	 * @return void
	 */
	#[DataProvider('exceptionOptionCombinations')]
	#[Group('exceptions')]
	#[Test]
	public function requestFailureWithoutResponsePropagates(
		bool $errorExpected,
		bool $tryBasicAsserts) : void
	{
		$options = new TestOptions();
		$options->errorExpected = $errorExpected;
		$options->tryBasicAsserts = $tryBasicAsserts;
		$request = new Request('GET', 'https://example.test/failure');
		$exception = new RequestException('Request failed', $request);
		$this->configureMockHandler($options, $exception);
		$this->expectExceptionObject($exception);

		$this->apiTester->apiEndPointTest('GET', '/failure', null, $options);
	}

	/**
	 * Connection failures propagate with any assertion flags.
	 *
	 * @param boolean $errorExpected   Whether an error is expected.
	 * @param boolean $tryBasicAsserts Whether to perform assertions.
	 *
	 * @return void
	 */
	#[DataProvider('exceptionOptionCombinations')]
	#[Group('exceptions')]
	#[Test]
	public function connectionFailurePropagates(
		bool $errorExpected,
		bool $tryBasicAsserts) : void
	{
		$options = new TestOptions();
		$options->errorExpected = $errorExpected;
		$options->tryBasicAsserts = $tryBasicAsserts;
		$request = new Request('GET', 'https://example.test/failure');
		$exception = new ConnectException('Connection failed', $request);

		if ($errorExpected === false)
		{
			$this->expectOutputRegex('/Unexpected Exception class:/');
		}
		else
		{
			$this->expectOutputString('');
		}
		$this->configureMockHandler($options, $exception);
		$this->expectExceptionObject($exception);

		$this->apiTester->apiEndPointTest('GET', '/failure', null, $options);
	}

	/**
	 * Provide expected-error and basic-assertion flag combinations.
	 *
	 * @return array<string, array{boolean, boolean}>
	 */
	public static function exceptionOptionCombinations() : array
	{
		$combinations =
		[
			'unexpected with assertions'    => [false, true],
			'unexpected without assertions' => [false, false],
			'expected with assertions'      => [true, true],
			'expected without assertions'   => [true, false]
		];

		return $combinations;
	}

	/**
	 * Queue a response or exception using real HTTP error middleware.
	 *
	 * @param TestOptions         $options The request options.
	 * @param Response|\Throwable $result  The queued result.
	 *
	 * @return void
	 */
	private function configureMockHandler(
		TestOptions $options,
		Response | \Throwable $result) : void
	{
		$this->apiTester = new APITester('https://example.test');
		$mockHandler = new MockHandler([$result]);
		$handlerStack = HandlerStack::create($mockHandler);
		$options->guzzleAdditionalOptions ??= [];
		$options->guzzleAdditionalOptions['handler'] = $handlerStack;
	}
}
