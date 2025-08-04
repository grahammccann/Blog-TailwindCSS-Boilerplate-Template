<?php
// File: index.php

require_once(__DIR__ . "/includes/inc-db-connection.php");
require_once(__DIR__ . "/includes/inc-functions.php");
include(__DIR__ . "/includes/inc-header.php");

echo '<link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">';

$db       = DB::getInstance();
$settings = getSiteSettings();

$categories = $db->select("SELECT id, name, slug FROM categories ORDER BY name");

$recentPosts = $db->select(
    "SELECT p.title, p.slug AS post_slug, p.created_at, p.content,
            c.slug AS category_slug, c.name AS category_name
     FROM posts p
     JOIN categories c ON p.category_id = c.id
     WHERE p.status = 'published'
     ORDER BY p.created_at DESC
     LIMIT 3"
);

$allPosts = $db->select(
    "SELECT p.title, p.slug AS post_slug, p.created_at, p.content,
            c.slug AS category_slug, c.name AS category_name
     FROM posts p
     JOIN categories c ON p.category_id = c.id
     WHERE p.status = 'published'
     ORDER BY p.created_at DESC
     LIMIT 100 OFFSET 3"
);
?>

<!-- Hero Section -->
<section
  class="relative h-screen bg-cover bg-center"
  style="background-image: url('<?= rtrim(fullUrl(), '/') ?>/images/img-hero.png');"
>
  <div class="absolute inset-0 bg-gradient-to-br from-black/60 to-indigo-900/60"></div>
  <div class="relative z-10 flex flex-col items-center justify-center h-full text-center px-4" data-aos="fade-up">
    <h1 class="text-5xl md:text-7xl font-extrabold text-white mb-4">
      <?= htmlspecialchars($settings['home_meta_title'] ?? $settings['site_name'], ENT_QUOTES) ?>
    </h1>
    <p class="text-lg md:text-2xl text-indigo-200 mb-6">
      <?= htmlspecialchars($settings['home_meta_description'] ?? 'Welcome to our blog', ENT_QUOTES) ?>
    </p>
    <a
      href="#posts"
      class="inline-flex items-center space-x-2 bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3 rounded-full font-semibold shadow-lg transition"
      data-aos="zoom-in" data-aos-delay="200"
    >
      <i class="fas fa-newspaper"></i>
      <span>Explore Articles</span>
    </a>
  </div>
</section>

