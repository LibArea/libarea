<?php
$profile = $data['profile'];
$css = 'img-xl mt15 mb-mt25 profile-ava';
if ($profile['cover_art'] != 'cover_art.jpeg') :
  $css = 'img-2xl mb-mt25 mb-img-2xl profile-ava';
endif;

$counts = $data['counts']['count_posts'] + $data['counts']['count_comments'];
$profileColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string)$profile['color']) ? $profile['color'] : '#339900';
?>
<style nonce="<?= config('main', 'nonce'); ?>">
  .bg-profile {
    background: <?= $profileColor; ?>;
    min-height: 90px;
  }
</style>

<div class="relative mb10">
  <?php if ($container->user()->admin()) : ?>
    <?= insert('/content/user/profile/deletion-statistics', ['count' => $data['delet_count']]); ?>
  <?php endif; ?>

  <?= Img::avatar($profile['avatar'], $profile['login'], $css, 'max'); ?>

  <?php if ($profile['cover_art'] != 'cover_art.jpeg') : ?>
    <div class="relative hidden">
      <img class="box-cover-img" src="<?= Img::cover($profile['cover_art'], 'user'); ?>" alt="<?= $profile['login']; ?>">
    </div>
  <?php else : ?>
    <div class="box-cover-img relative bg-profile"></div>
  <?php endif; ?>
  <div class="profile-header-footer mt20">

    <?php if ($container->user()->active()) : ?>
      <div class="right m15">
        <?php if ($profile['id'] == $container->user()->id()) : ?>
          <a class="btn btn-primary" title="<?= __('app.settings'); ?>" href="<?= url('setting'); ?>">
		    <?= icon('icons', 'settings'); ?>
          </a>
        <?php else : ?>
          <div class="flex gap-lg items-center">
            <?php $active = $data['ignored'] ? ' red' : ' gray-600'; ?>
            <a title="<?= __('app.ignore'); ?>" id="ignore_<?= $profile['id']; ?>" class="add-ignore<?= $active; ?>" data-id="<?= $profile['id']; ?>">
              <?= icon('icons', 'lock'); ?>
            </a>

            <?php if ($data['button_pm'] === true) : ?>
              <a title="<?= __('app.write_message'); ?>" href="<?= url('send.messages', ['login' => $profile['login']]); ?>">
                <?= icon('icons', 'mail'); ?>
              </a>
            <?php endif; ?>
          </div>

        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="flex">
      <h1 class="mb-block mb-text-xl m15">
        <?= htmlEncode($profile['login']); ?>
        <?php if ($profile['name']) : ?> / <?= htmlEncode($profile['name']); ?><?php endif; ?>

          <?php if ($profile['up_count'] > 0) : ?>
		    <?= icon('icons', 'heart', 24, 'con red'); ?>
            <span class="text-sm gray-600 inline"><?= Html::formatToHuman($profile['up_count']); ?></span>
          <?php endif; ?>
      </h1>

      <div class="m10 mb-none right">
        <div class="flex justify-center">
          <?php if ($data['counts']['count_posts'] > 0) : ?>
            <div class="ml15 mr15 center box-number">
              <a class="focus-user sky" href="<?= url('profile.posts', ['login' => $profile['login']]); ?>">
                <?= Html::formatToHuman($data['counts']['count_posts']); ?>
              </a>
              <div class="uppercase mt5 text-sm gray-600"><?= __('app.publications'); ?></div>
            </div>
          <?php endif; ?>

          <?php if ($data['counts']['count_comments'] > 0) : ?>
            <div class="ml15 mr15 center box-number">
              <a class="focus-user sky" href="<?= url('profile.comments', ['login' => $profile['login']]); ?>">
                <?= Html::formatToHuman($data['counts']['count_comments']); ?>
              </a>
              <div class="uppercase mt5 text-sm gray-600"><?= __('app.comments'); ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

  </div>
</div>

<div class="none mb-block box">
  <div class="blockquote-profile box">
    <?php if (empty($profile['about']) || $profile['about'] == 'Riddle...') : ?>
      <?= __('app.riddle'); ?>...
    <?php else : ?>
      <?= markdown($profile['about'] ??  __('app.riddle')); ?>
    <?php endif; ?>
  </div>

  <div class="gray-600 mt5">
    <?= icon('icons', 'calendar'); ?>
    <span class="middle lowercase text-sm">
      <?= langDate($profile['created_at']); ?>
    </span>
  </div>

  <?php insert('/content/user/profile/profile-fields', ['profile' => $profile]); ?>
</div>