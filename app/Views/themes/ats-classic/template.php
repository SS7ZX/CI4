<?php

$profile = is_array($document['profile'] ?? null) ? $document['profile'] : [];
$cvLocale = in_array($document['cv']['locale'] ?? null, ['id', 'en'], true)
    ? $document['cv']['locale']
    : 'id';
$densityClass = match ($document['cv']['font_scale'] ?? 'medium') {
    'small' => 'cv-ats--compact',
    'large' => 'cv-ats--large',
    default => '',
};
$linkColorClass = ($document['cv']['settings']['ats_link_color'] ?? 'blue') === 'ink'
    ? 'cv-ats--ink-links'
    : '';
$translate = static fn (string $key): string => lang('CvTemplate.' . $key, [], $cvLocale);
$sectionsByKey = [];
foreach ($document['sections'] as $section) {
    $sectionsByKey[$section['key']] = $section;
}

$isSafeUrl = static function (mixed $value): bool {
    if (! is_string($value) || trim($value) === '') {
        return false;
    }

    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    if (in_array($scheme, ['http', 'https'], true)) {
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    if ($scheme === 'mailto') {
        return filter_var(substr($value, 7), FILTER_VALIDATE_EMAIL) !== false;
    }

    return $scheme === 'tel'
        && preg_match('/\Atel:\+?[0-9(). -]{5,32}\z/i', $value) === 1
        && preg_match('/[0-9]/', $value) === 1;
};
$cleanStrings = static function (mixed $values): array {
    if (! is_array($values)) {
        return [];
    }

    return array_values(array_filter(
        $values,
        static fn (mixed $value): bool => is_string($value) && trim($value) !== '',
    ));
};
$sectionIsVisible = static fn (string $key): bool => (bool) ($sectionsByKey[$key]['visible'] ?? true);
$sectionHasContent = static function (string $key) use ($sectionsByKey, $cleanStrings): bool {
    if (! isset($sectionsByKey[$key]) || ! $sectionsByKey[$key]['visible']) {
        return false;
    }

    $section = $sectionsByKey[$key];
    if ($key === 'summary') {
        return is_string($section['content']) && trim($section['content']) !== '';
    }

    foreach ($section['items'] as $item) {
        foreach (['name', 'title', 'position', 'company', 'institution', 'organization', 'degree', 'field_of_study', 'issuer', 'role', 'description'] as $field) {
            if (is_string($item[$field] ?? null) && trim($item[$field]) !== '') {
                return true;
            }
        }
        foreach (['items', 'bullets', 'tech_stack'] as $field) {
            if ($cleanStrings($item[$field] ?? null) !== []) {
                return true;
            }
        }
    }

    return false;
};
$preferredOrder = [
    'summary',
    'skills',
    'projects',
    'experience',
    'education',
    'certifications',
    'languages',
    'links',
    'organizations',
    'awards',
    'custom_sections',
];
$orderedSections = array_values(array_filter(
    $document['sections'],
    static fn (array $section): bool => $section['key'] !== 'profile',
));
if (! ($document['section_order_customized'] ?? false)) {
    $positions = array_flip($preferredOrder);
    usort($orderedSections, static fn (array $left, array $right): int =>
        ($positions[$left['key']] ?? PHP_INT_MAX) <=> ($positions[$right['key']] ?? PHP_INT_MAX)
    );
}

$profileVisible = $sectionIsVisible('profile');
$contactItems = [];
if (is_string($profile['city'] ?? null) || is_string($profile['country'] ?? null)) {
    $location = implode(', ', array_filter([
        trim((string) ($profile['city'] ?? '')),
        trim((string) ($profile['country'] ?? '')),
    ], static fn (string $part): bool => $part !== ''));
    if ($location !== '') {
        $contactItems[] = ['text' => $location, 'url' => null];
    }
}
if (is_string($profile['email'] ?? null) && filter_var($profile['email'], FILTER_VALIDATE_EMAIL)) {
    $contactItems[] = ['text' => $profile['email'], 'url' => 'mailto:' . $profile['email']];
}
if (is_string($profile['phone'] ?? null) && trim($profile['phone']) !== '') {
    $phoneUrl = 'tel:' . preg_replace('/[^+0-9(). -]/', '', $profile['phone']);
    $contactItems[] = ['text' => $profile['phone'], 'url' => $phoneUrl];
}
if ($sectionIsVisible('links')) {
    foreach ($sectionsByKey['links']['items'] ?? [] as $link) {
        $url = $link['url'] ?? null;
        if (! $isSafeUrl($url)) {
            continue;
        }
        $text = match (strtolower((string) parse_url($url, PHP_URL_SCHEME))) {
            'http', 'https' => preg_replace('~^https?://~i', '', $url),
            'mailto' => substr($url, 7),
            'tel' => substr($url, 4),
            default => '',
        };
        if ($text === '') {
            continue;
        }
        $contactItems[] = ['text' => $text, 'url' => $url];
    }
}
$entryMeta = static function (array $values): array {
    return array_values(array_filter(
        $values,
        static fn (mixed $value): bool => is_string($value) && trim($value) !== '',
    ));
};
$formatDate = static function (mixed $value) use ($translate): ?string {
    if (! is_string($value) || preg_match('/\A(\d{4})-(\d{2})(?:-(\d{2}))?\z/', trim($value), $matches) !== 1) {
        return null;
    }

    $year = (int) $matches[1];
    $month = (int) $matches[2];
    $day = isset($matches[3]) ? (int) $matches[3] : 1;
    if (! checkdate($month, $day, $year)) {
        return null;
    }

    return $translate('month_' . str_pad((string) $month, 2, '0', STR_PAD_LEFT)) . ' ' . $year;
};
$datesFor = static function (array $item) use ($translate, $formatDate): array {
    $start = $formatDate($item['start_date'] ?? $item['issued_at'] ?? $item['awarded_at'] ?? null);
    $end = ($item['is_current'] ?? false)
        ? $translate('present')
        : $formatDate($item['end_date'] ?? $item['expires_at'] ?? null);

    if ($start !== null && $end !== null) {
        return [$start . ' - ' . $end];
    }

    return array_values(array_filter([$start, $end], static fn (?string $date): bool => $date !== null));
};
$escapeUrl = static fn (string $url): string => esc($url, 'attr');
?>
<article class="cv-sheet cv-document cv-document--single-column cv-document--theme-ats-classic cv-ats <?= esc(trim($densityClass . ' ' . $linkColorClass), 'attr') ?>">
    <?php if ($profileVisible && trim((string) ($profile['full_name'] ?? '')) !== ''): ?>
        <header class="cv-ats__header">
            <h1 class="cv-ats__name"><?= esc($profile['full_name']) ?></h1>
            <?php if (is_string($profile['headline'] ?? null) && trim($profile['headline']) !== ''): ?>
                <p class="cv-ats__headline"><?= esc($profile['headline']) ?></p>
            <?php endif; ?>
            <?php if ($contactItems !== []): ?>
                <p class="cv-ats__contact">
                    <?php foreach ($contactItems as $index => $contact): ?>
                        <?php if ($index > 0): ?><span class="cv-ats__separator" aria-hidden="true">|</span><?php endif; ?>
                        <?php if (is_string($contact['url']) && $isSafeUrl($contact['url'])): ?>
                            <a href="<?= $escapeUrl($contact['url']) ?>"><?= esc($contact['text']) ?></a>
                        <?php else: ?>
                            <?= esc($contact['text']) ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
        </header>
    <?php endif; ?>

    <?php
    $educationSectionRendered = false;
    foreach ($orderedSections as $section):
        $key = $section['key'];
        if ($key === 'links') {
            continue;
        }
        if (in_array($key, ['education', 'certifications'], true)) {
            if ($educationSectionRendered) {
                continue;
            }
            $educationSectionRendered = true;
            $educationItems = $sectionIsVisible('education') ? ($sectionsByKey['education']['items'] ?? []) : [];
            $certificationItems = $sectionIsVisible('certifications') ? ($sectionsByKey['certifications']['items'] ?? []) : [];
            if (! $sectionHasContent('education') && ! $sectionHasContent('certifications')) {
                continue;
            }
            ?>
            <section class="cv-ats__section">
                <h2 class="cv-ats__section-title"><?= esc($translate('education_certifications')) ?></h2>
                <?php foreach ($educationItems as $item): ?>
                    <?php
                    $degree = implode(' ', $entryMeta([
                        trim((string) ($item['degree'] ?? '')),
                        trim((string) ($item['field_of_study'] ?? '')),
                    ]));
                    $institution = trim((string) ($item['institution'] ?? ''));
                    $title = $degree !== '' ? $degree : $institution;
                    $meta = $entryMeta([
                        $degree !== '' ? $institution : '',
                        trim((string) ($item['gpa'] ?? '')) !== '' ? $translate('gpa') . ' ' . trim((string) $item['gpa']) : '',
                        ...$datesFor($item),
                    ]);
                    ?>
                    <?php if ($title !== ''): ?>
                        <div class="cv-ats__entry">
                            <h3 class="cv-ats__entry-title"><strong><?= esc($title) ?></strong>
                                <?php if ($meta !== []): ?><span class="cv-ats__meta-separator" aria-hidden="true">|</span><?= esc(implode(' | ', $meta)) ?><?php endif; ?>
                            </h3>
                            <?php if (is_string($item['description'] ?? null) && trim($item['description']) !== ''): ?>
                                <p class="cv-ats__paragraph"><?= nl2br(esc($item['description'])) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if ($certificationItems !== []): ?>
                    <ul class="cv-ats__list cv-ats__certifications">
                        <?php foreach ($certificationItems as $item): ?>
                            <?php
                            $name = trim((string) ($item['name'] ?? ''));
                            $meta = $entryMeta([
                                trim((string) ($item['issuer'] ?? '')),
                                ...$datesFor($item),
                            ]);
                            ?>
                            <?php if ($name !== ''): ?>
                                <li><?= esc($name) ?><?= $meta !== [] ? ' | ' . esc(implode(' | ', $meta)) : '' ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <?php
            continue;
        }
        if (! $sectionHasContent($key)) {
            continue;
        }
        $headingKey = match ($key) {
            'summary' => 'summary',
            'skills' => 'skills',
            'projects' => 'projects',
            'experience' => 'experience',
            'languages' => 'languages',
            'organizations' => 'organizations',
            'awards' => 'awards',
            'custom_sections' => 'additional',
            default => null,
        };
        if ($headingKey === null) {
            continue;
        }
        ?>
        <section class="cv-ats__section">
            <h2 class="cv-ats__section-title"><?= esc($translate($headingKey)) ?></h2>
            <?php if ($key === 'summary'): ?>
                <p class="cv-ats__paragraph"><?= nl2br(esc($section['content'])) ?></p>
            <?php elseif ($key === 'skills'): ?>
                <?php foreach ($section['items'] as $item): ?>
                    <?php
                    $label = trim((string) ($item['name'] ?? ''));
                    $skillItems = $cleanStrings($item['items'] ?? null);
                    ?>
                    <?php if ($label !== '' || $skillItems !== []): ?>
                        <p class="cv-ats__paragraph cv-ats__skill-group">
                            <?php if ($label !== ''): ?><strong><?= esc($label) ?>:</strong><?php endif; ?>
                            <?= $label !== '' && $skillItems !== [] ? ' ' : '' ?><?= esc(implode(', ', $skillItems)) ?>
                        </p>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php elseif ($key === 'languages'): ?>
                <?php foreach ($section['items'] as $item): ?>
                    <?php
                    $name = trim((string) ($item['name'] ?? ''));
                    $level = in_array($item['level'] ?? null, ['basic', 'conversational', 'professional', 'native'], true)
                        ? $translate('language_' . $item['level'])
                        : '';
                    ?>
                    <?php if ($name !== ''): ?>
                        <p class="cv-ats__paragraph">
                            <?= esc($name) ?><?= $level !== '' ? ' (' . esc($level) . ')' : '' ?>
                        </p>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php elseif ($key === 'custom_sections'): ?>
                <?php foreach ($section['items'] as $item): ?>
                    <?php
                    $title = trim((string) ($item['title'] ?? ''));
                    $bullets = $cleanStrings($item['items'] ?? null);
                    ?>
                    <?php if ($title !== '' || $bullets !== []): ?>
                        <div class="cv-ats__entry">
                            <?php if ($title !== ''): ?><h3 class="cv-ats__entry-title"><strong><?= esc($title) ?></strong></h3><?php endif; ?>
                            <?php if ($bullets !== []): ?>
                                <ul class="cv-ats__list">
                                    <?php foreach ($bullets as $bullet): ?><li><?= esc($bullet) ?></li><?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <?php foreach ($section['items'] as $item): ?>
                    <?php
                    $title = match ($key) {
                        'projects' => trim((string) ($item['name'] ?? '')),
                        'experience' => trim((string) ($item['position'] ?? '')),
                        'organizations' => trim((string) ($item['organization'] ?? '')),
                        'awards' => trim((string) ($item['title'] ?? '')),
                        default => '',
                    };
                    $meta = match ($key) {
                        'projects' => $entryMeta([
                            trim((string) ($item['role'] ?? '')),
                            implode(', ', $cleanStrings($item['tech_stack'] ?? null)),
                            ...$datesFor($item),
                        ]),
                        'experience' => $entryMeta([
                            trim((string) ($item['company'] ?? '')),
                            trim((string) ($item['location'] ?? '')),
                            ...$datesFor($item),
                        ]),
                        'organizations' => $entryMeta([
                            trim((string) ($item['role'] ?? '')),
                            ...$datesFor($item),
                        ]),
                        'awards' => $entryMeta([
                            trim((string) ($item['issuer'] ?? '')),
                            ...$datesFor($item),
                        ]),
                        default => [],
                    };
                    $bullets = $cleanStrings($item['bullets'] ?? null);
                    ?>
                    <?php if ($title !== '' || $meta !== [] || $bullets !== [] || trim((string) ($item['description'] ?? '')) !== ''): ?>
                        <div class="cv-ats__entry">
                            <?php if ($title !== ''): ?>
                                <h3 class="cv-ats__entry-title"><strong><?= esc($title) ?></strong>
                                    <?php if ($meta !== []): ?><span class="cv-ats__meta-separator" aria-hidden="true">|</span><?= esc(implode(' | ', $meta)) ?><?php endif; ?>
                                </h3>
                            <?php endif; ?>
                            <?php if (is_string($item['description'] ?? null) && trim($item['description']) !== ''): ?>
                                <p class="cv-ats__paragraph"><?= nl2br(esc($item['description'])) ?></p>
                            <?php endif; ?>
                            <?php if ($bullets !== []): ?>
                                <ul class="cv-ats__list">
                                    <?php foreach ($bullets as $bullet): ?><li><?= esc($bullet) ?></li><?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</article>
