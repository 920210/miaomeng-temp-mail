<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * "LINUX DO Connect" OAuth2 login (authorization code flow).
 *
 * Setup: create an app at https://connect.linux.do/dash/sso and set
 * LINUXDO_CLIENT_ID / LINUXDO_CLIENT_SECRET (and LINUXDO_REDIRECT_URI if it differs from DEFAULT_URI + /connect/linuxdo/callback).
 */
final class LinuxDoConnectController extends AbstractController
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager,
        private TokenStorageInterface $tokenStorage,
        #[Autowire(env: 'LINUXDO_CLIENT_ID')] private string $clientId = '',
        #[Autowire(env: 'LINUXDO_CLIENT_SECRET')] private string $clientSecret = '',
        #[Autowire(env: 'LINUXDO_REDIRECT_URI')] private string $redirectUri = '',
        #[Autowire(env: 'LINUXDO_AUTHORIZE_URL')] private string $authorizeUrl = 'https://connect.linux.do/oauth2/authorize',
        #[Autowire(env: 'LINUXDO_TOKEN_URL')] private string $tokenUrl = 'https://connect.linux.do/oauth2/token',
        #[Autowire(env: 'LINUXDO_USERINFO_URL')] private string $userinfoUrl = 'https://connect.linux.do/api/user',
        #[Autowire(env: 'DEFAULT_URI')] private string $defaultUri = 'http://localhost',
    ) {
    }

    public function isConfigured(): bool
    {
        return trim($this->clientId) !== '' && trim($this->clientSecret) !== '';
    }

    #[Route('/connect/linuxdo', name: 'app_connect_linuxdo', methods: ['GET'])]
    public function start(Request $request): Response
    {
        if (!$this->isConfigured()) {
            return $this->redirect('/?login_error=' . rawurlencode('站点尚未配置 LINUX DO Connect（缺少 LINUXDO_CLIENT_ID / LINUXDO_CLIENT_SECRET）。'));
        }

        $state = bin2hex(random_bytes(24));
        $request->getSession()->set('linuxdo_oauth_state', $state);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'redirect_uri' => $this->resolveRedirectUri(),
            'state' => $state,
        ]);

        return $this->redirect($this->authorizeUrl . '?' . $query);
    }

    #[Route('/connect/linuxdo/callback', name: 'app_connect_linuxdo_callback', methods: ['GET'])]
    public function callback(Request $request): Response
    {
        if (!$this->isConfigured()) {
            return $this->redirect('/?login_error=' . rawurlencode('站点尚未配置 LINUX DO Connect。'));
        }

        $error = $request->query->get('error');
        if (is_string($error) && $error !== '') {
            return $this->redirect('/?login_error=' . rawurlencode('LINUX DO 授权被取消或失败：' . $error));
        }

        $code = $request->query->get('code');
        $state = $request->query->get('state');
        $expectedState = $request->getSession()->remove('linuxdo_oauth_state');

        if (!is_string($code) || $code === '' || !is_string($state) || !is_string($expectedState) || !hash_equals($expectedState, $state)) {
            return $this->redirect('/?login_error=' . rawurlencode('登录状态已失效，请重新点击登录。'));
        }

        try {
            $tokenResponse = $this->httpClient->request('POST', $this->tokenUrl, [
                'headers' => ['Accept' => 'application/json'],
                'body' => [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'redirect_uri' => $this->resolveRedirectUri(),
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                ],
                'timeout' => 15,
            ]);
            $tokenData = $tokenResponse->toArray(false);
            $accessToken = $tokenData['access_token'] ?? null;

            if (!is_string($accessToken) || $accessToken === '') {
                return $this->redirect('/?login_error=' . rawurlencode('换取访问令牌失败，请稍后重试。'));
            }

            $userResponse = $this->httpClient->request('GET', $this->userinfoUrl, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $accessToken,
                ],
                'timeout' => 15,
            ]);
            $profile = $userResponse->toArray(false);
        } catch (\Throwable) {
            return $this->redirect('/?login_error=' . rawurlencode('连接 LINUX DO 失败，请稍后重试。'));
        }

        $linuxdoId = isset($profile['id']) ? (string) $profile['id'] : '';
        if ($linuxdoId === '') {
            return $this->redirect('/?login_error=' . rawurlencode('LINUX DO 未返回用户标识。'));
        }

        $username = isset($profile['username']) ? (string) $profile['username'] : ('user_' . $linuxdoId);
        $displayName = isset($profile['name']) && is_string($profile['name']) && $profile['name'] !== '' ? $profile['name'] : $username;
        $avatarTemplate = isset($profile['avatar_template']) && is_string($profile['avatar_template']) ? $profile['avatar_template'] : null;
        $trustLevel = isset($profile['trust_level']) && is_numeric($profile['trust_level']) ? (int) $profile['trust_level'] : null;

        $user = $this->userRepository->findOneByLinuxdoId($linuxdoId);
        if ($user === null) {
            $user = new User();
            $user->setEmail(sprintf('linuxdo_%s@users.noreply.linux.do', $linuxdoId));
            $user->setRoles([User::ROLE_USER]);
            $user->setPassword(null);
            $user->setLinuxdoId($linuxdoId);
            $user->setCreatedAt(new \DateTimeImmutable());
            $this->entityManager->persist($user);
        }

        $user->setDisplayName($displayName);
        $user->setAvatarUrl($this->normalizeAvatarUrl($avatarTemplate));
        $user->setLinuxdoTrustLevel($trustLevel);
        $this->entityManager->flush();

        // Programmatic login on the main firewall.
        $token = new PostAuthenticationToken($user, 'main', $user->getRoles());
        $this->tokenStorage->setToken($token);

        if ($request->hasSession()) {
            $session = $request->getSession();
            $session->migrate(true);
            $session->set('_security_main', serialize($token));
        }

        return $this->redirect('/');
    }

    private function resolveRedirectUri(): string
    {
        if (trim($this->redirectUri) !== '') {
            return trim($this->redirectUri);
        }

        return rtrim($this->defaultUri, '/') . '/connect/linuxdo/callback';
    }

    private function normalizeAvatarUrl(?string $template): ?string
    {
        if ($template === null || trim($template) === '') {
            return null;
        }

        $url = str_replace('{size}', '120', trim($template));
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return 'https://linux.do' . (str_starts_with($url, '/') ? $url : '/' . $url);
    }
}
