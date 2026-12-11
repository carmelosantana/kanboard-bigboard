<section id="main">
    <div class="header btnbox">
        <?php if ($this->user->hasProjectAccess('ProjectViewController', 'show', $project['id'])): ?>
            <?= $this->url->icon('cog', '', 'ProjectViewController', 'show', ['project_id' => $project['id']], false, 'btn', t('Project settings')) ?>
            <?= $this->url->icon('plus', '', 'SwimlaneController', 'create', ['project_id' => $project['id']], false, 'js-modal-medium btn', t('Add a new swimlane')) ?>
        <?php endif ?>
        <div class="btn bbprojectcollapse" data-url="<?= $this->url->href('BoardAjaxController', 'collapseProject', ['plugin' => 'Bigboard', 'project_id' => $project['id']]) ?>">
            <span class="collapsible" data-project-id="<?= (int) $project['id'] ?>" id="head-<?= (int) $project['id'] ?>">
                <span id="open-<?= (int) $project['id'] ?>" class="open"<?= $is_collapsed ? ' hidden' : '' ?>><i class="fa fa-folder-open"></i></span>
                <span id="close-<?= (int) $project['id'] ?>" class="close"<?= $is_collapsed ? '' : ' hidden' ?>><i class="fa fa-folder"></i></span>
                <span id="wip-<?= (int) $project['id'] ?>" hidden><i class="fa fa-cog fa-spin fa-fw"></i></span>
            </span>
            <small>#<?= (int) $project['id'] ?></small>
            <?php if ($is_starred): ?><i class="fa fa-star" title="<?= t('Favorite project') ?>"></i><?php endif ?>
            <?= $this->text->e($project['name']) ?>
            <?php if ($project['is_private']): ?><i class="fa fa-lock fa-fw" title="<?= t('Private project') ?>"></i><?php endif ?>
            <?php if (! empty($project['description'])): ?>
                <?= $this->app->tooltipMarkdown($project['description']) ?>
            <?php endif ?>
        </div>
    </div>

    <div class="BBcontent" data-project-id="<?= (int) $project['id'] ?>"<?= $is_collapsed ? ' hidden' : '' ?>>
        <?= $this->render('bigboard:board/table_container', [
            'project' => $project,
            'swimlanes' => $swimlanes,
            'board_private_refresh_interval' => $board_private_refresh_interval,
            'board_highlight_period' => $board_highlight_period,
        ]) ?>
    </div>
</section>