<main id="posts" class="bg-gray-50 py-16 px-4">

  <!-- Categories Nav -->
  <nav class="max-w-7xl mx-auto mb-12" data-aos="fade-down">
    <ul class="flex flex-wrap justify-center gap-4">
      <?php foreach ($categories as $cat): ?>
        <li>
          <a href="<?= fullUrl() . htmlspecialchars($cat['slug']) . '/' ?>"
             class="inline-block px-4 py-2 bg-white border border-gray-200 rounded-full text-gray-700 hover:bg-indigo-50 hover:border-indigo-200 transition">
            <?= htmlspecialchars($cat['name']) ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </nav>

  <!-- Featured Posts -->
  <?php if (!empty($recentPosts)): ?>
    <section class="max-w-7xl mx-auto grid gap-8 sm:grid-cols-2 lg:grid-cols-3 auto-rows-fr mb-16">
      <?php foreach ($recentPosts as $post): ?>
        <article
          class="bg-white rounded-2xl overflow-hidden shadow-lg hover:shadow-2xl transform hover:-translate-y-1 transition flex flex-col h-full"
          data-aos="flip-left"
        >
          <?php
            preg_match('/<img[^>]+src="([^">]+)"/i', $post['content'], $imgMatch);
            $imgSrc = $imgMatch[1] ?? null;
          ?>
          <?php if ($imgSrc): ?>
            <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Preview" class="w-full h-48 object-cover">
          <?php else: ?>
            <div class="w-full h-48 bg-gray-200 flex items-center justify-center text-gray-400 text-sm">No Image</div>
          <?php endif; ?>

          <div class="p-6 flex flex-col flex-grow justify-between">
            <div>
              <span class="inline-block text-xs uppercase bg-indigo-100 text-indigo-800 font-medium px-2 py-1 rounded-full mb-3">
                <?= htmlspecialchars($post['category_name']) ?>
              </span>
              <h2 class="text-2xl font-semibold text-gray-800 mb-2 line-clamp-2">
                <a href="<?= fullUrl() . $post['category_slug'] . '/' . $post['post_slug'] . '/' ?>"
                   class="hover:text-indigo-600 transition">
                  <?= htmlspecialchars($post['title']) ?>
                </a>
              </h2>
              <time class="text-sm text-gray-500 mb-2"><?= date('M j, Y', strtotime($post['created_at'])) ?></time>
              <p class="text-gray-700 text-sm mb-4 line-clamp-3">
                <?= htmlspecialchars(mb_substr(strip_tags($post['content']), 0, 160)) ?>…
              </p>
            </div>
            <div class="mt-auto text-right">
              <a href="<?= fullUrl() . $post['category_slug'] . '/' . $post['post_slug'] . '/' ?>"
                 class="inline-flex items-center text-indigo-600 font-semibold hover:text-indigo-800 transition">
                Read more <i class="fas fa-arrow-right ml-1"></i>
              </a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <!-- Grid of Other Posts -->
  <section class="max-w-7xl mx-auto grid gap-12 sm:grid-cols-2 lg:grid-cols-3 auto-rows-fr">
    <?php if (empty($allPosts)): ?>
      <p class="text-center text-gray-500 col-span-2">No more posts to show.</p>
    <?php else: ?>
      <?php foreach ($allPosts as $post): ?>
        <article
          class="bg-white rounded-2xl overflow-hidden shadow hover:shadow-xl transform hover:-translate-y-1 transition flex flex-col h-full"
          data-aos="fade-up"
        >
          <?php
            preg_match('/<img[^>]+src="([^">]+)"/i', $post['content'], $imgMatch);
            $imgSrc = $imgMatch[1] ?? null;
          ?>
          <?php if ($imgSrc): ?>
            <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Preview" class="w-full h-48 object-cover">
          <?php else: ?>
            <div class="w-full h-48 bg-gray-200 flex items-center justify-center text-gray-400 text-sm">No Image</div>
          <?php endif; ?>

          <div class="p-6 flex flex-col flex-grow justify-between">
            <div>
              <span class="inline-block text-xs uppercase bg-indigo-100 text-indigo-800 font-medium px-2 py-1 rounded-full mb-2">
                <?= htmlspecialchars($post['category_name']) ?>
              </span>
              <h3 class="text-xl font-medium text-gray-800 mb-1 line-clamp-2">
                <a href="<?= fullUrl() . $post['category_slug'] . '/' . $post['post_slug'] . '/' ?>"
                   class="hover:text-indigo-600 transition">
                  <?= htmlspecialchars($post['title']) ?>
                </a>
              </h3>
              <time class="text-sm text-gray-500 mb-2"><?= date('M j, Y', strtotime($post['created_at'])) ?></time>
              <p class="text-gray-700 text-sm mb-4 line-clamp-3">
                <?= htmlspecialchars(mb_substr(strip_tags($post['content']), 0, 120)) ?>…
              </p>
            </div>
            <div class="mt-auto">
              <a href="<?= fullUrl() . $post['category_slug'] . '/' . $post['post_slug'] . '/' ?>"
                 class="inline-flex items-center text-indigo-600 font-semibold hover:text-indigo-800 transition">
                Read more <i class="fas fa-arrow-right ml-1"></i>
              </a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

</main>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>AOS.init({ duration: 800, once: true });</script>

<?php include(__DIR__ . "/includes/inc-footer.php"); ?>