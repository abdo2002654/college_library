<?php
$navigationGroups = [
    [
        "label" => "Workspace",
        "links" => [
            [
                "key" => "dashboard",
                "label" => "Overview",
                "href" => $navPrefix . "index.php",
                "icon" => '<rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect>'
            ],
            [
                "key" => "issue",
                "label" => "Issue books",
                "href" => $navPrefix . "auth/issue_book.php",
                "icon" => '<path d="M12 5v14"></path><path d="M5 12h14"></path>'
            ],
            [
                "key" => "return",
                "label" => "Returns",
                "href" => $navPrefix . "auth/return_book.php",
                "icon" => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"></path><path d="M3 3v5h5"></path><path d="M12 7v5l3 2"></path>'
            ],
            [
                "key" => "students",
                "label" => "Students",
                "href" => $navPrefix . "auth/manage_students.php",
                "icon" => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="10" cy="7" r="4"></circle><path d="M20 8v6"></path><path d="M23 11h-6"></path>'
            ]
        ]
    ],
    [
        "label" => "Collection",
        "links" => [
            [
                "key" => "books",
                "label" => "Books",
                "href" => $navPrefix . "auth/manage_books.php",
                "icon" => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>'
            ],
            [
                "key" => "categories",
                "label" => "Categories",
                "href" => $navPrefix . "auth/manage_categories.php",
                "icon" => '<path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>'
            ]
        ]
    ],
];

if (currentUserIsAdmin()) {
    $navigationGroups[] = [
        "label" => "Administration",
        "links" => [
            [
                "key" => "profile",
                "label" => "My profile",
                "href" => $navPrefix . "auth/profile.php",
                "icon" => '<circle cx="12" cy="8" r="4"></circle><path d="M5 21a7 7 0 0 1 14 0"></path>'
            ],
            [
                "key" => "librarians",
                "label" => "Librarians",
                "href" => $navPrefix . "auth/manage_users.php",
                "icon" => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="10" cy="7" r="4"></circle><path d="M20 21v-2a4 4 0 0 0-3-3.87"></path><path d="M17 3.13a4 4 0 0 1 0 7.75"></path>'
            ]
        ]
    ];
} else {
    $navigationGroups[] = [
        "label" => "Administration",
        "links" => [
            [
                "key" => "profile",
                "label" => "My profile",
                "href" => $navPrefix . "auth/profile.php",
                "icon" => '<circle cx="12" cy="8" r="4"></circle><path d="M5 21a7 7 0 0 1 14 0"></path>'
            ]
        ]
    ];
}
$currentLibrarian = htmlspecialchars($_SESSION["full_name"] ?? "Librarian", ENT_QUOTES, "UTF-8");
$languageTarget = languageToggleTarget();
$languageUrl = htmlspecialchars(languageToggleUrl($languageTarget), ENT_QUOTES, "UTF-8");
$languageLabel = htmlspecialchars(languageToggleLabel(), ENT_QUOTES, "UTF-8");
$languageText = htmlspecialchars(languageToggleText(), ENT_QUOTES, "UTF-8");
$darkModeLabel = htmlspecialchars(tr("Switch to dark mode"), ENT_QUOTES, "UTF-8");
$lightModeLabel = htmlspecialchars(tr("Switch to light mode"), ENT_QUOTES, "UTF-8");
?>
<button class="sidebar-backdrop" type="button" aria-label="<?= htmlspecialchars(tr("Close navigation"), ENT_QUOTES, "UTF-8") ?>" tabindex="-1" hidden></button>

