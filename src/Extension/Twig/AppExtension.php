<?php

namespace App\Extension\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function __construct(
        #[Autowire(env: 'DEFAULT_URI')] private string $defaultUri,
        #[Autowire(env: 'SITE_NAME')] private string $siteName = '喵盟临时邮箱',
        #[Autowire(env: 'SITE_TAGLINE')] private string $siteTagline = '喵天下第一好！',
        #[Autowire(env: 'ADMIN_CONTACT')] private string $adminContact = '',
        #[Autowire(env: 'LINUXDO_CLIENT_ID')] private string $linuxdoClientId = '',
        #[Autowire(env: 'LINUXDO_CLIENT_SECRET')] private string $linuxdoClientSecret = '',
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('domain', [$this, 'getDomain']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('site_url', [$this, 'getSiteUrl']),
            new TwigFunction('site_name', [$this, 'getSiteName']),
            new TwigFunction('site_tagline', [$this, 'getSiteTagline']),
            new TwigFunction('admin_contact', [$this, 'getAdminContact']),
            new TwigFunction('linuxdo_login_enabled', [$this, 'isLinuxDoLoginEnabled']),
        ];
    }

    public function getDomain(string $url): ?string
    {
        return parse_url($url, PHP_URL_HOST);
    }

    public function getSiteUrl(string $path = ''): string
    {
        return rtrim($this->defaultUri, '/') . $path;
    }

    public function getSiteName(): string
    {
        return trim($this->siteName) !== '' ? trim($this->siteName) : '喵盟临时邮箱';
    }

    public function getSiteTagline(): string
    {
        return trim($this->siteTagline) !== '' ? trim($this->siteTagline) : '喵天下第一好！';
    }

    public function getAdminContact(): string
    {
        return trim($this->adminContact);
    }

    public function isLinuxDoLoginEnabled(): bool
    {
        return trim($this->linuxdoClientId) !== '' && trim($this->linuxdoClientSecret) !== '';
    }
}
