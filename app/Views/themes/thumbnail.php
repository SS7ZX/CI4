<?php $modifier = ! empty($featured) ? 'theme-preview--featured' : (! empty($compact) ? 'theme-preview--compact' : ''); ?>
<?php
$sections = $theme['key'] === 'ats-classic'
    ? [
        'preview_summary'    => 1,
        'preview_skills'     => 2,
        'preview_projects'   => 2,
        'preview_experience' => 2,
        'preview_education_certifications' => 1,
        'preview_languages'  => 1,
    ]
    : array_fill_keys(['preview_experience', 'preview_education', 'preview_skills'], 2);
$showSampleContent = $theme['key'] === 'ats-classic' && ! empty($featured);
?>
<div class="theme-preview<?= $modifier !== '' ? ' ' . esc($modifier, 'attr') : '' ?><?= ! empty($motion) ? ' motion-card-thumbnail' : '' ?>" data-theme-key="<?= esc($theme['key'], 'attr') ?>" aria-hidden="true">
    <div class="theme-preview__page<?= ! empty($motion) ? ' motion-card-paper' : '' ?>" data-layout="<?= esc($theme['layout'], 'attr') ?>" data-theme="<?= esc($theme['key'], 'attr') ?>" data-ats="<?= $theme['ats_friendly'] ? 'true' : 'false' ?>">
        <div class="theme-preview__header">
            <?php if ($showSampleContent): ?>
                <strong class="theme-preview__sample-name"><?= esc(lang('Themes.preview_sample_name')) ?></strong>
                <span class="theme-preview__sample-headline"><?= esc(lang('Themes.preview_sample_headline')) ?></span>
                <span class="theme-preview__sample-contact"><?= esc(lang('Themes.preview_sample_contact')) ?></span>
            <?php else: ?>
                <span class="theme-preview__line theme-preview__line--title"></span>
                <span class="theme-preview__line theme-preview__line--short"></span>
                <span class="theme-preview__line theme-preview__line--contact"></span>
            <?php endif; ?>
        </div>
        <div class="theme-preview__body">
            <aside class="theme-preview__sidebar">
                <span class="theme-preview__label"><?= esc(lang('Themes.preview_profile')) ?></span>
                <span class="theme-preview__line"></span>
                <span class="theme-preview__line theme-preview__line--short"></span>
                <span class="theme-preview__label"><?= esc(lang('Themes.preview_contact')) ?></span>
                <span class="theme-preview__line"></span>
                <span class="theme-preview__line theme-preview__line--short"></span>
            </aside>
            <div class="theme-preview__main">
                <?php foreach ($sections as $section => $entryCount): ?>
                    <section class="theme-preview__section">
                        <span class="theme-preview__label"><?= esc(lang('Themes.' . $section)) ?></span>
                        <?php if ($showSampleContent): ?>
                            <?php if ($section === 'preview_summary'): ?>
                                <p class="theme-preview__sample-copy"><?= esc(lang('Themes.preview_sample_summary')) ?></p>
                            <?php elseif ($section === 'preview_skills'): ?>
                                <?php foreach (['skill', 'tools', 'methods'] as $group): ?>
                                    <p class="theme-preview__sample-copy"><strong><?= esc(lang('Themes.preview_sample_' . $group . '_label')) ?>:</strong> <?= esc(lang('Themes.preview_sample_' . $group)) ?></p>
                                <?php endforeach; ?>
                            <?php elseif (in_array($section, ['preview_projects', 'preview_experience'], true)): ?>
                                <?php foreach (['', '_secondary'] as $entryVariant): ?>
                                    <div class="theme-preview__sample-entry">
                                        <p><strong><?= esc(lang('Themes.' . $section . '_sample_title' . $entryVariant)) ?></strong> <span aria-hidden="true">|</span> <?= esc(lang('Themes.' . $section . '_sample_meta' . $entryVariant)) ?></p>
                                        <ul>
                                            <li><?= esc(lang('Themes.' . $section . '_sample_bullet' . $entryVariant)) ?></li>
                                        </ul>
                                    </div>
                                <?php endforeach; ?>
                            <?php elseif ($section === 'preview_education_certifications'): ?>
                                <p class="theme-preview__sample-copy"><strong><?= esc(lang('Themes.preview_sample_education')) ?></strong> <span aria-hidden="true">|</span> <?= esc(lang('Themes.preview_sample_education_meta')) ?></p>
                                <p class="theme-preview__sample-copy"><strong><?= esc(lang('Themes.preview_sample_certification')) ?></strong> <span aria-hidden="true">|</span> <?= esc(lang('Themes.preview_sample_certification_meta')) ?></p>
                            <?php else: ?>
                                <p class="theme-preview__sample-copy"><?= esc(lang('Themes.preview_sample_language')) ?></p>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php for ($entry = 0; $entry < $entryCount; $entry++): ?>
                                <div class="theme-preview__entry<?= in_array($section, ['preview_projects', 'preview_experience'], true) ? ' theme-preview__entry--detail' : '' ?>">
                                    <span class="theme-preview__line"></span>
                                    <span class="theme-preview__line theme-preview__line--short"></span>
                                    <?php if (in_array($section, ['preview_projects', 'preview_experience'], true)): ?>
                                        <span class="theme-preview__line theme-preview__line--bullet"></span>
                                        <span class="theme-preview__line theme-preview__line--bullet theme-preview__line--short"></span>
                                    <?php elseif ($section === 'preview_summary'): ?>
                                        <span class="theme-preview__line"></span>
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
