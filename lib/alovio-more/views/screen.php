<?php
/**
 * "More from Alovio" — markup ported from the Claude Design boards (canvas "alovio.org — homepage").
 * In a hub (Essentials, Payments) the hub draws its own head and tabs and this is the tab's body; on a
 * page of its own ($frame) it brings the Alovio frame.
 *
 * @var array<string, mixed> $m
 * @var string $hostName
 * @var string $assets
 * @var string $version
 * @var bool $frame
 * @var bool $card
 * @var string $homeUrl
 * @var callable(mixed): string $esc
 */

defined('ABSPATH') || exit;

$out = '<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"></path></svg>';
$c = $m['counts'];
?>
<link rel="stylesheet" href="<?php echo $esc($assets . 'more.css?ver=' . $version); ?>">
<div class="amo<?php echo $card ? ' amo-card-host' : ''; ?>" data-amo>
<?php if ($frame) : ?>
<div class="amo-frame">
  <div class="amo-hub-h">
    <span class="amo-hub-brand"><svg width="19" height="19" viewBox="0 0 64 64" aria-hidden="true"><defs><linearGradient id="amo-fl" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#f97316"></stop><stop offset="1" stop-color="#fbbf24"></stop></linearGradient></defs><path fill="url(#amo-fl)" d="M32 2 C32 9 36 13 41 18 C47 24 51 31 51 40 A19 19 0 0 1 13 40 C13 31 17 24 23 18 C28 13 32 9 32 2 Z"></path><path fill="#fde68a" d="M32 27 C32 32 36 35 38.5 38 C40.5 40.3 41.5 42.5 41.5 45 A9.5 9.5 0 0 1 22.5 45 C22.5 42.5 23.5 40.3 25.5 38 C28 35 32 32 32 27 Z"></path></svg>alovio</span>
    <a class="amo-hub-help" href="<?php echo $esc($homeUrl); ?>" target="_blank" rel="noopener">alovio.org ↗</a>
  </div>
  <div class="amo-hub-rule"></div>
  <div class="amo-frame-b">
<?php endif; ?>

