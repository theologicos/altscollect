<?php
/**
 * Development Team directory configuration.
 *
 * Each entry describes one AltsCollect team member and links to their
 * independently hosted portfolio website (Netlify or InfinityFree).
 * Personal portfolios remain separate from the AltsCollect application.
 *
 * How to add or update a team member:
 * - 'name'          : Full display name (required).
 * - 'role'          : Project role/responsibility; leave '' if still pending.
 * - 'bio'           : Short professional introduction (2-3 sentences); leave '' if pending.
 * - 'portfolio_url' : Full https:// URL of their Netlify/InfinityFree site; leave '' if pending.
 * - 'platform'      : Optional host label (e.g. 'Netlify', 'InfinityFree'); leave '' if omitted.
 * - 'avatar'        : Optional image path relative to public/ (e.g. '/assets/images/team/name.jpg'),
 *                     or null to render an initials badge automatically.
 */

return [
    [
        'name'          => 'Theodore Adanza',
        'role'          => 'Lead Developer',
        'bio'           => '',
        'portfolio_url' => '',
        'platform'      => '',
        'avatar'        => null,
    ],
    [
        'name'          => 'Josh Que',
        'role'          => 'Frontend Developer',
        'bio'           => '',
        'portfolio_url' => 'https://josh-que-portfolio.page.gd/',
        'platform'      => 'InfinityFree',
        'avatar'        => null,
    ],
    [
        'name'          => 'Josh Hebron',
        'role'          => '',
        'bio'           => '',
        'portfolio_url' => '',
        'platform'      => '',
        'avatar'        => null,
    ],
    [
        'name'          => 'Johan Buenaventura',
        'role'          => 'Frontend Developer',
        'bio'           => '',
        'portfolio_url' => 'https://johan-resume.page.gd',
        'platform'      => 'InfinityFree',
        'avatar'        => null,
    ],
    [
        'name'          => 'Neithan Deniel B Gula',
        'role'          => 'Backend / Database',
        'bio'           => '',
        'portfolio_url' => 'https://nitanportfolio.freedev.app/portfolio/',
        'platform'      => 'InfinityFree',
        'avatar'        => null,
    ],
    [
        'name'          => 'Kurt Philip Senalde',
        'role'          => 'Frontend Developer',
        'bio'           => '',
        'portfolio_url' => 'https://kurtportfolio.infinityfree.io',
        'platform'      => 'InfinityFree',
        'avatar'        => null,
    ],
];