<aside class="app-sidebar" id="primary-navigation" aria-label="<?= htmlspecialchars(tr("Primary navigation"), ENT_QUOTES, "UTF-8") ?>">
    <div class="sidebar-brand-row">
        <a class="sidebar-brand" href="<?= htmlspecialchars($navPrefix . "index.php", ENT_QUOTES, "UTF-8") ?>">
            <span class="brand-mark" aria-hidden="true">CL</span>
            <span class="sidebar-brand-copy">
                <strong><?= tr("College Library") ?></strong>
                <span><?= tr("Staff workspace") ?></span>
            </span>
        </a>
        <button class="sidebar-close" type="button" aria-label="<?= htmlspecialchars(tr("Close navigation"), ENT_QUOTES, "UTF-8") ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"></path></svg>
        </button>
        <a class="language-switcher sidebar-language"
           href="<?= $languageUrl ?>"
           lang="<?= $languageTarget ?>"
           hreflang="<?= $languageTarget ?>"
           aria-label="<?= $languageLabel ?>"><?= $languageText ?></a>
        <button class="theme-toggle sidebar-theme-toggle" type="button"
                data-theme-toggle
                data-dark-label="<?= $darkModeLabel ?>"
                data-light-label="<?= $lightModeLabel ?>"
                aria-label="<?= $darkModeLabel ?>" title="<?= $darkModeLabel ?>" aria-pressed="false">
            <svg class="theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.985 12.486A9 9 0 1 1 11.514 3.015a7 7 0 0 0 9.471 9.471z"></path></svg>
            <svg class="theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
        </button>
    </div>

    <nav class="sidebar-navigation" aria-label="<?= htmlspecialchars(tr("Main menu"), ENT_QUOTES, "UTF-8") ?>">
        <?php foreach ($navigationGroups as $group): ?>
            <div class="sidebar-nav-group">
                <p class="sidebar-group-label"><?= tr($group["label"]) ?></p>
                <?php foreach ($group["links"] as $link): ?>
                    <a class="sidebar-link<?= $currentPage === $link["key"] ? " is-current" : "" ?>"
                       href="<?= htmlspecialchars($link["href"], ENT_QUOTES, "UTF-8") ?>"
                       <?= $currentPage === $link["key"] ? 'aria-current="page"' : "" ?>>
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><?= $link["icon"] ?></svg>
                        <span><?= tr($link["label"]) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-account">
            <span class="account-avatar" aria-hidden="true">CL</span>
            <span class="account-copy">
                <strong dir="auto"><?= $currentLibrarian ?></strong>
                <span>Librarian</span>
            </span>
        </div>
        <form method="POST" action="<?= htmlspecialchars($navPrefix . "auth/logout.php", ENT_QUOTES, "UTF-8") ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"] ?? "", ENT_QUOTES, "UTF-8") ?>">
            <button class="sidebar-link sidebar-logout" type="submit">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 17l5-5-5-5"></path><path d="M15 12H3"></path><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"></path></svg>
                <span><?= tr("Log out") ?></span>
            </button>
        </form>
    </div>
</aside>

<div class="mobile-topbar">
    <a class="mobile-brand" href="<?= htmlspecialchars($navPrefix . "index.php", ENT_QUOTES, "UTF-8") ?>">
        <span class="brand-mark" aria-hidden="true">CL</span>
        <span><?= tr("College Library") ?></span>
    </a>
    <a class="language-switcher mobile-language"
       href="<?= $languageUrl ?>"
       lang="<?= $languageTarget ?>"
       hreflang="<?= $languageTarget ?>"
       aria-label="<?= $languageLabel ?>"><?= $languageText ?></a>
    <button class="theme-toggle mobile-theme-toggle" type="button"
            data-theme-toggle
            data-dark-label="<?= $darkModeLabel ?>"
            data-light-label="<?= $lightModeLabel ?>"
            aria-label="<?= $darkModeLabel ?>" title="<?= $darkModeLabel ?>" aria-pressed="false">
        <svg class="theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.985 12.486A9 9 0 1 1 11.514 3.015a7 7 0 0 0 9.471 9.471z"></path></svg>
        <svg class="theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
    </button>
    <button class="sidebar-toggle" type="button"
            aria-label="<?= htmlspecialchars(tr("Open navigation"), ENT_QUOTES, "UTF-8") ?>"
            data-open-label="<?= htmlspecialchars(tr("Open navigation"), ENT_QUOTES, "UTF-8") ?>"
            data-close-label="<?= htmlspecialchars(tr("Close navigation"), ENT_QUOTES, "UTF-8") ?>"
            aria-expanded="false" aria-controls="primary-navigation">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>
    </button>
</div>