<section aria-labelledby="amo-title">
  <div class="amo-head">
    <div class="amo-head-l">
      <span class="amo-mono amo-eyebrow amo-live"><span class="amo-fdot" aria-hidden="true"></span><?php echo $esc($m['eyebrow']); ?></span>
      <h2 class="amo-title" id="amo-title">More from Alovio</h2>
      <p class="amo-lede"><?php echo $esc($m['lede']); ?></p>
    </div>
    <p class="amo-only"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg><span><b>Only you see this.</b> <?php echo $esc($m['only']); ?></span></p>
  </div>

  <div class="amo-bar">
    <div class="amo-seg" role="group" aria-label="Show" data-amo-seg hidden>
      <button type="button" data-amo-show="all" aria-pressed="true">All <b><?php echo (int) $c['all']; ?></b></button>
      <button type="button" data-amo-show="new" aria-pressed="false">Not here yet <b><?php echo (int) $c['new']; ?></b></button>
      <button type="button" data-amo-show="here" aria-pressed="false">On this site <b><?php echo (int) $c['here']; ?></b></button>
    </div>
    <p class="amo-tally amo-mm">
      <span><span class="amo-k amo-k-active" aria-hidden="true"></span><?php echo (int) $c['active']; ?> active</span>
      <span><span class="amo-k amo-k-installed" aria-hidden="true"></span><?php echo (int) $c['ready']; ?> installed, off</span>
      <span><span class="amo-k amo-k-none" aria-hidden="true"></span><?php echo (int) $c['new']; ?> not installed</span>
    </p>
  </div>

  <?php if ($m['justOn']) : $j = $m['justOn']; ?>
  <div class="amo-toast" role="status" data-amo-toast>
    <span class="amo-fdot" aria-hidden="true"></span>
    <p><b><?php echo $esc($j['name']); ?></b> is switched on.</p>
    <?php if (!empty($j['open'])) : ?><a class="amo-btn amo-btn-ghost amo-btn-sm" href="<?php echo $esc($j['open']); ?>">Open <?php echo $esc($j['name']); ?></a><?php endif; ?>
    <button type="button" class="amo-x" aria-label="Dismiss" data-amo-dismiss><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"></path></svg></button>
  </div>
  <?php endif; ?>

  <?php if ($m['error']) : ?>
  <div class="amo-toast amo-toast-err" role="alert"><span class="amo-fdot" aria-hidden="true"></span><p><?php echo $esc($m['error']); ?></p></div>
  <?php endif; ?>

  <?php if ($m['ready']) : ?>
  <section class="amo-sec" aria-labelledby="amo-ready" data-amo-in="here">
    <div class="amo-sec-h"><h3 id="amo-ready">Installed, not switched on</h3><span class="amo-mm">Already on this site — one click, no download</span></div>
    <?php foreach ($m['ready'] as $it) : ?>
    <div class="amo-ready">
      <a class="amo-cv" href="<?php echo $esc($it['url']); ?>" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true"><?php if (!empty($it['cover'])) : ?><img src="<?php echo $esc($it['cover']); ?>" width="1280" height="720" alt="" loading="lazy" decoding="async"><?php endif; ?></a>
      <div>
        <div class="amo-r-name"><?php echo $esc($it['name']); ?><span class="amo-state amo-st-installed"><span class="amo-k amo-k-installed" aria-hidden="true"></span>Installed, not active</span></div>
        <p class="amo-r-line"><?php echo $esc($it['line']); ?></p>
      </div>
      <div class="amo-r-act">
        <?php if (!empty($it['isTheme'])) : ?>
        <?php if ($m['canSwitchThemes'] && !empty($it['themeUrl'])) : ?>
        <a class="amo-btn amo-btn-coal" href="<?php echo $esc($it['themeUrl']); ?>">Preview <?php echo $esc($it['name']); ?> in Themes</a>
        <?php else : ?>
        <span class="amo-mm">An administrator can switch to it under Appearance › Themes</span>
        <?php endif; ?>
        <?php elseif ($m['canActivate']) : ?>
        <form method="post" action="<?php echo $esc($m['activateUrl']); ?>">
          <input type="hidden" name="action" value="alovio_more_activate">
          <input type="hidden" name="product" value="<?php echo $esc($it['slug']); ?>">
          <input type="hidden" name="return" value="<?php echo $esc($m['returnUrl']); ?>">
          <input type="hidden" name="_wpnonce" value="<?php echo $esc($m['nonce']); ?>">
          <button type="submit" class="amo-btn amo-btn-coal">Activate <?php echo $esc($it['name']); ?></button>
        </form>
        <?php else : ?>
        <span class="amo-mm">An administrator can switch it on under Plugins</span>
        <?php endif; ?>
        <?php if (!empty($it['docs'])) : ?><a class="amo-mm" href="<?php echo $esc($it['docs']); ?>" target="_blank" rel="noopener">What it does first ↗</a><?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <section class="amo-sec" aria-labelledby="amo-new" data-amo-in="new">
    <div class="amo-sec-h"><h3 id="amo-new">Not on this site yet</h3><span class="amo-mm"><?php echo $esc($m['buyRule']); ?></span></div>
    <?php if ($m['fresh']) : ?>
    <div class="amo-cards">
      <?php foreach ($m['fresh'] as $it) : ?>
      <article class="amo-card" aria-labelledby="amo-p-<?php echo $esc($it['slug']); ?>">
        <a class="amo-cv" href="<?php echo $esc($it['url']); ?>" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true"><?php if (!empty($it['cover'])) : ?><img src="<?php echo $esc($it['cover']); ?>" width="1280" height="720" alt="" loading="lazy" decoding="async"><?php endif; ?></a>
        <div class="amo-card-b">
          <div class="amo-card-top"><span class="amo-state amo-st-none"><span class="amo-k amo-k-none" aria-hidden="true"></span>Not installed</span><h4 class="amo-card-name" id="amo-p-<?php echo $esc($it['slug']); ?>"><?php echo $esc($it['name']); ?></h4></div>
          <p class="amo-card-line"><?php echo $esc($it['line']); ?></p>
          <?php if (!empty($it['need'])) : ?>
          <p class="amo-needs"><span class="amo-fdot" aria-hidden="true"></span><span><b>Needs <?php echo $esc($it['need']['name']); ?>.</b> <?php echo $esc($it['need']['note']); ?></span></p>
          <?php endif; ?>
          <div class="amo-price">
            <span class="amo-amt"><?php echo $esc($it['price']); ?></span>
            <?php if (!$it['free'] && !empty($it['regularPrice'])) : ?><span class="amo-was"><span class="amo-vh">regular price </span><s><?php echo $esc($it['regularPrice']); ?></s></span><?php endif; ?>
            <span class="amo-mm"><?php echo $esc($it['terms']); ?></span>
          </div>
          <a class="amo-btn amo-btn-coal amo-btn-full" href="<?php echo $esc($it['get']); ?>" target="_blank" rel="noopener"><?php echo $esc($it['cta']); ?><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"></path></svg></a>
          <p class="amo-fine"><?php echo $esc($it['fine']); ?></p>
          <div class="amo-links">
            <a href="<?php echo $esc($it['url']); ?>" target="_blank" rel="noopener">Product page<?php echo $out; ?></a>
            <?php if (!empty($it['demo'])) : ?><a href="<?php echo $esc($it['demo']); ?>" target="_blank" rel="noopener">Live demo<?php echo $out; ?></a><?php endif; ?>
            <?php if (!empty($it['docs'])) : ?><a href="<?php echo $esc($it['docs']); ?>" target="_blank" rel="noopener">Docs<?php echo $out; ?></a><?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php else : ?>
    <p class="amo-empty">Every Alovio product for <?php echo $esc($m['platName']); ?> is on this site. New ones show up here as soon as they’re out.</p>
    <?php endif; ?>
  </section>

  <?php if ($m['have']) : ?>
  <section class="amo-sec" aria-labelledby="amo-have" data-amo-in="here">
    <div class="amo-sec-h"><h3 id="amo-have">Active on this site</h3><span class="amo-mm">Licences and updates live in each plugin</span></div>
    <?php foreach ($m['have'] as $it) : ?>
    <div class="amo-have">
      <span class="amo-cv" aria-hidden="true"><?php if (!empty($it['cover'])) : ?><img src="<?php echo $esc($it['cover']); ?>" width="1280" height="720" alt="" loading="lazy" decoding="async"><?php endif; ?></span>
      <div>
        <div class="amo-have-name"><?php echo $esc($it['name']); ?><?php if ($it['self']) : ?><span class="amo-you">· you’re here</span><?php endif; ?></div>
        <p class="amo-have-line"><?php echo $esc($it['line']); ?></p>
      </div>
      <span class="amo-state amo-st-active"><span class="amo-k amo-k-active" aria-hidden="true"></span>Active</span>
      <div class="amo-have-act">
        <?php if (!empty($it['open'])) : ?><a class="amo-btn amo-btn-ghost amo-btn-sm" href="<?php echo $esc($it['open']); ?>">Open</a><?php endif; ?>
        <?php if (!empty($it['docs'])) : ?><a class="amo-tl" href="<?php echo $esc($it['docs']); ?>" target="_blank" rel="noopener">Docs ↗</a><?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <footer class="amo-foot">
    <ul>
      <?php if ($m['checked']) : ?>
      <li><span class="amo-fdot" aria-hidden="true"></span><span>This list comes from alovio.org and is refreshed once a day, so new products and prices show up here without a plugin update. Checked <?php echo $esc($m['checked']); ?>.</span></li>
      <?php elseif ($m['offline']) : ?>
      <li><span class="amo-fdot" aria-hidden="true"></span><span>This site doesn’t send requests to alovio.org (ALOVIO_NO_UPDATE_CHECK), so this is the list that shipped with <?php echo $esc($hostName); ?>.</span></li>
      <?php else : ?>
      <li><span class="amo-fdot" aria-hidden="true"></span><span>This is the list that shipped with <?php echo $esc($hostName); ?>; it refreshes from alovio.org once a day when the site can reach it.</span></li>
      <?php endif; ?>
      <li><span class="amo-fdot" aria-hidden="true"></span><span>Every Alovio plugin on this site shows this same list.</span></li>
      <li><span class="amo-fdot" aria-hidden="true"></span><span>Designed, built and supported in-house by Alovio.</span></li>
    </ul>
    <a class="amo-out" href="<?php echo $esc($homeUrl); ?>" target="_blank" rel="noopener">Everything at alovio.org ↗</a>
  </footer>
</section>

<?php if ($frame) : ?>
  </div>
</div>
<?php endif; ?>
</div>
<script src="<?php echo $esc($assets . 'more.js?ver=' . $version); ?>" defer></script>
