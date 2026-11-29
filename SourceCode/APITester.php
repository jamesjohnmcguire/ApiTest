<?php

/**
 * An end to end API tester.
 *
 * @package   APITest
 * @author    James John McGuire <jamesjohnmcguire@gmail.com>
 * @copyright 2023 - 2026 James John McGuire <jamesjohnmcguire@gmail.com>
 * @license   MIT https://opensource.org/licenses/MIT
 * @version   1.9.44
 * @link      https://github.com/jamesjohnmcguire/ApiTest
 */

declare(strict_types=1);

namespace DigitalZenWorks\ApiTest;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Utils;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

// phpcs:disable Universal.UseStatements.DisallowUseFunction.FoundWithoutAlias
use function PHPUnit\Framework\assertArrayHasKey;
use function PHPUnit\Framework\assertArrayNotHasKey;
use function PHPUnit\Framework\assertEquals;
use function PHPUnit\Framework\assertJson;
use function PHPUnit\Framework\assertNotEmpty;
use function PHPUnit\Framework\assertNotEquals;

// phpcs:enable Universal.UseStatements.DisallowUseFunction.FoundWithoutAlias

/**
 * API Tester class.
 *
 * Contains all the automated API tests.
 */
class APITester
{
	/**
	 * The history container.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	public array $history = [];

	/**
	 * The complete response object.
	 *
	 * @var \Psr\Http\Message\ResponseInterface
	 */
	public \Psr\Http\Message\ResponseInterface $response;

	/**
	 * Guzzle client object.
	 *
	 * @var Client
	 */
	public Client $client;

	/**
	 * Cookie jar object.
	 *
	 * @var \GuzzleHttp\Cookie\CookieJar
	 */
	public \GuzzleHttp\Cookie\CookieJar $cookieJar;

	/**
	 * Response content data type.
	 *
	 * @var string
	 */
	private string $responseContentType;

	/**
	 * Request content data type.
	 *
	 * @var string
	 */
	private string $requestContentType;

	/**
	 * Constructor method.
	 *
	 * @param string $host                The host for the tests.
	 * @param string $requestContentType  The request data type.
	 * @param string $responseContentType The response data type.
	 */
	public function __construct(
		string $host,
		string $requestContentType = 'application/json',
		string $responseContentType = 'application/json')
	{
		$this->requestContentType = $requestContentType;
		$this->responseContentType = $responseContentType;

		$this->cookieJar = new \GuzzleHttp\Cookie\CookieJar();

		// Track the history of requests.
		$handlerStack = $this->getHandlerStack();

		$options =
		[
			'base_uri' => $host,
			'cookies'  => $this->cookieJar,
			'handler'  => $handlerStack,
			'headers'  =>
			[
				'Content-Type' => $this->requestContentType,
				'Accept'       => $this->responseContentType
			]
		];

		$this->client = new Client($options);
	}

	/**
	 * Api end point test method.
	 *
	 * @param string                   $method      The HTTP method to use.
	 * @param string                   $endPoint    The API end point.
	 * @param null|string|array<mixed> $data        The JSON or form data to
	 *                                              process.  Can be null,
	 *                                              string, or various array
	 *                                              structures.
	 * @param TestOptions              $testOptions The options object.
	 *                                              Contains various options.
	 *
	 * @throws RequestException If the request fails without a response.
	 * @throws \Exception       If request processing fails.
	 *
	 * @return string
	 */
	public function apiEndPointTest(
		string $method,
		string $endPoint,
		null | string | array $data = null,
		TestOptions $testOptions = new TestOptions()) : string
	{
		$options = $this->getGuzzleOptions($data, $testOptions);
		$request = new Request($method, $endPoint);
		$requestException = null;

		try
		{
			$response = $this->client->send($request, $options);
		}
		catch (RequestException $exception)
		{
			$response = $exception->getResponse();

			if ($response === null)
			{
				throw $exception;
			}

			$requestException = $exception;
		}
		catch (\Exception $exception)
		{
			if ($testOptions->errorExpected === false)
			{
				$class = get_class($exception);
				echo "Unexpected Exception class: $class\n";
			}

			throw $exception;
		}

		$responseContent = $this->checkResponse($response, $testOptions);

		if ($requestException !== null)
		{
			self::displayException($requestException, $responseContent);
		}

		return $responseContent;
	}

