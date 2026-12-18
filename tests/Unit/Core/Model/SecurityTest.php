<?php

declare(strict_types=1);

namespace KaririCode\OpenApi\Tests\Unit\Core\Model;

use KaririCode\OpenApi\Core\Model\OAuthFlow;
use KaririCode\OpenApi\Core\Model\SecurityRequirement;
use KaririCode\OpenApi\Core\Model\SecurityScheme;
use KaririCode\OpenApi\Enum\ParameterLocation;
use KaririCode\OpenApi\Exception\DocumentException;
use KaririCode\OpenApi\Exception\EmptyTextException;
use KaririCode\OpenApi\Exception\InvalidSecuritySchemeException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(SecurityScheme::class)]
#[CoversClass(OAuthFlow::class)]
#[CoversClass(SecurityRequirement::class)]
final class SecurityTest extends TestCase
{
    #[Test]
    public function eachSchemeTypeSetsItsOwnFields(): void
    {
        $key = SecurityScheme::apiKey('X-API-Key', ParameterLocation::Header, 'Issued per client');
        $http = SecurityScheme::http('basic');
        $bearer = SecurityScheme::bearer('JWT', 'Signed token');
        $tls = SecurityScheme::mutualTls('Client certificates');
        $oidc = SecurityScheme::openIdConnect('https://auth.example.com/.well-known/openid-configuration');

        self::assertSame(['apiKey', 'X-API-Key', ParameterLocation::Header, 'Issued per client', null], [$key->type, $key->name, $key->in, $key->description, $key->scheme]);
        self::assertSame(['http', 'basic', null], [$http->type, $http->scheme, $http->bearerFormat]);
        self::assertSame(['http', 'bearer', 'JWT', 'Signed token'], [$bearer->type, $bearer->scheme, $bearer->bearerFormat, $bearer->description]);
        self::assertSame(['mutualTLS', 'Client certificates', []], [$tls->type, $tls->description, $tls->flows]);
        self::assertSame(['openIdConnect', 'https://auth.example.com/.well-known/openid-configuration'], [$oidc->type, $oidc->openIdConnectUrl]);
        self::assertSame(['bearer', null], [SecurityScheme::bearer()->scheme, SecurityScheme::bearer()->bearerFormat]);
    }

    #[Test]
    public function anApiKeyDoesNotTravelInThePath(): void
    {
        $this->expectExceptionObject(InvalidSecuritySchemeException::apiKeyInPath());

        SecurityScheme::apiKey('key', ParameterLocation::Path);
    }

    #[Test]
    public function requiredTextsOfTheSchemesAreNotEmpty(): void
    {
        $cases = [
            'name' => static fn(): SecurityScheme => SecurityScheme::apiKey('', ParameterLocation::Query),
            'scheme' => static fn(): SecurityScheme => SecurityScheme::http(''),
            'bearerFormat' => static fn(): SecurityScheme => SecurityScheme::bearer(''),
            'openIdConnectUrl' => static fn(): SecurityScheme => SecurityScheme::openIdConnect(''),
            'description' => static fn(): SecurityScheme => SecurityScheme::mutualTls(''),
        ];

        foreach ($cases as $field => $build) {
            try {
                $build();
                self::fail($field . ' cannot be empty');
            } catch (DocumentException $e) {
                self::assertSame("[OA_3800] SecurityScheme needs a non-empty {$field}.", $e->getMessage());
            }
        }
    }

    #[Test]
    public function oauth2KeepsItsFlows(): void
    {
        $flows = [
            'implicit' => new OAuthFlow(authorizationUrl: 'https://a.example.com/authorize', scopes: ['read' => 'Read']),
            'password' => new OAuthFlow(tokenUrl: 'https://a.example.com/token'),
            'clientCredentials' => new OAuthFlow(tokenUrl: 'https://a.example.com/token', refreshUrl: 'https://a.example.com/refresh'),
            'authorizationCode' => new OAuthFlow('https://a.example.com/authorize', 'https://a.example.com/token', scopes: ['write' => '']),
        ];
        $scheme = SecurityScheme::oauth2($flows, 'OAuth');

        self::assertSame(['oauth2', 'OAuth', $flows], [$scheme->type, $scheme->description, $scheme->flows]);
        self::assertSame('https://a.example.com/refresh', $flows['clientCredentials']->refreshUrl);
    }

    /**
     * @return iterable<string, array{array<string, OAuthFlow>, InvalidSecuritySchemeException}>
     */
    public static function brokenFlows(): iterable
    {
        yield 'no flow' => [[], InvalidSecuritySchemeException::withoutFlows()];
        yield 'unknown flow' => [['device' => new OAuthFlow(tokenUrl: 't')], InvalidSecuritySchemeException::unknownFlow('device')];
        yield 'implicit without authorization' => [['implicit' => new OAuthFlow(tokenUrl: 't')], InvalidSecuritySchemeException::flowWithoutAuthorizationUrl('implicit')];
        yield 'password without token' => [['password' => new OAuthFlow(authorizationUrl: 'a')], InvalidSecuritySchemeException::flowWithoutTokenUrl('password')];
        yield 'client credentials without token' => [['clientCredentials' => new OAuthFlow()], InvalidSecuritySchemeException::flowWithoutTokenUrl('clientCredentials')];
        yield 'code without token' => [['authorizationCode' => new OAuthFlow(authorizationUrl: 'a')], InvalidSecuritySchemeException::flowWithoutTokenUrl('authorizationCode')];
        yield 'code without authorization' => [['authorizationCode' => new OAuthFlow(tokenUrl: 't')], InvalidSecuritySchemeException::flowWithoutAuthorizationUrl('authorizationCode')];
    }

    /**
     * @param array<string, OAuthFlow> $flows
     */
    #[Test]
    #[DataProvider('brokenFlows')]
    public function aBrokenFlowIsRefused(array $flows, InvalidSecuritySchemeException $expected): void
    {
        $this->expectExceptionObject($expected);

        SecurityScheme::oauth2($flows);
    }

    #[Test]
    public function aFlowRefusesEmptyUrlsAndScopeNames(): void
    {
        foreach (['authorizationUrl', 'tokenUrl', 'refreshUrl'] as $field) {
            try {
                new OAuthFlow(...[$field => '']);
                self::fail($field . ' cannot be empty');
            } catch (DocumentException $e) {
                self::assertSame("[OA_3800] OAuthFlow needs a non-empty {$field}.", $e->getMessage());
            }
        }

        $this->expectExceptionObject(EmptyTextException::in('OAuthFlow', 'scope name'));

        new OAuthFlow(tokenUrl: 't', scopes: ['read' => 'Read', '' => 'Nothing']);
    }

    #[Test]
    public function aRequirementNamesSchemesWithTheirScopes(): void
    {
        self::assertSame(['oauth' => ['read', 'write'], 'key' => []], new SecurityRequirement(['oauth' => ['read', 'write'], 'key' => []])->schemes);
        self::assertSame([], new SecurityRequirement()->schemes);

        try {
            new SecurityRequirement(['' => []]);
            self::fail('a scheme name cannot be empty');
        } catch (DocumentException $e) {
            self::assertSame('[OA_3800] SecurityRequirement needs a non-empty scheme name.', $e->getMessage());
        }

        $this->expectExceptionObject(EmptyTextException::in('SecurityRequirement', 'scope'));

        new SecurityRequirement(['oauth' => ['read', '']]);
    }
}
