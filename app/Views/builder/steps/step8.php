<?php
$currentTheme = null;
foreach ($themes as $theme) {
    if ($theme['key'] === ($state['cv']['theme_key'] ?? '')) {
        $currentTheme = $theme;
        break;
    }
}
?>

<h2 class="mb-2 text-xl font-semibold tracking-tight text-ink"><?= esc(lang('CvBuilder.steps')[7]) ?></h2>
<p class="mb-5 max-w-2xl text-sm leading-6 text-muted"><?= esc(lang('CvBuilder.pdf_review_help')) ?></p>

<div class="grid items-start gap-6 xl:grid-cols-[15rem_minmax(0,1fr)]">
    <aside class="space-y-5 rounded-md border border-line bg-canvas p-4 sm:p-5" aria-label="<?= esc(lang('CvBuilder.review_summary')) ?>">
        <h3 class="text-sm font-semibold text-ink"><?= esc(lang('CvBuilder.review_settings')) ?></h3>
        <div>
            <label for="paper-size" class="mb-1 block text-sm font-semibold text-ink"><?= esc(lang('CvBuilder.paper_size')) ?></label>
            <select id="paper-size" class="min-h-11 w-full rounded-md border border-line bg-paper px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" x-model="state.cv.paper_size">
                <option value="a4"><?= esc(lang('CvBuilder.paper_a4')) ?></option>
                <option value="letter" x-bind:disabled="selectedTheme === 'ats-classic'"><?= esc(lang('CvBuilder.paper_letter')) ?></option>
            </select>
            <p class="mt-1 text-xs text-muted" x-cloak x-bind:hidden="!(selectedTheme === 'ats-classic')"><?= esc(lang('CvBuilder.ats_paper_note')) ?></p>
            <p class="mt-1 text-sm text-red-800" x-bind:hidden="!(errors.paper_size)" x-text="errors.paper_size" role="alert"></p>
        </div>
        <div>
            <label for="font-scale" class="mb-1 block text-sm font-semibold text-ink"><?= esc(lang('CvBuilder.font_scale')) ?></label>
            <select id="font-scale" class="min-h-11 w-full rounded-md border border-line bg-paper px-3 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700" x-model="state.cv.font_scale">
                <option value="small"><?= esc(lang('CvBuilder.font_small')) ?></option>
                <option value="medium"><?= esc(lang('CvBuilder.font_medium')) ?></option>
                <option value="large"><?= esc(lang('CvBuilder.font_large')) ?></option>
            </select>
            <p class="mt-1 text-sm text-red-800" x-bind:hidden="!(errors.font_scale)" x-text="errors.font_scale" role="alert"></p>
        </div>
        <div class="border-t border-line pt-4">
            <h3 class="text-sm font-semibold text-ink"><?= esc(lang('Themes.current_theme')) ?></h3>
            <?php if ($currentTheme !== null): ?>
                <p class="mt-1 text-sm font-medium text-ink"><?= esc(lang($currentTheme['name_key'])) ?></p>
                <p class="mt-2 inline-flex rounded-md border border-line px-2 py-1 text-xs font-semibold text-ink">
                    <?= esc(lang($currentTheme['ats_friendly'] ? 'Themes.ats_badge' : 'Themes.non_ats_badge')) ?>
                </p>
                <p class="mt-2 text-xs leading-5 text-muted">
                    <?= esc(lang($currentTheme['ats_friendly'] ? 'Themes.ats_scope_note' : 'Themes.ats_visual_warning')) ?>
                </p>
            <?php else: ?>
                <p class="mt-2 text-sm text-red-800" role="alert"><?= esc(lang('Themes.invalid_theme')) ?></p>
            <?php endif; ?>
            <button class="mt-3 min-h-10 w-full rounded-md border border-line bg-paper px-3 text-sm font-medium text-ink hover:bg-canvas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-700 disabled:cursor-wait disabled:opacity-60" type="button" x-on:click="navigate(7)" x-bind:disabled="busy">
                <?= esc(lang('Themes.change_theme')) ?>
            </button>
        </div>
        <fieldset x-cloak x-bind:hidden="!(selectedTheme !== 'ats-classic')">
            <legend class="mb-2 text-sm font-semibold text-ink"><?= esc(lang('CvBuilder.accent_color')) ?></legend>
            <div class="flex flex-wrap gap-2">
                <template x-for="color in selectedPalette()" x-bind:key="color">
                    <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-md border border-line bg-paper px-2.5 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-accent-700">
                        <input class="size-4 accent-accent-700" type="radio" name="accent_color" x-model="state.cv.accent_color" x-bind:value="color">
                        <span class="size-4 rounded-sm border border-line bg-accent-700" aria-hidden="true"></span>
                        <span class="sr-only" x-text="color"></span>
                    </label>
                </template>
            </div>
            <p class="mt-1 text-sm text-red-800" x-bind:hidden="!(errors.accent_color)" x-text="errors.accent_color" role="alert"></p>
        </fieldset>
        <fieldset x-cloak x-bind:hidden="!(selectedTheme === 'ats-classic')">
            <legend class="mb-2 text-sm font-semibold text-ink"><?= esc(lang('CvBuilder.link_color')) ?></legend>
            <div class="space-y-2">
                <label class="flex min-h-10 cursor-pointer items-center gap-2 text-sm text-ink">
                    <input class="size-4 accent-accent-700" type="radio" name="ats_link_color" value="blue" x-model="state.cv.link_color">
                    <span><?= esc(lang('CvBuilder.link_color_blue')) ?></span>
                </label>
                <label class="flex min-h-10 cursor-pointer items-center gap-2 text-sm text-ink">
                    <input class="size-4 accent-accent-700" type="radio" name="ats_link_color" value="ink" x-model="state.cv.link_color">
                    <span><?= esc(lang('CvBuilder.link_color_ink')) ?></span>
                </label>
            </div>
            <p class="mt-1 text-sm text-red-800" x-bind:hidden="!(errors.link_color)" x-text="errors.link_color" role="alert"></p>
        </fieldset>

        <div class="border-t border-line pt-4">
            <p class="text-sm text-muted" aria-live="polite" role="status" x-text="pageCountMessage"></p>
            <p class="mt-2 text-xs leading-5 text-muted"><?= esc(lang('CvBuilder.review_download_help')) ?></p>
            <button class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-md bg-accent-700 px-4 text-sm font-semibold text-white hover:bg-accent-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-900 disabled:cursor-wait disabled:opacity-60" type="button" x-on:click="downloadPdf()" x-bind:disabled="busy" x-text="paymentPaid ? messages.downloadPdf : messages.paymentDownload"><?= esc(lang('Payments.download_action')) ?></button>
        </div>
    </aside>

    <div class="editor-preview min-w-0" data-editor-preview data-view-cv-preview>
        <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-accent-900"><?= esc(lang('Themes.current_theme')) ?></p>
                <h3 class="mt-1 text-lg font-semibold text-ink"><?= esc(lang('CvBuilder.pdf_preview_title')) ?></h3>
            </div>
            <p class="max-w-xs text-right text-xs leading-5 text-muted"><?= esc(lang('CvBuilder.preview_changes_note')) ?></p>
            <div class="flex items-center gap-1" role="group" aria-label="<?= esc(lang('CvBuilder.pdf_preview_title')) ?>">
                <button class="press min-h-9 rounded-sm border border-line bg-paper px-3 text-sm" type="button" x-on:click="zoomPreview(-0.1)" aria-label="<?= esc(lang('CvBuilder.zoom_out')) ?>">-</button>
                <button class="press min-h-9 rounded-sm border border-line bg-paper px-3 text-sm" type="button" x-on:click="fitPreview()"><?= esc(lang('CvBuilder.zoom_fit')) ?></button>
                <button class="press min-h-9 rounded-sm border border-line bg-paper px-3 text-sm" type="button" x-on:click="zoomPreview(0.1)" aria-label="<?= esc(lang('CvBuilder.zoom_in')) ?>">+</button>
            </div>
        </div>
        <div class="editor-preview-paper overflow-hidden rounded-md border border-line bg-canvas p-2 sm:p-4" x-bind:class="previewSettled ? 'is-settled' : ''">
            <iframe
                class="preview-iframe preview-zoom-target mx-auto h-[72vh] min-h-128 w-full max-w-208 border border-line bg-white"
                title="<?= esc(lang('CvBuilder.pdf_preview_title')) ?>"
                loading="lazy"
                x-bind:src="previewFrameUrl"
                x-bind:class="previewUpdating ? 'is-loading' : ''"
                x-on:load="previewLoaded()"
                x-ref="previewFrame"
            ></iframe>
        </div>
    </div>
