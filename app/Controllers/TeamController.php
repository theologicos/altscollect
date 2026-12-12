<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Roles;

/**
 * TeamController — public Development Team directory (GET /team).
 *
 * Accessible without authentication so instructors and visitors can view the
 * project team and open each member's separately deployed portfolio website.
 */
class TeamController extends Controller
{
    public function index(Request $request): void
    {
        $rawMembers = require BASE_PATH . '/config/team.php';
        $members = [];
        $livePortfolioCount = 0;

        foreach ($rawMembers as $entry) {
            $name = trim((string) ($entry['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $role = trim((string) ($entry['role'] ?? ''));
            $bio = trim((string) ($entry['bio'] ?? ''));
            $portfolioUrl = $this->normalizePortfolioUrl((string) ($entry['portfolio_url'] ?? ''));
            $platform = trim((string) ($entry['platform'] ?? ''));
            $avatar = trim((string) ($entry['avatar'] ?? ''));

            if ($portfolioUrl !== '') {
                $livePortfolioCount++;
            }

            $members[] = [
                'name'          => $name,
                'initials'      => $this->computeInitials($name),
                'role'          => $role,
                'role_pending'  => $role === '',
                'bio'           => $bio,
                'bio_pending'   => $bio === '',
                'portfolio_url' => $portfolioUrl,
                'has_portfolio' => $portfolioUrl !== '',
                'platform'      => $platform,
                'avatar'        => $avatar !== '' ? $avatar : null,
            ];
        }

        $authUser  = $request->session()->get('user');
        $signedIn  = is_array($authUser);
        $userRole  = $signedIn ? (string) ($authUser['role'] ?? Roles::CASHIER) : '';
        $homePath  = $signedIn ? Roles::homePath($userRole) : '/login';
        $homeLabel = $signedIn ? ($userRole === Roles::CASHIER ? 'Cashier Desk' : 'Dashboard') : 'Sign in';

        $this->view('team/index', [
            'members'            => $members,
            'totalMembers'       => count($members),
            'livePortfolioCount' => $livePortfolioCount,
            'signedIn'           => $signedIn,
            'homePath'           => $homePath,
            'homeLabel'          => $homeLabel,
        ]);
    }

    private function normalizePortfolioUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        if (!filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return '';
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if ($scheme !== 'https' && $scheme !== 'http') {
            return '';
        }

        return $trimmed;
    }

    private function computeInitials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));

        if ($parts === []) {
            return 'TM';
        }

        $first = strtoupper(substr($parts[0], 0, 1));
        if (count($parts) === 1) {
            return $first;
        }

        $last = strtoupper(substr($parts[count($parts) - 1], 0, 1));

        return $first . $last;
    }
}
