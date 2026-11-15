<?php

/**
 * Response body validation tests.
 *
 * @package   APITest
 * @author    James John McGuire <jamesjohnmcguire@gmail.com>
 * @copyright 2023 - 2026 James John McGuire <jamesjohnmcguire@gmail.com>
 * @license   MIT https://opensource.org/licenses/MIT
 * @version   1.9.43
 * @link      https://github.com/jamesjohnmcguire/ApiTest
 */

declare(strict_types=1);

namespace DigitalZenWorks\ApiTest\Tests;

use DigitalZenWorks\ApiTest\APITester;
use DigitalZenWorks\ApiTest\TestOptions;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;

// phpcs:disable Squiz.Classes.ClassFileName.NoMatch -- camelCase filename.
/**
 * Verify optional bodies and the assertions still required for content.
 */
final class ResponseBodyTests extends AbstractTestBase
{
	// phpcs:enable Squiz.Classes.ClassFileName.NoMatch

	/**
	 * An optional empty body is allowed for JSON and other content types.
	 *
	 * @param boolean $expectedJson  Whether JSON is expected.
	 * @param boolean $errorExpected Whether an error is expected.
	 *
	 * @return void
	 */
	#[Group('response-body')]
	#[Test]
	#[TestWith([true, false], 'JSON success')]
	#[TestWith([true, true], 'JSON error')]
	#[TestWith([false, false], 'text success')]
	#[TestWith([false, true], 'text error')]
	public function optionalEmptyBodyIsAllowed(
		bool $expectedJson,
		bool $errorExpected) : void
	{
		$response = new Response(200);
		$body = APITester::checkBody(
			$response,
			$expectedJson,
			$errorExpected,
			false);

		$this->assertSame('', $body);
	}

	/**
	 * Requiring content still rejects an empty body.
	 *
	 * @param boolean $expectedJson  Whether JSON is expected.
	 * @param boolean $errorExpected Whether an error is expected.
	 *
	 * @return void
	 */
	#[Group('response-body')]
	#[Test]
	#[TestWith([true, false], 'JSON success')]
	#[TestWith([true, true], 'JSON error')]
	#[TestWith([false, false], 'text success')]
	#[TestWith([false, true], 'text error')]
	public function requiredEmptyBodyIsRejected(
		bool $expectedJson,
		bool $errorExpected) : void
	{
		$response = new Response(200);
		$this->expectException(ExpectationFailedException::class);

		APITester::checkBody($response, $expectedJson, $errorExpected);
	}

	/**
	 * Nonempty invalid JSON is rejected even when content is optional.
	 *
	 * @param string $body The invalid JSON body.
	 *
	 * @return void
	 */
	#[Group('response-body')]
	#[Test]
	#[TestWith(['<html>Not JSON</html>'], 'HTML')]
	#[TestWith(['{broken'], 'malformed JSON')]
	#[TestWith(['   '], 'whitespace')]
	public function optionalInvalidJsonIsRejected(string $body) : void
	{
		$response = new Response(200, [], $body);
		$this->expectException(ExpectationFailedException::class);

		APITester::checkBody($response, true, false, false);
	}

	/**
	 * Disabling assertions allows empty and invalid required content.
	 *
	 * @param string $body The unchecked body.
	 *
	 * @return void
	 */
	#[Group('response-body')]
	#[Test]
	#[TestWith([''], 'empty body')]
	#[TestWith(['<html>Not JSON</html>'], 'HTML')]
	#[TestWith(['{broken'], 'malformed JSON')]
	#[TestWith(['   '], 'whitespace')]
	public function disabledAssertionsReturnBody(string $body) : void
	{
		$response = new Response(200, [], $body);
		$content = APITester::checkBody($response, true, true, true, false);

		$this->assertSame($body, $content);
	}

	/**
	 * Optional valid JSON is returned without changing its content.
	 *
	 * @param string  $body          The valid JSON body.
	 * @param boolean $errorExpected Whether an error field is expected.
	 *
	 * @return void
	 */
	#[Group('response-body')]
	#[Test]
	#[TestWith(['{}', false], 'empty object')]
	#[TestWith(['[]', false], 'empty array')]
	#[TestWith(['0', false], 'zero')]
	#[TestWith(['{"success":true}', false], 'success object')]
	#[TestWith(['{"error":"missing"}', true], 'error object')]
	public function optionalValidJsonIsReturned(
		string $body,
		bool $errorExpected) : void
	{
		$response = new Response(200, [], $body);
		$content = APITester::checkBody($response, true, $errorExpected, false);

		$this->assertSame($body, $content);
	}

	/**
	 * Optional JSON content still enforces the expected error field.
	 *
	 * @param string  $body          The mismatched JSON body.
	 * @param boolean $errorExpected Whether an error field is expected.
	 *
	 * @return void
	 */
	#[Group('response-body')]
	#[Test]
	#[TestWith(['{"success":true}', true], 'missing error')]
	#[TestWith(['{"error":"failure"}', false], 'unexpected error')]
	public function optionalJsonChecksErrorField(
		string $body,
		bool $errorExpected) : void
	{
		$response = new Response(200, [], $body);
		$this->expectException(ExpectationFailedException::class);

		APITester::checkBody($response, true, $errorExpected, false);
	}

	/**
	 * The request flow passes optional content settings to validation.
	 *
	 * @param integer $status        The response status code.
	 * @param boolean $errorExpected Whether an HTTP error is expected.
	 *
	 * @return void
	 */
	#[Group('response-body')]
	#[Test]
	#[TestWith([200, false], 'successful request')]
	#[TestWith([404, true], 'expected HTTP error')]
	public function requestAllowsOptionalEmptyJson(
		int $status,
		bool $errorExpected) : void
	{
		$tester = new APITester('https://example.test');
		$response = new Response($status);
		$mockHandler = new MockHandler([$response]);
		$options = new TestOptions();
		$options->contentRequired = false;
		$options->errorExpected = $errorExpected;
		$options->guzzleAdditionalOptions = ['handler' => $mockHandler];

		$content = $tester->apiEndPointTest('GET', '/empty', null, $options);

		$this->assertSame('', $content);
		$this->assertSame($response, $tester->response);
	}
}