</div>

<div
    class="motion-export-dialog fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4"
    x-cloak
    x-bind:hidden="!(exportOpen)"
    x-bind:class="exportOpen ? 'is-open' : ''"
    x-on:keydown.escape.window="closeExport()"
    x-on:keydown.tab="trapExportFocus($event)"
    role="dialog"
    aria-modal="true"
    aria-labelledby="export-dialog-title"
    tabindex="-1"
    x-ref="exportDialog"
>
    <section class="w-full max-w-md rounded-md border border-line bg-paper p-5 sm:p-7">
        <h3 class="text-lg font-semibold" id="export-dialog-title"><?= esc(lang('CvBuilder.export_dialog_title')) ?></h3>
        <ol class="export-ledger mt-5" aria-label="<?= esc(lang('CvBuilder.export_dialog_title')) ?>">
            <li class="export-ledger-step" x-bind:class="(exportStep >= 1 ? 'is-complete ' : '') + (exportStep >= 2 ? 'ledger-progress-active' : '')"><span class="sr-only"><?= esc(lang('CvBuilder.export_save_step')) ?></span>1</li>
            <li class="export-ledger-step" x-bind:class="(exportStep >= 2 ? 'is-complete ' : '') + (exportStep >= 3 ? 'ledger-progress-active' : '')"><span class="sr-only"><?= esc(lang('CvBuilder.export_generate_step')) ?></span>2</li>
            <li class="export-ledger-step" x-bind:class="exportStep >= 3 ? 'is-complete' : ''"><span class="sr-only"><?= esc(lang('CvBuilder.export_ready_step')) ?></span>3</li>
        </ol>
        <p class="mt-4 text-sm text-muted" role="status" aria-live="polite" x-text="exportStatus"></p>
        <p class="export-stamp mt-4 text-sm font-semibold text-accent-900" x-bind:class="exportStep === 3 ? 'is-stamped' : ''" x-bind:hidden="!(exportStep === 3)"><?= esc(lang('CvBuilder.export_success')) ?></p>
        <button class="mt-5 min-h-10 rounded-md border border-line px-4 text-sm font-semibold" type="button" x-on:click="closeExport()" x-bind:disabled="exportBusy" x-ref="exportClose"><?= esc(lang('CvBuilder.export_close')) ?></button>
    </section>
</div>