	/**
	 * Test API end point method.
	 *
	 * @param string                   $method          The HTTP method to use.
	 * @param string                   $endPoint        The API end point.
	 * @param null|string|array<mixed> $data            The JSON data to
	 *                                                  process.
	 * @param boolean|string           $dataType        The data type.  True,
	 *                                                  if it is multipart form
	 *                                                  data. Implying some of
	 *                                                  the data may be binary.
	 *                                                  If it is a string, the
	 *                                                  string indicates the
	 *                                                  type of data ('body',
	 *                                                  'json', 'form_params').
	 * @param boolean                  $isError         Indicates whether an
	 *                                                  error is expected or
	 *                                                  not.
	 * @param boolean                  $errorRequired   Indicates whether an
	 *                                                  error field is expected
	 *                                                  in the response or not.
	 * @param boolean                  $contentRequired Indicates whether
	 *                                                  content is required in
	 *                                                  the response body.
	 *
	 * @return string
	 *
	 * @deprecated since v1.6.32, use apiEndPointTest() instead.
	 */
	public function testApiEndPoint(
		string $method,
		string $endPoint,
		null | array | string $data,
		bool | string $dataType = false,
		bool $isError = false,
		bool $errorRequired = false,
		bool $contentRequired = true) : string
	{
		$options = new TestOptions();

		$options->contentRequired = $contentRequired;

		if ($dataType === true)
		{
			$options->requestDataType = 'multipart';
		}

		$isString = is_string($dataType);

		if ($isString === true)
		{
			$options->requestDataType = $dataType;
		}

		if ($isError === true || $errorRequired === true)
		{
			$options->errorExpected = true;
		}

		return $this->apiEndPointTest($method, $endPoint, $data, $options);
	}

	/**
	 * Check body method.
	 *
	 * @param ResponseInterface $response        The PSR7 response object.
	 * @param boolean           $expectedJson    Indicates whether the body is
	 *                                           expected to be json or not.
	 * @param boolean           $errorExpected   Indicates whether an error
	 *                                           field is expected in the
	 *                                           response or not.
	 * @param boolean           $contentRequired Indicates whether content is
	 *                                           required in the response body.
	 * @param boolean           $tryBasicAsserts Indicates whether to try
	 *                                           running basic asserts or not.
	 *
	 * @return string
	 */
	public static function checkBody(
		ResponseInterface $response,
		bool $expectedJson = true,
		bool $errorExpected = false,
		bool $contentRequired = true,
		bool $tryBasicAsserts = true) : string
	{
		$stream = $response->getBody();
		$body = self::readResponseBody($stream);

		if ($body !== '' || $contentRequired === true)
		{
			if ($expectedJson === true)
			{
				if ($tryBasicAsserts === true)
				{
					assertJson($body);
				}

				$data = json_decode($body, true);
			}
			else
			{
				$data = $body;
			}

			if ($contentRequired === true && $tryBasicAsserts === true)
			{
				assertNotEmpty($data);
			}

			$isArray = is_array($data);

			if ($isArray === true && $tryBasicAsserts === true)
			{
				if ($errorExpected === false)
				{
					assertArrayNotHasKey('error', $data);
				}
				else
				{
					assertArrayHasKey('error', $data);
				}
			}
		}

		return $body;
	}

	/**
	 * Check status method.
	 *
	 * @param \Psr\Http\Message\ResponseInterface $response        The PSR7
	 *                                                             response
	 *                                                             object.
	 * @param boolean                             $errorExpected   Indicates
	 *                                                             whether an
	 *                                                             error is
	 *                                                             expected or
	 *                                                             not.
	 * @param boolean                             $tryBasicAsserts Indicates
	 *                                                             whether to
	 *                                                             try running
	 *                                                             basic asserts
	 *                                                             or not.
	 *
	 * @return integer
	 */
	public static function checkStatus(
		ResponseInterface $response,
		bool $errorExpected = false,
		bool $tryBasicAsserts = true) : int
	{
		$status = $response->getStatusCode();

		if ($tryBasicAsserts === true)
		{
			if ($errorExpected === true)
			{
				assertNotEquals(200, $status);
			}
			else
			{
				assertEquals(200, $status);
			}
		}

		return $status;
	}

