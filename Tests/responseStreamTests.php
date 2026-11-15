<?php

/**
 * Response stream inspection tests.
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
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;

// phpcs:disable Squiz.Classes.ClassFileName.NoMatch -- camelCase filename.
/**
 * Verify repeatable reads and preservation of response stream positions.
 */
final class ResponseStreamTests extends AbstractTestBase
{
	// phpcs:enable Squiz.Classes.ClassFileName.NoMatch

	/**
	 * Repeated inspection returns the whole body from any initial position.
	 *
	 * @param integer $position The stream position to preserve.
	 *
	 * @return void
	 */
	#[Group('response-stream')]
	#[Test]
	#[TestWith([0], 'start')]
	#[TestWith([5], 'partially read')]
	#[TestWith([15], 'end')]
	public function seekableBodyReadsPreservePosition(int $position) : void
	{
		$body = '{"result":true}';
		$stream = Utils::streamFor($body);
		$stream->seek($position);
		$response = new Response(200, [], $stream);

		$firstRead = APITester::checkBody($response);
		$this->assertSame($body, $firstRead);
		$this->assertSame($position, $stream->tell());

		$secondRead = APITester::checkBody($response);
		$this->assertSame($body, $secondRead);
		$this->assertSame($position, $stream->tell());
	}

	/**
	 * Optional empty seekable bodies can also be checked repeatedly.
	 *
	 * @return void
	 */
	#[Group('response-stream')]
	#[Test]
	public function emptySeekableBodyCanBeReadRepeatedly() : void
	{
		$response = new Response(200);
		$firstRead = APITester::checkBody($response, true, false, false);
		$secondRead = APITester::checkBody($response, true, false, false);

		$this->assertSame('', $firstRead);
		$this->assertSame('', $secondRead);
		$this->assertSame(0, $response->getBody()->tell());
	}

	/**
	 * Validation failure leaves the response stream position unchanged.
	 *
	 * @return void
	 */
	#[Group('response-stream')]
	#[Test]
	public function validationFailurePreservesPosition() : void
	{
		$stream = Utils::streamFor('{broken');
		$stream->seek(3);
		$response = new Response(200, [], $stream);
		$this->expectException(ExpectationFailedException::class);

		try
		{
			APITester::checkBody($response);
		}
		finally
		{
			$this->assertSame(3, $stream->tell());
		}
	}

	/**
	 * A read failure restores the stream position and propagates.
	 *
	 * @throws \RuntimeException When the simulated body read fails.
	 *
	 * @return void
	 */
	#[Group('response-stream')]
	#[Test]
	public function readFailurePreservesPosition() : void
	{
		$stream = Utils::streamFor('{"result":true}');
		$stream->seek(5);
		$exception = new \RuntimeException('Body read failed');
		$functions =
		[
			'getContents' => static fn () : string => throw $exception
		];
		$failingStream = FnStream::decorate($stream, $functions);
		$response = new Response(200, [], $failingStream);
		$this->expectExceptionObject($exception);

		try
		{
			APITester::checkBody($response);
		}
		finally
		{
			$this->assertSame(5, $stream->tell());
		}
	}

	/**
	 * Nonseekable bodies are read once from their current position.
	 *
	 * @param integer $prefixLength The number of bytes already consumed.
	 *
	 * @return void
	 */
	#[Group('response-stream')]
	#[Test]
	#[TestWith([0], 'unread')]
	#[TestWith([4], 'partially read')]
	public function nonseekableBodyReadsRemainingContent(int $prefixLength) : void
	{
		$body = 'complete response';
		$baseStream = Utils::streamFor($body);
		$stream = new NoSeekStream($baseStream);

		if ($prefixLength > 0)
		{
			$stream->read($prefixLength);
		}

		$response = new Response(200, [], $stream);
		$content = APITester::checkBody($response, false);
		$this->assertSame(substr($body, $prefixLength), $content);
		$this->assertTrue($stream->eof());

		$secondRead = APITester::checkBody($response, false, false, false);
		$this->assertSame('', $secondRead);
	}

	/**
	 * Nonseekable streams do not need to support position reporting.
	 *
	 * @throws \RuntimeException If the position callback is invoked.
	 *
	 * @return void
	 */
	#[Group('response-stream')]
	#[Test]
	public function nonseekableBodyDoesNotRequirePosition() : void
	{
		$baseStream = Utils::streamFor('remaining content');
		$stream = new NoSeekStream($baseStream);
		$exception = new \RuntimeException('Position is unavailable');
		$functions =
		[
			'tell' => static fn () : int => throw $exception
		];
		$decoratedStream = FnStream::decorate($stream, $functions);
		$response = new Response(200, [], $decoratedStream);

		$content = APITester::checkBody($response, false);

		$this->assertSame('remaining content', $content);
	}

	/**
	 * Request validation leaves the stored response available for inspection.
	 *
	 * @return void
	 */
	#[Group('response-stream')]
	#[Test]
	public function requestPreservesResponseForInspection() : void
	{
		$body = '{"result":true}';
		$tester = new APITester('https://example.test');
		$response = new Response(200, [], $body);
		$mockHandler = new MockHandler([$response]);
		$options = new TestOptions();
		$options->guzzleAdditionalOptions = ['handler' => $mockHandler];

		$content = $tester->apiEndPointTest('GET', '/body', null, $options);
		$inspectedContent = APITester::checkBody($tester->response);
		$this->assertSame($body, $content);
		$this->assertSame($body, $inspectedContent);
		$this->assertSame(0, $tester->response->getBody()->tell());
		$this->assertSame($body, $tester->response->getBody()->getContents());
	}
}
