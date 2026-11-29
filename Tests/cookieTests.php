<?php

/**
 * Cookie request and persistence tests.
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
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\RequestInterface;

// phpcs:disable Squiz.Classes.ClassFileName.NoMatch -- camelCase filename.
/**
 * Exercise real cookie middleware using a deterministic transport.
 */
final class CookieTests extends AbstractTestBase
{
	// phpcs:enable Squiz.Classes.ClassFileName.NoMatch

	/**
	 * API tester used for each cookie scenario.
	 *
	 * @var APITester
	 */
	private APITester $tester;

	/**
	 * Transport recording the outgoing request.
	 *
	 * @var MockHandler
	 */
	private MockHandler $mockHandler;

	/**
	 * Request options retaining Guzzle cookie middleware.
	 *
	 * @var TestOptions
	 */
	private TestOptions $options;

	/**
	 * A supplied cookie jar is used instead of the default jar.
	 *
	 * @return void
	 */
	#[Group('cookies')]
	#[Test]
	public function suppliedCookiesReachOutgoingRequest() : void
	{
		$response = new Response(200, [], '{"success":true}');
		$this->configureResponses([$response]);
		$jar = CookieJar::fromArray(['session' => 'custom'], 'example.test');
		$this->options->guzzleAdditionalOptions['cookies'] = $jar;

		$this->tester->apiEndPointTest('GET', '/account', null, $this->options);

		$request = $this->getLastRequest();
		$this->assertSame('session=custom', $request->getHeaderLine('Cookie'));
		$this->assertSame([], $this->tester->cookieJar->toArray());
	}

	/**
	 * Response cookies persist in the default jar and reach later requests.
	 *
	 * @return void
	 */
	#[Group('cookies')]
	#[Test]
	public function responseCookiesPersistAcrossRequests() : void
	{
		$headers = ['Set-Cookie' => 'session=abc123; Path=/; HttpOnly'];
		$login = new Response(200, $headers, '{"success":true}');
		$account = new Response(200, [], '{"success":true}');
		$this->configureResponses([$login, $account]);

		$this->tester->apiEndPointTest('GET', '/login', null, $this->options);

		$request = $this->getLastRequest();
		$uri = (string) $request->getUri();
		$this->assertSame('https://example.test/login', $uri);
		$this->assertFalse($request->hasHeader('Cookie'));
		$cookie = $this->tester->cookieJar->getCookieByName('session');
		$this->assertNotNull($cookie);
		$this->assertSame('abc123', $cookie->getValue());

		$this->tester->apiEndPointTest('GET', '/account', null, $this->options);

		$request = $this->getLastRequest();
		$uri = (string) $request->getUri();
		$this->assertSame('https://example.test/account', $uri);
		$this->assertSame('session=abc123', $request->getHeaderLine('Cookie'));
	}

	/**
	 * Cookies scoped to one host are not sent to another host.
	 *
	 * @return void
	 */
	#[Group('cookies')]
	#[Test]
	public function cookiesAreNotSentToOtherHosts() : void
	{
		$response = new Response(200, [], '{"success":true}');
		$this->configureResponses([$response]);
		$jar = CookieJar::fromArray(['session' => 'private'], 'example.test');
		$this->options->guzzleAdditionalOptions['cookies'] = $jar;

		$this->tester->apiEndPointTest(
			'GET',
			'https://other.test/account',
			null,
			$this->options);

		$request = $this->getLastRequest();
		$this->assertFalse($request->hasHeader('Cookie'));
	}

	/**
	 * Configure mock responses beneath the normal Guzzle middleware.
	 *
	 * @param array<Response> $responses The response queue.
	 *
	 * @return void
	 */
	private function configureResponses(array $responses) : void
	{
		$this->tester = new APITester('https://example.test');
		$this->mockHandler = new MockHandler($responses);
		$stack = HandlerStack::create($this->mockHandler);
		$this->options = new TestOptions();
		$this->options->guzzleAdditionalOptions = ['handler' => $stack];
	}

	/**
	 * Retrieve the actual outgoing request recorded by the mock transport.
	 *
	 * @return RequestInterface
	 */
	private function getLastRequest() : RequestInterface
	{
		$request = $this->mockHandler->getLastRequest();
		$this->assertInstanceOf(RequestInterface::class, $request);

		return $request;
	}
}