	/**
	 * Read a seekable body in full and restore its original position.
	 * Nonseekable streams are consumed from their current position.
	 *
	 * @param StreamInterface $stream The response body stream.
	 *
	 * @return string
	 */
	private static function readResponseBody(StreamInterface $stream) : string
	{
		$isSeekable = $stream->isSeekable();

		if ($isSeekable === true)
		{
			$position = $stream->tell();

			try
			{
				$stream->rewind();
				$body = $stream->getContents();
			}
			finally
			{
				$stream->seek($position);
			}
		}
		else
		{
			$body = $stream->getContents();
		}

		return $body;
	}

	/**
	 * Store and validate a response from either a request or an exception.
	 *
	 * @param ResponseInterface $response    The received response.
	 * @param TestOptions       $testOptions The request assertions to apply.
	 *
	 * @return string
	 */
	private function checkResponse(
		ResponseInterface $response,
		TestOptions $testOptions) : string
	{
		$this->response = $response;

		if ($this->responseContentType === 'application/json')
		{
			$expectedJson = true;
		}
		else
		{
			$expectedJson = false;
		}

		self::checkStatus(
			$response,
			$testOptions->errorExpected,
			$testOptions->tryBasicAsserts);

		$result = self::checkBody(
			$response,
			$expectedJson,
			$testOptions->errorExpected,
			$testOptions->contentRequired,
			$testOptions->tryBasicAsserts);

		return $result;
	}

	/**
	 * Display exception details without reading the response stream again.
	 *
	 * @param RequestException $exception       The exception to process.
	 * @param string           $responseContent The captured response body.
	 *
	 * @return void
	 */
	private static function displayException(
		RequestException $exception,
		string $responseContent) : void
	{
		$class = get_class($exception);
		echo "Exception class: $class\n";
		$response = $exception->getResponse();

		if ($response !== null)
		{
			$message = $response->getReasonPhrase();
			$code = $response->getStatusCode();
			echo "Exception code: $code\t$message\n";

			if ($code !== 404)
			{
				echo $responseContent;
			}
		}
	}

	/**
	 * Get guzzle options.
	 *
	 * @param null|string|array<mixed> $data        The JSON data to process.
	 * @param TestOptions              $testOptions The options object.
	 *                                              Contains various options.
	 *
	 * @return array<string, mixed>
	 */
	private function getGuzzleOptions(
		null | array | string $data,
		TestOptions $testOptions) : array
	{
		$options = [];

		if ($data !== null &&
			($testOptions->requestDataType === 'body' ||
			$testOptions->requestDataType === 'form_params' ||
			$testOptions->requestDataType === 'json' ||
			$testOptions->requestDataType === 'multipart'))
		{
			$options = [$testOptions->requestDataType => $data];
		}

		if ($testOptions->errorExpected === true)
		{
			// Disable throwing exceptions on an HTTP protocol errors.
			$options['http_errors'] = false;
		}

		$additionalOptions = $testOptions->guzzleAdditionalOptions;
		$exists = !empty($additionalOptions);

		if ($exists === true)
		{
			foreach ($additionalOptions as $key => $option)
			{
				$options[$key] = $option;
			}
		}

		$options['headers'] = $this->getRequestHeaders(
			$options['headers'] ?? [],
			$testOptions->userAgent);

		return $options;
	}

	/**
	 * Validate headers and apply the configured User-Agent.
	 *
	 * @param mixed  $headers   The supplied Guzzle headers option.
	 * @param string $userAgent The User-Agent to apply.
	 *
	 * @throws \InvalidArgumentException If headers are not an array.
	 *
	 * @return array<array-key, mixed>
	 */
	private function getRequestHeaders(mixed $headers, string $userAgent) : array
	{
		if (is_array($headers) === false)
		{
			throw new \InvalidArgumentException('headers must be an array');
		}

		$headers = Utils::caselessRemove(['User-Agent'], $headers);
		$headers['User-Agent'] = $userAgent;

		return $headers;
	}

	// phpcs:disable Squiz.Commenting.BlockComment.WrongStart
	// phpcs:disable Squiz.Commenting.InlineComment.DocBlock
	/**
	 * Get handler stack.
	 *
	 * @return HandlerStack
	 */
	private function getHandlerStack() : HandlerStack
	{
		$handlerStack = HandlerStack::create();

		/**
		 * @var array<int, array<string, mixed>> $history
		 */
		$history = &$this->history;
		$handlerStack->push(Middleware::history($history));

		return $handlerStack;
	}
	// phpcs:enable Squiz.Commenting.BlockComment.WrongStart
	// phpcs:enable Squiz.Commenting.InlineComment.DocBlock
}
